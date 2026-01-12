<?php
/**
 * Webhook Processor
 *
 * @package WebhookRouter
 */

namespace WebhookRouter\Queue;

use WebhookRouter\Database\WebhookRepository;
use WebhookRouter\Database\LogRepository;
use WebhookRouter\API\WebhookForwarder;
use WebhookRouter\Helpers\PayloadMapper;

/**
 * Webhook Processor Class
 *
 * Processes queued webhooks asynchronously
 */
class WebhookProcessor {

	/**
	 * Webhook repository
	 *
	 * @var WebhookRepository
	 */
	private $webhook_repo;

	/**
	 * Log repository
	 *
	 * @var LogRepository
	 */
	private $log_repo;

	/**
	 * Forwarder
	 *
	 * @var WebhookForwarder
	 */
	private $forwarder;

	/**
	 * Payload mapper
	 *
	 * @var PayloadMapper
	 */
	private $mapper;

	/**
	 * Constructor
	 */
	public function __construct() {
		$this->webhook_repo = new WebhookRepository();
		$this->log_repo     = new LogRepository();
		$this->forwarder    = new WebhookForwarder();
		$this->mapper       = new PayloadMapper();

		// Register Action Scheduler hook
		add_action( 'webhook_router_process_webhook', array( $this, 'process' ), 10, 5 );

		// Register retry hook
		add_action( 'webhook_router_retry_webhook', array( $this, 'retry' ), 10, 1 );
	}

	/**
	 * Process webhook
	 *
	 * @param int    $webhook_id      Webhook ID
	 * @param array  $payload         Webhook payload
	 * @param array  $headers         Request headers
	 * @param string $event_type      Event type
	 * @param bool   $signature_valid Signature validation result
	 */
	public function process( $webhook_id, $payload, $headers, $event_type = null, $signature_valid = true ) {
		$start_time = microtime( true );

		// Get webhook configuration
		$webhook = $this->webhook_repo->get( $webhook_id );

		if ( ! $webhook ) {
			return;
		}

		// Find or create log entry
		$log_id = $this->find_or_create_log( $webhook_id, $payload, $headers, $event_type, $signature_valid );

		try {
			// Apply payload transformation if configured
			$transformed_payload = $this->transform_payload( $webhook, $payload );

			// Execute custom script if configured
			if ( ! empty( $webhook['custom_script'] ) ) {
				$this->execute_custom_script( $webhook, $transformed_payload, $headers );
			}

			// Dispatch WordPress action/hook
			$this->dispatch_wordpress_action( $webhook, $transformed_payload, $event_type );

			// Forward to external URL if configured
			$forwarding_result = null;
			if ( get_option( 'webhook_router_enable_forwarding', true ) && ! empty( $webhook['forward_to_url'] ) ) {
				$forwarding_result = $this->forward_webhook( $webhook, $transformed_payload, $headers );
			}

			// Update log with success
			$processing_time = microtime( true ) - $start_time;
			$this->update_log_success( $log_id, $processing_time, $forwarding_result );

		} catch ( \Exception $e ) {
			// Update log with error
			$processing_time = microtime( true ) - $start_time;
			$this->update_log_error( $log_id, $e->getMessage(), $processing_time );

			// Queue for retry if configured
			$this->queue_retry( $webhook, $log_id );

			// Send admin notification if enabled
			$this->send_admin_notification( $webhook, $e->getMessage(), $event_type );
		}
	}

	/**
	 * Retry failed webhook
	 *
	 * @param int $log_id Log ID
	 */
	public function retry( $log_id ) {
		$log = $this->log_repo->get( $log_id );

		if ( ! $log ) {
			return;
		}

		$webhook = $this->webhook_repo->get( $log['webhook_id'] );

		if ( ! $webhook ) {
			return;
		}

		// Decode payload and headers
		$payload = json_decode( $log['payload'], true );
		$headers = json_decode( $log['headers'], true );

		// Update log status to processing
		$this->log_repo->update(
			$log_id,
			array( 'status' => 'processing' )
		);

		// Process the webhook
		$this->process(
			$webhook['id'],
			$payload,
			$headers,
			$log['event_type'],
			(bool) $log['signature_valid']
		);
	}

	/**
	 * Transform payload using mapping rules
	 *
	 * @param array $webhook Webhook configuration
	 * @param array $payload Original payload
	 * @return array Transformed payload
	 */
	private function transform_payload( $webhook, $payload ) {
		if ( empty( $webhook['payload_mapping'] ) ) {
			return $payload;
		}

		// Parse mapping rules
		$rules = $this->mapper->parse_rules( $webhook['payload_mapping'] );

		if ( empty( $rules ) ) {
			return $payload;
		}

		// Apply mapping
		$transformed = $this->mapper->map( $payload, $rules );

		// Allow filtering
		return apply_filters( 'webhook_router_transformed_payload', $transformed, $payload, $webhook );
	}

	/**
	 * Execute custom PHP script
	 *
	 * @param array $webhook Webhook configuration
	 * @param array $payload Transformed payload
	 * @param array $headers Request headers
	 * @throws \Exception If script execution fails
	 */
	private function execute_custom_script( $webhook, $payload, $headers ) {
		$script = trim( $webhook['custom_script'] );

		if ( empty( $script ) ) {
			return;
		}

		// Security check: only allow if user has manage_options capability
		if ( ! current_user_can( 'manage_options' ) && ! wp_doing_cron() ) {
			throw new \Exception( 'Unauthorized to execute custom scripts' );
		}

		// Make variables available to script
		// phpcs:ignore WordPress.PHP.DontExtract.extract_extract -- Intentional for custom script execution
		extract(
			array(
				'payload' => $payload,
				'webhook' => $webhook,
				'headers' => $headers,
			)
		);

		// Execute script in try-catch
		try {
			ob_start();
			// phpcs:ignore Squiz.PHP.Eval.Discouraged -- Required for custom script functionality
			eval( $script );
			$output = ob_get_clean();

			// Allow logging of script output
			do_action( 'webhook_router_custom_script_executed', $output, $webhook, $payload );

		} catch ( \Throwable $e ) {
			ob_end_clean();
			throw new \Exception( 'Custom script error: ' . $e->getMessage() );
		}
	}

	/**
	 * Dispatch WordPress action/hook
	 *
	 * @param array  $webhook    Webhook configuration
	 * @param array  $payload    Transformed payload
	 * @param string $event_type Event type
	 */
	private function dispatch_wordpress_action( $webhook, $payload, $event_type ) {
		// Generic webhook action
		do_action( 'webhook_router_webhook_received', $webhook, $payload, $event_type );

		// Endpoint-specific action
		do_action( 'webhook_router_endpoint_' . $webhook['endpoint'], $payload, $event_type );

		// Event-type-specific action if event type exists
		if ( $event_type ) {
			do_action( 'webhook_router_event_' . sanitize_key( $event_type ), $payload, $webhook );
		}
	}

	/**
	 * Forward webhook to external URL
	 *
	 * @param array $webhook Webhook configuration
	 * @param array $payload Transformed payload
	 * @param array $headers Original headers
	 * @return array Forwarding result
	 * @throws \Exception If forwarding fails
	 */
	private function forward_webhook( $webhook, $payload, $headers ) {
		$url         = $webhook['forward_to_url'];
		$use_cors    = ! empty( $webhook['enable_cors_proxy'] );
		$timeout     = ! empty( $webhook['timeout'] ) ? absint( $webhook['timeout'] ) : 30;
		$max_retries = ! empty( $webhook['retry_attempts'] ) ? absint( $webhook['retry_attempts'] ) : 3;

		// Merge custom headers with original headers
		$custom_headers  = ! empty( $webhook['headers'] ) ? $webhook['headers'] : array();
		$forward_headers = array_merge( $this->sanitize_headers( $headers ), $custom_headers );

		// Forward with retry
		$result = $this->forwarder->forward_with_retry(
			$url,
			$payload,
			$forward_headers,
			$use_cors,
			$max_retries,
			$timeout
		);

		if ( ! $result['success'] ) {
			throw new \Exception( $result['error'] ?? 'Forwarding failed' );
		}

		return $result;
	}

	/**
	 * Sanitize headers for forwarding
	 *
	 * @param array $headers Original headers
	 * @return array Sanitized headers
	 */
	private function sanitize_headers( $headers ) {
		$sanitized = array();

		// Skip security and WordPress-specific headers
		$skip_headers = array(
			'host',
			'cookie',
			'authorization',
			'x_wordpress_nonce',
			'x_wp_nonce',
		);

		foreach ( $headers as $key => $value ) {
			$key_lower = strtolower( $key );

			if ( in_array( $key_lower, $skip_headers, true ) ) {
				continue;
			}

			$sanitized[ $key ] = is_array( $value ) ? $value[0] : $value;
		}

		return $sanitized;
	}

	/**
	 * Find or create log entry
	 *
	 * @param int    $webhook_id      Webhook ID
	 * @param array  $payload         Payload
	 * @param array  $headers         Headers
	 * @param string $event_type      Event type
	 * @param bool   $signature_valid Signature valid
	 * @return int Log ID
	 */
	private function find_or_create_log( $webhook_id, $payload, $headers, $event_type, $signature_valid ) {
		// Try to find existing log entry created by WebhookReceiver
		$recent_logs = $this->log_repo->get_all(
			array(
				'webhook_id' => $webhook_id,
				'status'     => 'processing',
				'per_page'   => 1,
				'orderby'    => 'created_at',
				'order'      => 'DESC',
			)
		);

		if ( ! empty( $recent_logs['logs'] ) ) {
			return $recent_logs['logs'][0]['id'];
		}

		// Create new log entry if not found
		return $this->log_repo->create(
			array(
				'webhook_id'      => $webhook_id,
				'event_type'      => $event_type,
				'payload'         => wp_json_encode( $payload ),
				'headers'         => wp_json_encode( $headers ),
				'status'          => 'processing',
				'signature_valid' => $signature_valid ? 1 : 0,
			)
		);
	}

	/**
	 * Update log with success
	 *
	 * @param int   $log_id            Log ID
	 * @param float $processing_time   Processing time
	 * @param array $forwarding_result Forwarding result
	 */
	private function update_log_success( $log_id, $processing_time, $forwarding_result = null ) {
		$update_data = array(
			'status'          => 'success',
			'processing_time' => $processing_time,
		);

		if ( $forwarding_result ) {
			$update_data['forwarded_to']        = $forwarding_result['url'] ?? null;
			$update_data['forwarding_status']   = 'success';
			$update_data['forwarding_time']     = $forwarding_result['duration'] ?? 0;
			$update_data['forwarding_response'] = wp_json_encode( $forwarding_result['response'] ?? array() );
		}

		$this->log_repo->update( $log_id, $update_data );
	}

	/**
	 * Update log with error
	 *
	 * @param int    $log_id          Log ID
	 * @param string $error_message   Error message
	 * @param float  $processing_time Processing time
	 */
	private function update_log_error( $log_id, $error_message, $processing_time ) {
		$this->log_repo->update(
			$log_id,
			array(
				'status'          => 'failed',
				'error_message'   => $error_message,
				'processing_time' => $processing_time,
			)
		);
	}

	/**
	 * Queue webhook for retry
	 *
	 * @param array $webhook Webhook configuration
	 * @param int   $log_id  Log ID
	 */
	private function queue_retry( $webhook, $log_id ) {
		$retry_attempts = ! empty( $webhook['retry_attempts'] ) ? absint( $webhook['retry_attempts'] ) : 3;

		if ( $retry_attempts <= 0 ) {
			return;
		}

		// Get current retry count
		$log         = $this->log_repo->get( $log_id );
		$retry_count = 0; // TODO: Add retry_count column to logs table

		if ( $retry_count >= $retry_attempts ) {
			return;
		}

		// Schedule retry with exponential backoff
		$delay = pow( 2, $retry_count ) * 60; // 1min, 2min, 4min, 8min...

		if ( function_exists( 'as_schedule_single_action' ) ) {
			as_schedule_single_action(
				time() + $delay,
				'webhook_router_retry_webhook',
				array( $log_id ),
				'webhook-router'
			);
		}
	}

	/**
	 * Send admin notification for failed webhook
	 *
	 * @param array  $webhook      Webhook configuration
	 * @param string $error_message Error message
	 * @param string $event_type   Event type
	 */
	private function send_admin_notification( $webhook, $error_message, $event_type ) {
		if ( ! get_option( 'webhook_router_admin_email_notifications', false ) ) {
			return;
		}

		$admin_email = get_option( 'admin_email' );

		if ( empty( $admin_email ) ) {
			return;
		}

		$subject = sprintf(
			'[%s] Webhook Failed: %s',
			get_bloginfo( 'name' ),
			$webhook['name']
		);

		$message = sprintf(
			"Webhook processing failed:\n\n" .
			"Webhook: %s\n" .
			"Endpoint: %s\n" .
			"Event Type: %s\n" .
			"Error: %s\n\n" .
			'View logs: %s',
			$webhook['name'],
			$webhook['endpoint'],
			$event_type ?? 'N/A',
			$error_message,
			admin_url( 'admin.php?page=webhook-router-logs&webhook=' . $webhook['id'] )
		);

		wp_mail( $admin_email, $subject, $message );
	}

	/**
	 * Process failed webhooks queue
	 *
	 * @param int $limit Batch size
	 */
	public static function process_failed_queue( $limit = 20 ) {
		$log_repo  = new LogRepository();
		$processor = new self();

		$failed_logs = $log_repo->get_failed_for_retry( $limit );

		foreach ( $failed_logs as $log ) {
			$processor->retry( $log['id'] );
		}
	}
}
