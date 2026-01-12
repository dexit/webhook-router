<?php
/**
 * Webhook REST API Controller
 *
 * @package WebhookRouter
 */

namespace WebhookRouter\API;

use WebhookRouter\Database\WebhookRepository;
use WebhookRouter\Database\LogRepository;

/**
 * Webhook API Class
 *
 * Provides REST API endpoints for webhook management
 */
class WebhookAPI {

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
	 * API namespace
	 */
	const NAMESPACE = 'webhook-router/v1';

	/**
	 * Constructor
	 */
	public function __construct() {
		$this->webhook_repo = new WebhookRepository();
		$this->log_repo     = new LogRepository();

		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register REST API routes
	 */
	public function register_routes() {
		// List webhooks
		register_rest_route(
			self::NAMESPACE,
			'/webhooks',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'list_webhooks' ),
				'permission_callback' => array( $this, 'check_permission' ),
				'args'                => array(
					'status'   => array(
						'type'              => 'string',
						'enum'              => array( 'active', 'inactive', '' ),
						'sanitize_callback' => 'sanitize_text_field',
					),
					'per_page' => array(
						'type'              => 'integer',
						'default'           => 20,
						'minimum'           => 1,
						'maximum'           => 100,
						'sanitize_callback' => 'absint',
					),
					'page'     => array(
						'type'              => 'integer',
						'default'           => 1,
						'minimum'           => 1,
						'sanitize_callback' => 'absint',
					),
					'search'   => array(
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);

		// Get single webhook
		register_rest_route(
			self::NAMESPACE,
			'/webhooks/(?P<id>\d+)',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_webhook' ),
				'permission_callback' => array( $this, 'check_permission' ),
				'args'                => array(
					'id' => array(
						'type'              => 'integer',
						'required'          => true,
						'sanitize_callback' => 'absint',
						'validate_callback' => function ( $param ) {
							return is_numeric( $param );
						},
					),
				),
			)
		);

		// Create webhook
		register_rest_route(
			self::NAMESPACE,
			'/webhooks',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'create_webhook' ),
				'permission_callback' => array( $this, 'check_permission' ),
				'args'                => $this->get_webhook_schema(),
			)
		);

		// Update webhook
		register_rest_route(
			self::NAMESPACE,
			'/webhooks/(?P<id>\d+)',
			array(
				'methods'             => 'PUT',
				'callback'            => array( $this, 'update_webhook' ),
				'permission_callback' => array( $this, 'check_permission' ),
				'args'                => array_merge(
					array(
						'id' => array(
							'type'              => 'integer',
							'required'          => true,
							'sanitize_callback' => 'absint',
						),
					),
					$this->get_webhook_schema()
				),
			)
		);

		// Delete webhook
		register_rest_route(
			self::NAMESPACE,
			'/webhooks/(?P<id>\d+)',
			array(
				'methods'             => 'DELETE',
				'callback'            => array( $this, 'delete_webhook' ),
				'permission_callback' => array( $this, 'check_permission' ),
				'args'                => array(
					'id' => array(
						'type'              => 'integer',
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);

		// Test webhook
		register_rest_route(
			self::NAMESPACE,
			'/webhooks/(?P<id>\d+)/test',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'test_webhook' ),
				'permission_callback' => array( $this, 'check_permission' ),
				'args'                => array(
					'id' => array(
						'type'              => 'integer',
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);

		// Get webhook statistics
		register_rest_route(
			self::NAMESPACE,
			'/webhooks/(?P<id>\d+)/stats',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_webhook_stats' ),
				'permission_callback' => array( $this, 'check_permission' ),
				'args'                => array(
					'id' => array(
						'type'              => 'integer',
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);

		// Get webhook logs
		register_rest_route(
			self::NAMESPACE,
			'/webhooks/(?P<id>\d+)/logs',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_webhook_logs' ),
				'permission_callback' => array( $this, 'check_permission' ),
				'args'                => array(
					'id'       => array(
						'type'              => 'integer',
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
					'status'   => array(
						'type'              => 'string',
						'enum'              => array( 'success', 'failed', 'processing', '' ),
						'sanitize_callback' => 'sanitize_text_field',
					),
					'per_page' => array(
						'type'              => 'integer',
						'default'           => 50,
						'minimum'           => 1,
						'maximum'           => 100,
						'sanitize_callback' => 'absint',
					),
					'page'     => array(
						'type'              => 'integer',
						'default'           => 1,
						'minimum'           => 1,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);

		// Get global statistics
		register_rest_route(
			self::NAMESPACE,
			'/stats',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_global_stats' ),
				'permission_callback' => array( $this, 'check_permission' ),
			)
		);

		// List all logs
		register_rest_route(
			self::NAMESPACE,
			'/logs',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'list_logs' ),
				'permission_callback' => array( $this, 'check_permission' ),
				'args'                => array(
					'webhook_id' => array(
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
					),
					'status'     => array(
						'type'              => 'string',
						'enum'              => array( 'success', 'failed', 'processing', '' ),
						'sanitize_callback' => 'sanitize_text_field',
					),
					'event_type' => array(
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'per_page'   => array(
						'type'              => 'integer',
						'default'           => 50,
						'minimum'           => 1,
						'maximum'           => 100,
						'sanitize_callback' => 'absint',
					),
					'page'       => array(
						'type'              => 'integer',
						'default'           => 1,
						'minimum'           => 1,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);

		// Get single log
		register_rest_route(
			self::NAMESPACE,
			'/logs/(?P<id>\d+)',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_log' ),
				'permission_callback' => array( $this, 'check_permission' ),
				'args'                => array(
					'id' => array(
						'type'              => 'integer',
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);

		// Retry failed log
		register_rest_route(
			self::NAMESPACE,
			'/logs/(?P<id>\d+)/retry',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'retry_log' ),
				'permission_callback' => array( $this, 'check_permission' ),
				'args'                => array(
					'id' => array(
						'type'              => 'integer',
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);
	}

	/**
	 * Check permission
	 *
	 * @return bool
	 */
	public function check_permission() {
		return current_user_can( 'manage_options' );
	}

	/**
	 * Get webhook schema
	 *
	 * @return array
	 */
	private function get_webhook_schema() {
		return array(
			'name'              => array(
				'type'              => 'string',
				'required'          => true,
				'sanitize_callback' => 'sanitize_text_field',
			),
			'description'       => array(
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_textarea_field',
			),
			'endpoint'          => array(
				'type'              => 'string',
				'required'          => true,
				'sanitize_callback' => 'sanitize_title',
				'validate_callback' => function ( $param ) {
					return preg_match( '/^[a-z0-9-]+$/', $param );
				},
			),
			'secret'            => array(
				'type'              => 'string',
				'required'          => true,
				'sanitize_callback' => 'sanitize_text_field',
				'validate_callback' => function ( $param ) {
					return strlen( $param ) >= 16;
				},
			),
			'status'            => array(
				'type'              => 'string',
				'enum'              => array( 'active', 'inactive' ),
				'default'           => 'active',
				'sanitize_callback' => 'sanitize_text_field',
			),
			'event_types'       => array(
				'type'  => 'array',
				'items' => array(
					'type' => 'string',
				),
			),
			'retry_attempts'    => array(
				'type'              => 'integer',
				'default'           => 3,
				'minimum'           => 0,
				'maximum'           => 10,
				'sanitize_callback' => 'absint',
			),
			'timeout'           => array(
				'type'              => 'integer',
				'default'           => 30,
				'minimum'           => 5,
				'maximum'           => 300,
				'sanitize_callback' => 'absint',
			),
			'forward_to_url'    => array(
				'type'              => 'string',
				'format'            => 'uri',
				'sanitize_callback' => 'esc_url_raw',
			),
			'enable_cors_proxy' => array(
				'type'    => 'boolean',
				'default' => false,
			),
			'headers'           => array(
				'type' => 'object',
			),
			'signature_method'  => array(
				'type'              => 'string',
				'enum'              => array( 'auto', 'github', 'shopify', 'hubspot', 'twilio', 'stripe', 'generic' ),
				'default'           => 'auto',
				'sanitize_callback' => 'sanitize_text_field',
			),
			'payload_mapping'   => array(
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_textarea_field',
			),
			'custom_script'     => array(
				'type' => 'string',
			),
		);
	}

	/**
	 * List webhooks
	 *
	 * @param \WP_REST_Request $request Request object
	 * @return \WP_REST_Response
	 */
	public function list_webhooks( $request ) {
		$args = array(
			'status'   => $request->get_param( 'status' ),
			'per_page' => $request->get_param( 'per_page' ),
			'page'     => $request->get_param( 'page' ),
			'search'   => $request->get_param( 'search' ),
		);

		$result = $this->webhook_repo->get_all( $args );

		// Add webhook URLs to response
		foreach ( $result['webhooks'] as &$webhook ) {
			$webhook['url'] = rest_url( 'webhook-router/v1/receive/' . $webhook['endpoint'] );
		}

		return new \WP_REST_Response(
			array(
				'success'     => true,
				'webhooks'    => $result['webhooks'],
				'total'       => $result['total'],
				'page'        => $result['page'],
				'per_page'    => $result['per_page'],
				'total_pages' => $result['total_pages'],
			),
			200
		);
	}

	/**
	 * Get single webhook
	 *
	 * @param \WP_REST_Request $request Request object
	 * @return \WP_REST_Response
	 */
	public function get_webhook( $request ) {
		$webhook_id = $request->get_param( 'id' );
		$webhook    = $this->webhook_repo->get( $webhook_id );

		if ( ! $webhook ) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => 'Webhook not found',
				),
				404
			);
		}

		$webhook['url'] = rest_url( 'webhook-router/v1/receive/' . $webhook['endpoint'] );

		return new \WP_REST_Response(
			array(
				'success' => true,
				'webhook' => $webhook,
			),
			200
		);
	}

	/**
	 * Create webhook
	 *
	 * @param \WP_REST_Request $request Request object
	 * @return \WP_REST_Response
	 */
	public function create_webhook( $request ) {
		$data = array(
			'name'              => $request->get_param( 'name' ),
			'description'       => $request->get_param( 'description' ),
			'endpoint'          => $request->get_param( 'endpoint' ),
			'secret'            => $request->get_param( 'secret' ),
			'status'            => $request->get_param( 'status' ) ?? 'active',
			'event_types'       => $request->get_param( 'event_types' ) ?? array(),
			'retry_attempts'    => $request->get_param( 'retry_attempts' ) ?? 3,
			'timeout'           => $request->get_param( 'timeout' ) ?? 30,
			'forward_to_url'    => $request->get_param( 'forward_to_url' ),
			'enable_cors_proxy' => $request->get_param( 'enable_cors_proxy' ) ?? false,
			'headers'           => $request->get_param( 'headers' ) ?? array(),
			'signature_method'  => $request->get_param( 'signature_method' ) ?? 'auto',
			'payload_mapping'   => $request->get_param( 'payload_mapping' ),
			'custom_script'     => $request->get_param( 'custom_script' ),
		);

		// Check if endpoint already exists
		$existing = $this->webhook_repo->get_by_endpoint( $data['endpoint'] );
		if ( $existing ) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => 'Endpoint already exists',
				),
				400
			);
		}

		$webhook_id = $this->webhook_repo->create( $data );

		if ( ! $webhook_id ) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => 'Failed to create webhook',
				),
				500
			);
		}

		$webhook        = $this->webhook_repo->get( $webhook_id );
		$webhook['url'] = rest_url( 'webhook-router/v1/receive/' . $webhook['endpoint'] );

		return new \WP_REST_Response(
			array(
				'success' => true,
				'message' => 'Webhook created successfully',
				'webhook' => $webhook,
			),
			201
		);
	}

	/**
	 * Update webhook
	 *
	 * @param \WP_REST_Request $request Request object
	 * @return \WP_REST_Response
	 */
	public function update_webhook( $request ) {
		$webhook_id = $request->get_param( 'id' );
		$webhook    = $this->webhook_repo->get( $webhook_id );

		if ( ! $webhook ) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => 'Webhook not found',
				),
				404
			);
		}

		$data = array();

		// Only update provided fields
		$fields = array( 'name', 'description', 'secret', 'status', 'event_types', 'retry_attempts', 'timeout', 'forward_to_url', 'enable_cors_proxy', 'headers', 'signature_method', 'payload_mapping', 'custom_script' );

		foreach ( $fields as $field ) {
			$value = $request->get_param( $field );
			if ( null !== $value ) {
				$data[ $field ] = $value;
			}
		}

		$success = $this->webhook_repo->update( $webhook_id, $data );

		if ( ! $success ) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => 'Failed to update webhook',
				),
				500
			);
		}

		$webhook        = $this->webhook_repo->get( $webhook_id );
		$webhook['url'] = rest_url( 'webhook-router/v1/receive/' . $webhook['endpoint'] );

		return new \WP_REST_Response(
			array(
				'success' => true,
				'message' => 'Webhook updated successfully',
				'webhook' => $webhook,
			),
			200
		);
	}

	/**
	 * Delete webhook
	 *
	 * @param \WP_REST_Request $request Request object
	 * @return \WP_REST_Response
	 */
	public function delete_webhook( $request ) {
		$webhook_id = $request->get_param( 'id' );
		$webhook    = $this->webhook_repo->get( $webhook_id );

		if ( ! $webhook ) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => 'Webhook not found',
				),
				404
			);
		}

		$success = $this->webhook_repo->delete( $webhook_id );

		if ( ! $success ) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => 'Failed to delete webhook',
				),
				500
			);
		}

		return new \WP_REST_Response(
			array(
				'success' => true,
				'message' => 'Webhook deleted successfully',
			),
			200
		);
	}

	/**
	 * Test webhook
	 *
	 * @param \WP_REST_Request $request Request object
	 * @return \WP_REST_Response
	 */
	public function test_webhook( $request ) {
		$webhook_id = $request->get_param( 'id' );
		$webhook    = $this->webhook_repo->get( $webhook_id );

		if ( ! $webhook ) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => 'Webhook not found',
				),
				404
			);
		}

		$test_data = array(
			'event'      => 'test',
			'message'    => 'Test webhook from API',
			'timestamp'  => current_time( 'mysql' ),
			'webhook_id' => $webhook_id,
		);

		if ( ! empty( $webhook['forward_to_url'] ) ) {
			$forwarder = new WebhookForwarder();
			$result    = $forwarder->test_forward(
				$webhook['forward_to_url'],
				$webhook['headers'] ?? array(),
				(bool) $webhook['enable_cors_proxy']
			);

			return new \WP_REST_Response(
				array(
					'success' => $result['success'],
					'message' => $result['success'] ? 'Test webhook sent successfully' : 'Test webhook failed',
					'result'  => $result,
				),
				$result['success'] ? 200 : 500
			);
		}

		return new \WP_REST_Response(
			array(
				'success'   => true,
				'message'   => 'Test data generated (no forwarding URL configured)',
				'test_data' => $test_data,
			),
			200
		);
	}

	/**
	 * Get webhook statistics
	 *
	 * @param \WP_REST_Request $request Request object
	 * @return \WP_REST_Response
	 */
	public function get_webhook_stats( $request ) {
		$webhook_id = $request->get_param( 'id' );
		$webhook    = $this->webhook_repo->get( $webhook_id );

		if ( ! $webhook ) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => 'Webhook not found',
				),
				404
			);
		}

		$stats = $this->log_repo->get_statistics( array( 'webhook_id' => $webhook_id ) );

		return new \WP_REST_Response(
			array(
				'success'    => true,
				'webhook_id' => $webhook_id,
				'stats'      => $stats,
			),
			200
		);
	}

	/**
	 * Get webhook logs
	 *
	 * @param \WP_REST_Request $request Request object
	 * @return \WP_REST_Response
	 */
	public function get_webhook_logs( $request ) {
		$webhook_id = $request->get_param( 'id' );
		$webhook    = $this->webhook_repo->get( $webhook_id );

		if ( ! $webhook ) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => 'Webhook not found',
				),
				404
			);
		}

		$args = array(
			'webhook_id' => $webhook_id,
			'status'     => $request->get_param( 'status' ),
			'per_page'   => $request->get_param( 'per_page' ),
			'page'       => $request->get_param( 'page' ),
		);

		$result = $this->log_repo->get_all( $args );

		return new \WP_REST_Response(
			array(
				'success'     => true,
				'webhook_id'  => $webhook_id,
				'logs'        => $result['logs'],
				'total'       => $result['total'],
				'page'        => $result['page'],
				'per_page'    => $result['per_page'],
				'total_pages' => $result['total_pages'],
			),
			200
		);
	}

	/**
	 * Get global statistics
	 *
	 * @return \WP_REST_Response
	 */
	public function get_global_stats() {
		$stats          = $this->log_repo->get_statistics();
		$webhook_counts = $this->webhook_repo->get_count_by_status();

		return new \WP_REST_Response(
			array(
				'success'  => true,
				'webhooks' => $webhook_counts,
				'logs'     => $stats,
			),
			200
		);
	}

	/**
	 * List logs
	 *
	 * @param \WP_REST_Request $request Request object
	 * @return \WP_REST_Response
	 */
	public function list_logs( $request ) {
		$args = array(
			'webhook_id' => $request->get_param( 'webhook_id' ),
			'status'     => $request->get_param( 'status' ),
			'event_type' => $request->get_param( 'event_type' ),
			'per_page'   => $request->get_param( 'per_page' ),
			'page'       => $request->get_param( 'page' ),
		);

		$result = $this->log_repo->get_all( $args );

		return new \WP_REST_Response(
			array(
				'success'     => true,
				'logs'        => $result['logs'],
				'total'       => $result['total'],
				'page'        => $result['page'],
				'per_page'    => $result['per_page'],
				'total_pages' => $result['total_pages'],
			),
			200
		);
	}

	/**
	 * Get single log
	 *
	 * @param \WP_REST_Request $request Request object
	 * @return \WP_REST_Response
	 */
	public function get_log( $request ) {
		$log_id = $request->get_param( 'id' );
		$log    = $this->log_repo->get( $log_id );

		if ( ! $log ) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => 'Log not found',
				),
				404
			);
		}

		return new \WP_REST_Response(
			array(
				'success' => true,
				'log'     => $log,
			),
			200
		);
	}

	/**
	 * Retry failed log
	 *
	 * @param \WP_REST_Request $request Request object
	 * @return \WP_REST_Response
	 */
	public function retry_log( $request ) {
		$log_id = $request->get_param( 'id' );
		$log    = $this->log_repo->get( $log_id );

		if ( ! $log ) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => 'Log not found',
				),
				404
			);
		}

		if ( $log['status'] !== 'failed' ) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => 'Only failed webhooks can be retried',
				),
				400
			);
		}

		$processor = new \WebhookRouter\Queue\WebhookProcessor();
		$processor->retry( $log_id );

		return new \WP_REST_Response(
			array(
				'success' => true,
				'message' => 'Webhook queued for retry',
			),
			200
		);
	}
}
