<?php
/**
 * Webhook Receiver
 *
 * @package WebhookRouter
 */

namespace WebhookRouter\API;

use WebhookRouter\Database\WebhookRepository;
use WebhookRouter\Database\LogRepository;

/**
 * Webhook Receiver Class
 *
 * Handles incoming webhook requests via REST API
 */
class WebhookReceiver {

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
	 * Signature verifier
	 *
	 * @var SignatureVerifier
	 */
	private $verifier;

	/**
	 * Constructor
	 */
	public function __construct() {
		$this->webhook_repo = new WebhookRepository();
		$this->log_repo     = new LogRepository();
		$this->verifier     = new SignatureVerifier();

		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register REST API routes
	 */
	public function register_routes() {
		register_rest_route(
			'webhook-router/v1',
			'/receive/(?P<endpoint>[a-z0-9-]+)',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'handle_webhook' ),
				'permission_callback' => '__return_true', // Public endpoint
				'args'                => array(
					'endpoint' => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_title',
						'validate_callback' => function ( $param ) {
							return preg_match( '/^[a-z0-9-]+$/', $param );
						},
					),
				),
			)
		);

		// Health check endpoint
		register_rest_route(
			'webhook-router/v1',
			'/health',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'health_check' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * Handle incoming webhook
	 *
	 * @param \WP_REST_Request $request Request object
	 * @return \WP_REST_Response
	 */
	public function handle_webhook( $request ) {
		$start_time = microtime( true );
		$endpoint   = $request->get_param( 'endpoint' );

		// Get webhook configuration
		$webhook = $this->webhook_repo->get_by_endpoint( $endpoint );

		if ( ! $webhook ) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => 'Webhook endpoint not found',
				),
				404
			);
		}

		// Check if webhook is active
		if ( $webhook['status'] !== 'active' ) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => 'Webhook is not active',
				),
				403
			);
		}

		// Check rate limiting
		if ( $this->is_rate_limited( $webhook['id'], $endpoint ) ) {
			$this->log_webhook(
				$webhook['id'],
				array(),
				array(),
				'failed',
				'Rate limit exceeded',
				0,
				$this->get_client_ip()
			);

			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => 'Rate limit exceeded',
				),
				429
			);
		}

		// Get request body
		$body    = $request->get_body();
		$payload = json_decode( $body, true );

		if ( json_last_error() !== JSON_ERROR_NONE ) {
			$payload = array( 'raw' => $body );
		}

		// Get headers
		$headers = $request->get_headers();

		// Verify signature if required
		$signature_valid = true;
		if ( get_option( 'webhook_router_require_signature', true ) || ! empty( $webhook['secret'] ) ) {
			$signature_valid = $this->verify_signature( $webhook, $body, $headers );

			if ( ! $signature_valid ) {
				$this->log_webhook(
					$webhook['id'],
					$payload,
					$headers,
					'failed',
					'Invalid signature',
					microtime( true ) - $start_time,
					$this->get_client_ip(),
					null,
					false
				);

				return new \WP_REST_Response(
					array(
						'success' => false,
						'message' => 'Invalid signature',
					),
					401
				);
			}
		}

		// Check event type filtering
		if ( ! empty( $webhook['event_types'] ) ) {
			$event_type = $this->extract_event_type( $payload, $headers );

			if ( ! in_array( $event_type, $webhook['event_types'], true ) ) {
				$this->log_webhook(
					$webhook['id'],
					$payload,
					$headers,
					'failed',
					'Event type not allowed: ' . $event_type,
					microtime( true ) - $start_time,
					$this->get_client_ip(),
					$event_type,
					$signature_valid
				);

				return new \WP_REST_Response(
					array(
						'success' => false,
						'message' => 'Event type not allowed',
					),
					403
				);
			}
		}

		// Queue webhook for processing
		$event_type = $this->extract_event_type( $payload, $headers );
		$this->queue_webhook( $webhook, $payload, $headers, $event_type, $signature_valid );

		$processing_time = microtime( true ) - $start_time;

		// Log successful reception
		$log_id = $this->log_webhook(
			$webhook['id'],
			$payload,
			$headers,
			'processing',
			null,
			$processing_time,
			$this->get_client_ip(),
			$event_type,
			$signature_valid
		);

		// Return success response
		return new \WP_REST_Response(
			array(
				'success' => true,
				'message' => 'Webhook received and queued for processing',
				'log_id'  => $log_id,
			),
			202 // Accepted
		);
	}

	/**
	 * Health check endpoint
	 *
	 * @return \WP_REST_Response
	 */
	public function health_check() {
		global $wpdb;

		$health = array(
			'status'  => 'healthy',
			'version' => WEBHOOK_ROUTER_VERSION,
			'checks'  => array(
				'database' => false,
				'tables'   => false,
				'writable' => false,
			),
		);

		// Check database connection
		$health['checks']['database'] = $wpdb->check_connection();

		// Check if tables exist
		$table_name              = $wpdb->prefix . 'webhook_router_webhooks';
		$health['checks']['tables'] = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name ) ) === $table_name;

		// Check if we can write to database
		try {
			$health['checks']['writable'] = $wpdb->query( 'SELECT 1' ) !== false;
		} catch ( \Exception $e ) {
			$health['checks']['writable'] = false;
		}

		$all_healthy      = $health['checks']['database'] && $health['checks']['tables'] && $health['checks']['writable'];
		$health['status'] = $all_healthy ? 'healthy' : 'unhealthy';

		return new \WP_REST_Response( $health, $all_healthy ? 200 : 503 );
	}

	/**
	 * Verify webhook signature
	 *
	 * @param array  $webhook Webhook configuration
	 * @param string $body    Request body
	 * @param array  $headers Request headers
	 * @return bool
	 */
	private function verify_signature( $webhook, $body, $headers ) {
		if ( empty( $webhook['secret'] ) ) {
			return true; // No secret configured, skip verification
		}

		// Try common signature header names
		$signature_headers = array(
			'x_hub_signature_256',
			'x_hub_signature',
			'x_shopify_hmac_sha256',
			'x_stripe_signature',
			'x_twilio_signature',
			'x_webhook_signature',
		);

		$signature = null;
		foreach ( $signature_headers as $header ) {
			if ( isset( $headers[ $header ] ) ) {
				$signature = is_array( $headers[ $header ] ) ? $headers[ $header ][0] : $headers[ $header ];
				break;
			}
		}

		if ( empty( $signature ) ) {
			return false; // No signature header found
		}

		// Build context for verification
		$context = array(
			'timestamp' => $headers['x_hubspot_request_timestamp'][0] ?? $headers['x_request_timestamp'][0] ?? null,
			'url'       => rest_url( 'webhook-router/v1/receive/' . $webhook['endpoint'] ),
			'params'    => array(), // POST params for Twilio
		);

		// Verify signature
		return $this->verifier->verify(
			$body,
			$signature,
			$webhook['secret'],
			$webhook['signature_method'] ?? 'auto',
			$context
		);
	}

	/**
	 * Extract event type from payload or headers
	 *
	 * @param array $payload Webhook payload
	 * @param array $headers Request headers
	 * @return string
	 */
	private function extract_event_type( $payload, $headers ) {
		// Try common event type locations
		$event_keys = array(
			'event',
			'event_type',
			'type',
			'action',
			'eventType',
		);

		foreach ( $event_keys as $key ) {
			if ( isset( $payload[ $key ] ) ) {
				return sanitize_text_field( $payload[ $key ] );
			}
		}

		// Check headers
		if ( isset( $headers['x_event_type'] ) ) {
			return sanitize_text_field( is_array( $headers['x_event_type'] ) ? $headers['x_event_type'][0] : $headers['x_event_type'] );
		}

		if ( isset( $headers['x_github_event'] ) ) {
			return sanitize_text_field( is_array( $headers['x_github_event'] ) ? $headers['x_github_event'][0] : $headers['x_github_event'] );
		}

		return 'webhook'; // Default event type
	}

	/**
	 * Check if request is rate limited
	 *
	 * @param int    $webhook_id Webhook ID
	 * @param string $endpoint   Endpoint slug
	 * @return bool
	 */
	private function is_rate_limited( $webhook_id, $endpoint ) {
		if ( ! get_option( 'webhook_router_enable_rate_limiting', true ) ) {
			return false;
		}

		$limit = absint( get_option( 'webhook_router_rate_limit_requests', 100 ) );

		if ( $limit <= 0 ) {
			return false;
		}

		$transient_key = 'webhook_router_rate_limit_' . $webhook_id;
		$current_count = get_transient( $transient_key );

		if ( false === $current_count ) {
			// First request in this minute
			set_transient( $transient_key, 1, 60 );
			return false;
		}

		if ( $current_count >= $limit ) {
			// Rate limit exceeded
			return true;
		}

		// Increment counter
		set_transient( $transient_key, $current_count + 1, 60 );

		return false;
	}

	/**
	 * Queue webhook for processing
	 *
	 * @param array  $webhook        Webhook configuration
	 * @param array  $payload        Webhook payload
	 * @param array  $headers        Request headers
	 * @param string $event_type     Event type
	 * @param bool   $signature_valid Signature validation result
	 */
	private function queue_webhook( $webhook, $payload, $headers, $event_type, $signature_valid ) {
		// Use Action Scheduler to queue the webhook
		if ( function_exists( 'as_enqueue_async_action' ) ) {
			as_enqueue_async_action(
				'webhook_router_process_webhook',
				array(
					'webhook_id'      => $webhook['id'],
					'payload'         => $payload,
					'headers'         => $headers,
					'event_type'      => $event_type,
					'signature_valid' => $signature_valid,
				),
				'webhook-router'
			);
		} else {
			// Fallback: process immediately if Action Scheduler not available
			do_action(
				'webhook_router_process_webhook',
				$webhook['id'],
				$payload,
				$headers,
				$event_type,
				$signature_valid
			);
		}
	}

	/**
	 * Log webhook reception
	 *
	 * @param int     $webhook_id      Webhook ID
	 * @param array   $payload         Webhook payload
	 * @param array   $headers         Request headers
	 * @param string  $status          Status (processing, success, failed)
	 * @param string  $error_message   Error message if failed
	 * @param float   $processing_time Processing time in seconds
	 * @param string  $ip_address      Client IP address
	 * @param string  $event_type      Event type
	 * @param bool    $signature_valid Signature validation result
	 * @return int Log ID
	 */
	private function log_webhook( $webhook_id, $payload, $headers, $status, $error_message = null, $processing_time = 0, $ip_address = null, $event_type = null, $signature_valid = null ) {
		return $this->log_repo->create(
			array(
				'webhook_id'      => $webhook_id,
				'event_type'      => $event_type,
				'payload'         => wp_json_encode( $payload ),
				'headers'         => wp_json_encode( $headers ),
				'status'          => $status,
				'error_message'   => $error_message,
				'processing_time' => $processing_time,
				'ip_address'      => $ip_address,
				'signature_valid' => $signature_valid ? 1 : 0,
			)
		);
	}

	/**
	 * Get client IP address
	 *
	 * @return string
	 */
	private function get_client_ip() {
		$ip_keys = array(
			'HTTP_CF_CONNECTING_IP', // Cloudflare
			'HTTP_X_REAL_IP',
			'HTTP_X_FORWARDED_FOR',
			'HTTP_CLIENT_IP',
			'REMOTE_ADDR',
		);

		foreach ( $ip_keys as $key ) {
			if ( isset( $_SERVER[ $key ] ) && filter_var( wp_unslash( $_SERVER[ $key ] ), FILTER_VALIDATE_IP ) ) {
				return sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) );
			}
		}

		return 'unknown';
	}
}
