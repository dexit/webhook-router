<?php
/**
 * Admin Settings
 *
 * @package WebhookRouter
 */

namespace WebhookRouter\Admin;

/**
 * Admin Settings Class
 */
class Settings {

	/**
	 * Menu slug
	 */
	const MENU_SLUG = 'webhook-router';

	/**
	 * Constructor
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_post_webhook_router_save_webhook', array( $this, 'handle_save_webhook' ) );
		add_action( 'wp_ajax_webhook_router_test_webhook', array( $this, 'ajax_test_webhook' ) );
		add_action( 'wp_ajax_webhook_router_generate_secret', array( $this, 'ajax_generate_secret' ) );
		add_action( 'wp_ajax_webhook_router_delete_webhook', array( $this, 'ajax_delete_webhook' ) );
		add_action( 'wp_ajax_webhook_router_delete_log', array( $this, 'ajax_delete_log' ) );
		add_action( 'wp_ajax_webhook_router_retry_log', array( $this, 'ajax_retry_log' ) );
		add_action( 'wp_ajax_webhook_router_clear_logs', array( $this, 'ajax_clear_logs' ) );
		add_action( 'wp_ajax_webhook_router_reset_stats', array( $this, 'ajax_reset_stats' ) );
	}

	/**
	 * Register admin menu
	 */
	public function register_menu() {
		// Main menu
		add_menu_page(
			__( 'Webhook Router', 'webhook-router' ),
			__( 'Webhooks', 'webhook-router' ),
			'manage_options',
			self::MENU_SLUG,
			array( $this, 'render_webhooks_page' ),
			'dashicons-admin-site-alt3',
			80
		);

		// Webhooks list (same as main)
		add_submenu_page(
			self::MENU_SLUG,
			__( 'All Webhooks', 'webhook-router' ),
			__( 'All Webhooks', 'webhook-router' ),
			'manage_options',
			self::MENU_SLUG,
			array( $this, 'render_webhooks_page' )
		);

		// Add new webhook
		add_submenu_page(
			self::MENU_SLUG,
			__( 'Add New Webhook', 'webhook-router' ),
			__( 'Add New', 'webhook-router' ),
			'manage_options',
			self::MENU_SLUG . '-add',
			array( $this, 'render_add_webhook_page' )
		);

		// Logs
		add_submenu_page(
			self::MENU_SLUG,
			__( 'Webhook Logs', 'webhook-router' ),
			__( 'Logs', 'webhook-router' ),
			'manage_options',
			self::MENU_SLUG . '-logs',
			array( $this, 'render_logs_page' )
		);

		// Settings
		add_submenu_page(
			self::MENU_SLUG,
			__( 'Settings', 'webhook-router' ),
			__( 'Settings', 'webhook-router' ),
			'manage_options',
			self::MENU_SLUG . '-settings',
			array( $this, 'render_settings_page' )
		);

		// Hidden edit page (no menu item)
		add_submenu_page(
			null, // No parent = hidden
			__( 'Edit Webhook', 'webhook-router' ),
			__( 'Edit Webhook', 'webhook-router' ),
			'manage_options',
			self::MENU_SLUG . '-edit',
			array( $this, 'render_edit_webhook_page' )
		);

		// Hidden view log page
		add_submenu_page(
			null,
			__( 'View Log', 'webhook-router' ),
			__( 'View Log', 'webhook-router' ),
			'manage_options',
			self::MENU_SLUG . '-view-log',
			array( $this, 'render_view_log_page' )
		);
	}

	/**
	 * Register plugin settings
	 */
	public function register_settings() {
		register_setting( 'webhook_router_settings', 'webhook_router_enable_rate_limiting' );
		register_setting( 'webhook_router_settings', 'webhook_router_rate_limit_requests' );
		register_setting( 'webhook_router_settings', 'webhook_router_default_retry_attempts' );
		register_setting( 'webhook_router_settings', 'webhook_router_log_retention_days' );
		register_setting( 'webhook_router_settings', 'webhook_router_enable_debug' );
		register_setting( 'webhook_router_settings', 'webhook_router_admin_email_notifications' );
		register_setting( 'webhook_router_settings', 'webhook_router_require_signature' );
		register_setting( 'webhook_router_settings', 'webhook_router_enable_forwarding' );
		register_setting( 'webhook_router_settings', 'webhook_router_enable_cors_proxy' );
		register_setting( 'webhook_router_settings', 'webhook_router_cors_proxy_url' );
	}

	/**
	 * Render webhooks list page
	 */
	public function render_webhooks_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( __( 'Access denied', 'webhook-router' ) );
		}

		$list_table = new WebhookListTable();
		$list_table->prepare_items();

		include WEBHOOK_ROUTER_PATH . 'src/Admin/views/webhooks-list.php';
	}

	/**
	 * Render add webhook page
	 */
	public function render_add_webhook_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( __( 'Access denied', 'webhook-router' ) );
		}

		$edit_screen = new EditScreen();
		$edit_screen->render( 'add' );
	}

	/**
	 * Render edit webhook page
	 */
	public function render_edit_webhook_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( __( 'Access denied', 'webhook-router' ) );
		}

		$webhook_id = isset( $_GET['webhook'] ) ? absint( $_GET['webhook'] ) : 0;

		if ( ! $webhook_id ) {
			wp_die( __( 'Invalid webhook ID', 'webhook-router' ) );
		}

		$edit_screen = new EditScreen();
		$edit_screen->render( 'edit', $webhook_id );
	}

	/**
	 * Render logs page
	 */
	public function render_logs_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( __( 'Access denied', 'webhook-router' ) );
		}

		$list_table = new LogListTable();
		$list_table->prepare_items();

		include WEBHOOK_ROUTER_PATH . 'src/Admin/views/logs-list.php';
	}

	/**
	 * Render view log page
	 */
	public function render_view_log_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( __( 'Access denied', 'webhook-router' ) );
		}

		$log_id = isset( $_GET['log'] ) ? absint( $_GET['log'] ) : 0;

		if ( ! $log_id ) {
			wp_die( __( 'Invalid log ID', 'webhook-router' ) );
		}

		$log_repo = new \WebhookRouter\Database\LogRepository();
		$log      = $log_repo->get( $log_id );

		if ( ! $log ) {
			wp_die( __( 'Log not found', 'webhook-router' ) );
		}

		include WEBHOOK_ROUTER_PATH . 'src/Admin/views/log-detail.php';
	}

	/**
	 * Render settings page
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( __( 'Access denied', 'webhook-router' ) );
		}

		include WEBHOOK_ROUTER_PATH . 'src/Admin/views/settings.php';
	}

	/**
	 * Handle save webhook form submission
	 */
	public function handle_save_webhook() {
		// Verify nonce
		if ( ! isset( $_POST['webhook_router_nonce'] ) || ! wp_verify_nonce( $_POST['webhook_router_nonce'], 'webhook_router_save_webhook' ) ) {
			wp_die( __( 'Security check failed', 'webhook-router' ) );
		}

		// Check permissions
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( __( 'Access denied', 'webhook-router' ) );
		}

		$webhook_id = isset( $_POST['webhook_id'] ) ? absint( $_POST['webhook_id'] ) : 0;
		$is_new     = empty( $webhook_id );

		// Prepare data
		$data = array(
			'name'              => sanitize_text_field( $_POST['name'] ?? '' ),
			'description'       => sanitize_textarea_field( $_POST['description'] ?? '' ),
			'endpoint'          => sanitize_title( $_POST['endpoint'] ?? '' ),
			'secret'            => sanitize_text_field( $_POST['secret'] ?? '' ),
			'status'            => sanitize_text_field( $_POST['status'] ?? 'active' ),
			'retry_attempts'    => absint( $_POST['retry_attempts'] ?? 3 ),
			'timeout'           => absint( $_POST['timeout'] ?? 30 ),
			'forward_to_url'    => esc_url_raw( $_POST['forward_to_url'] ?? '' ),
			'enable_cors_proxy' => isset( $_POST['enable_cors_proxy'] ) ? 1 : 0,
		);

		// Parse event types
		$event_types         = array_filter( array_map( 'trim', explode( ',', $_POST['event_types'] ?? '' ) ) );
		$data['event_types'] = $event_types;

		// Parse custom headers
		$headers = array();
		if ( ! empty( $_POST['header_keys'] ) && is_array( $_POST['header_keys'] ) ) {
			foreach ( $_POST['header_keys'] as $index => $key ) {
				if ( ! empty( $key ) && ! empty( $_POST['header_values'][ $index ] ) ) {
					$headers[ sanitize_text_field( $key ) ] = sanitize_text_field( $_POST['header_values'][ $index ] );
				}
			}
		}
		$data['headers'] = $headers;

		// Add advanced fields
		$data['signature_method'] = sanitize_text_field( $_POST['signature_method'] ?? 'auto' );
		$data['payload_mapping']  = isset( $_POST['payload_mapping'] ) ? sanitize_textarea_field( $_POST['payload_mapping'] ) : '';
		$data['custom_script']    = isset( $_POST['custom_script'] ) ? wp_unslash( $_POST['custom_script'] ) : '';

		// Validate
		$errors = $this->validate_webhook_data( $data );

		if ( ! empty( $errors ) ) {
			$error_message = implode( '<br>', $errors );
			$redirect      = add_query_arg(
				array(
					'page'    => $is_new ? self::MENU_SLUG . '-add' : self::MENU_SLUG . '-edit',
					'webhook' => $webhook_id,
					'error'   => urlencode( $error_message ),
				),
				admin_url( 'admin.php' )
			);
			wp_redirect( $redirect );
			exit;
		}

		$repo = new \WebhookRouter\Database\WebhookRepository();

		if ( $is_new ) {
			// Create
			$new_id = $repo->create( $data );
			if ( $new_id ) {
				$redirect = add_query_arg(
					array(
						'page'    => self::MENU_SLUG,
						'message' => 'created',
					),
					admin_url( 'admin.php' )
				);
			} else {
				$redirect = add_query_arg(
					array(
						'page'  => self::MENU_SLUG . '-add',
						'error' => urlencode( __( 'Failed to create webhook', 'webhook-router' ) ),
					),
					admin_url( 'admin.php' )
				);
			}
		} else {
			// Update
			$success = $repo->update( $webhook_id, $data );
			if ( $success ) {
				$redirect = add_query_arg(
					array(
						'page'    => self::MENU_SLUG,
						'message' => 'updated',
					),
					admin_url( 'admin.php' )
				);
			} else {
				$redirect = add_query_arg(
					array(
						'page'    => self::MENU_SLUG . '-edit',
						'webhook' => $webhook_id,
						'error'   => urlencode( __( 'Failed to update webhook', 'webhook-router' ) ),
					),
					admin_url( 'admin.php' )
				);
			}
		}

		wp_redirect( $redirect );
		exit;
	}

	/**
	 * Validate webhook data
	 *
	 * @param array $data Webhook data
	 * @return array Validation errors
	 */
	private function validate_webhook_data( $data ) {
		$errors = array();

		if ( empty( $data['name'] ) ) {
			$errors[] = __( 'Name is required', 'webhook-router' );
		}

		if ( empty( $data['endpoint'] ) ) {
			$errors[] = __( 'Endpoint is required', 'webhook-router' );
		}

		if ( empty( $data['secret'] ) ) {
			$errors[] = __( 'Secret key is required', 'webhook-router' );
		} elseif ( strlen( $data['secret'] ) < 16 ) {
			$errors[] = __( 'Secret key must be at least 16 characters', 'webhook-router' );
		}

		if ( ! empty( $data['forward_to_url'] ) && ! filter_var( $data['forward_to_url'], FILTER_VALIDATE_URL ) ) {
			$errors[] = __( 'Forward URL must be a valid URL', 'webhook-router' );
		}

		if ( $data['retry_attempts'] < 0 || $data['retry_attempts'] > 10 ) {
			$errors[] = __( 'Retry attempts must be between 0 and 10', 'webhook-router' );
		}

		if ( $data['timeout'] < 5 || $data['timeout'] > 300 ) {
			$errors[] = __( 'Timeout must be between 5 and 300 seconds', 'webhook-router' );
		}

		return $errors;
	}

	/**
	 * AJAX: Test webhook
	 */
	public function ajax_test_webhook() {
		check_ajax_referer( 'webhook-router-admin', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Access denied', 'webhook-router' ) ) );
		}

		$webhook_id = isset( $_POST['webhook_id'] ) ? absint( $_POST['webhook_id'] ) : 0;

		if ( ! $webhook_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid webhook ID', 'webhook-router' ) ) );
		}

		$repo    = new \WebhookRouter\Database\WebhookRepository();
		$webhook = $repo->get( $webhook_id );

		if ( ! $webhook ) {
			wp_send_json_error( array( 'message' => __( 'Webhook not found', 'webhook-router' ) ) );
		}

		// Send test webhook
		$test_data = array(
			'event'      => 'test',
			'message'    => 'Test webhook from WordPress',
			'timestamp'  => current_time( 'mysql' ),
			'webhook_id' => $webhook_id,
		);

		// If forwarding is configured, test it
		if ( ! empty( $webhook['forward_to_url'] ) ) {
			$forwarder = new \WebhookRouter\API\WebhookForwarder();
			$result    = $forwarder->test_forward(
				$webhook['forward_to_url'],
				$webhook['headers'] ?? array(),
				(bool) $webhook['enable_cors_proxy']
			);

			wp_send_json_success(
				array(
					'message' => __( 'Test webhook sent', 'webhook-router' ),
					'result'  => $result,
				)
			);
		} else {
			wp_send_json_success(
				array(
					'message'   => __( 'Test data prepared (no forwarding URL configured)', 'webhook-router' ),
					'test_data' => $test_data,
				)
			);
		}
	}

	/**
	 * AJAX: Generate secret key
	 */
	public function ajax_generate_secret() {
		check_ajax_referer( 'webhook-router-admin', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Access denied', 'webhook-router' ) ) );
		}

		$secret = wp_generate_password( 32, false );

		wp_send_json_success( array( 'secret' => $secret ) );
	}

	/**
	 * AJAX: Delete webhook
	 */
	public function ajax_delete_webhook() {
		check_ajax_referer( 'webhook-router-admin', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Access denied', 'webhook-router' ) ) );
		}

		$webhook_id = isset( $_POST['webhook_id'] ) ? absint( $_POST['webhook_id'] ) : 0;

		if ( ! $webhook_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid webhook ID', 'webhook-router' ) ) );
		}

		$repo    = new \WebhookRouter\Database\WebhookRepository();
		$success = $repo->delete( $webhook_id );

		if ( $success ) {
			wp_send_json_success( array( 'message' => __( 'Webhook deleted', 'webhook-router' ) ) );
		} else {
			wp_send_json_error( array( 'message' => __( 'Failed to delete webhook', 'webhook-router' ) ) );
		}
	}

	/**
	 * AJAX: Delete log
	 */
	public function ajax_delete_log() {
		check_ajax_referer( 'webhook-router-admin', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Access denied', 'webhook-router' ) ) );
		}

		$log_id = isset( $_POST['log_id'] ) ? absint( $_POST['log_id'] ) : 0;

		if ( ! $log_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid log ID', 'webhook-router' ) ) );
		}

		$repo    = new \WebhookRouter\Database\LogRepository();
		$success = $repo->delete( $log_id );

		if ( $success ) {
			wp_send_json_success( array( 'message' => __( 'Log deleted', 'webhook-router' ) ) );
		} else {
			wp_send_json_error( array( 'message' => __( 'Failed to delete log', 'webhook-router' ) ) );
		}
	}

	/**
	 * AJAX: Retry failed log
	 */
	public function ajax_retry_log() {
		check_ajax_referer( 'webhook-router-admin', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Access denied', 'webhook-router' ) ) );
		}

		$log_id = isset( $_POST['log_id'] ) ? absint( $_POST['log_id'] ) : 0;

		if ( ! $log_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid log ID', 'webhook-router' ) ) );
		}

		// Queue for retry
		$processor = new \WebhookRouter\Queue\WebhookProcessor();
		$processor->retry( $log_id );

		wp_send_json_success( array( 'message' => __( 'Webhook queued for retry', 'webhook-router' ) ) );
	}

	/**
	 * AJAX: Clear all logs
	 */
	public function ajax_clear_logs() {
		check_ajax_referer( 'webhook-router-admin', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Access denied', 'webhook-router' ) ) );
		}

		global $wpdb;
		$table_name = $wpdb->prefix . 'webhook_router_logs';
		$deleted    = $wpdb->query( "TRUNCATE TABLE {$table_name}" );

		if ( false !== $deleted ) {
			wp_send_json_success( array( 'message' => __( 'All logs cleared', 'webhook-router' ) ) );
		} else {
			wp_send_json_error( array( 'message' => __( 'Failed to clear logs', 'webhook-router' ) ) );
		}
	}

	/**
	 * AJAX: Reset statistics
	 */
	public function ajax_reset_stats() {
		check_ajax_referer( 'webhook-router-admin', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Access denied', 'webhook-router' ) ) );
		}

		// Clear all transients related to stats
		global $wpdb;
		$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_webhook_router_%'" );
		$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_timeout_webhook_router_%'" );

		wp_send_json_success( array( 'message' => __( 'Statistics reset', 'webhook-router' ) ) );
	}
}
