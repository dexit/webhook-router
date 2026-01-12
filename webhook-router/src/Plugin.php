<?php
/**
 * Main Plugin Class
 *
 * @package WebhookRouter
 */

namespace WebhookRouter;

use WebhookRouter\Admin\Settings;
use WebhookRouter\API\WebhookReceiver;
use WebhookRouter\API\AutocompleteAPI;
use WebhookRouter\Queue\WebhookProcessor;
use WebhookRouter\Database\Schema;
use WebhookRouter\CLI\WebhookCommand;

/**
 * Main Plugin Class - Singleton
 */
class Plugin {

	/**
	 * Plugin instance
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Private constructor to prevent direct instantiation
	 */
	private function __construct() {
		// Prevent direct instantiation
	}

	/**
	 * Get plugin instance
	 *
	 * @return Plugin
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Initialize plugin
	 */
	public function init() {
		$this->register_hooks();
		$this->load_dependencies();
		$this->register_cli_commands();
	}

	/**
	 * Register WordPress hooks
	 */
	private function register_hooks() {
		// Admin hooks
		if ( is_admin() ) {
			add_action( 'admin_menu', array( $this, 'register_admin_menu' ) );
			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		}

		// REST API hooks
		add_action( 'rest_api_init', array( $this, 'register_rest_routes' ) );

		// Action Scheduler hooks
		add_action( 'webhook_router_process_webhook', array( WebhookProcessor::class, 'process' ), 10, 3 );
	}

	/**
	 * Load dependencies
	 */
	private function load_dependencies() {
		// Load admin classes only in admin
		if ( is_admin() ) {
			new Settings();
		}

		// Always load API classes
		new API\WebhookReceiver();
		new API\WebhookAPI();
		new Queue\WebhookProcessor();

		// Load autocomplete API for admin
		$autocomplete_api = new AutocompleteAPI();
		add_action( 'rest_api_init', array( $autocomplete_api, 'register_routes' ) );
	}

	/**
	 * Register admin menu
	 */
	public function register_admin_menu() {
		// This will be handled by Settings class
	}

	/**
	 * Register REST API routes
	 */
	public function register_rest_routes() {
		// This will be handled by WebhookReceiver class
	}

	/**
	 * Enqueue admin assets
	 *
	 * @param string $hook Current admin page hook
	 */
	public function enqueue_admin_assets( $hook ) {
		// Only load on our plugin pages
		if ( strpos( $hook, 'webhook-router' ) === false ) {
			return;
		}

		// Enqueue CSS
		wp_enqueue_style(
			'webhook-router-admin',
			WEBHOOK_ROUTER_URL . 'assets/css/admin.css',
			array(),
			WEBHOOK_ROUTER_VERSION
		);

		// Enqueue JS
		wp_enqueue_script(
			'webhook-router-admin',
			WEBHOOK_ROUTER_URL . 'assets/js/admin.js',
			array( 'jquery' ),
			WEBHOOK_ROUTER_VERSION,
			true
		);

		// Localize script
		wp_localize_script(
			'webhook-router-admin',
			'webhookRouterAdmin',
			array(
				'nonce'   => wp_create_nonce( 'webhook-router-admin' ),
				'listUrl' => admin_url( 'admin.php?page=webhook-router' ),
				'logsUrl' => admin_url( 'admin.php?page=webhook-router-logs' ),
				'strings' => array(
					'confirmDelete' => __( 'Are you sure you want to delete this webhook?', 'webhook-router' ),
					'copySuccess'   => __( 'Copied to clipboard!', 'webhook-router' ),
					'copyError'     => __( 'Failed to copy', 'webhook-router' ),
				),
			)
		);

		// Load React-based editor on add/edit pages
		$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';

		if ( in_array( $page, array( 'webhook-router-add', 'webhook-router-edit' ), true ) ) {
			$this->enqueue_react_editor_assets();
		}
	}

	/**
	 * Enqueue React-based editor assets
	 */
	private function enqueue_react_editor_assets() {
		$dist_path = WEBHOOK_ROUTER_PATH . 'assets/dist/';
		$dist_url  = WEBHOOK_ROUTER_URL . 'assets/dist/';

		// Check if built assets exist
		if ( ! file_exists( $dist_path . 'admin.js' ) ) {
			return; // Assets not built yet
		}

		// Enqueue React and ReactDOM from WordPress
		wp_enqueue_script( 'react' );
		wp_enqueue_script( 'react-dom' );

		// Enqueue Monaco Editor CSS
		wp_enqueue_style(
			'webhook-router-monaco',
			$dist_url . 'admin.css',
			array(),
			WEBHOOK_ROUTER_VERSION
		);

		// Enqueue vendor chunks if they exist
		if ( file_exists( $dist_path . 'vendors.js' ) ) {
			wp_enqueue_script(
				'webhook-router-vendors',
				$dist_url . 'vendors.js',
				array( 'react', 'react-dom' ),
				WEBHOOK_ROUTER_VERSION,
				true
			);
		}

		// Enqueue Monaco Editor chunk if it exists
		if ( file_exists( $dist_path . 'monaco-editor.js' ) ) {
			wp_enqueue_script(
				'webhook-router-monaco',
				$dist_url . 'monaco-editor.js',
				array( 'webhook-router-vendors' ),
				WEBHOOK_ROUTER_VERSION,
				true
			);
		}

		// Enqueue main admin bundle
		wp_enqueue_script(
			'webhook-router-react-admin',
			$dist_url . 'admin.js',
			array( 'react', 'react-dom', 'wp-api-fetch' ),
			WEBHOOK_ROUTER_VERSION,
			true
		);

		// Get webhook ID and mode
		$webhook_id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		$page       = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';
		$mode       = ( $page === 'webhook-router-add' || $webhook_id === 0 ) ? 'add' : 'edit';

		// Localize script with data for React app
		wp_localize_script(
			'webhook-router-react-admin',
			'webhookRouterData',
			array(
				'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
				'restUrl'   => rest_url( 'webhook-router/v1' ),
				'nonce'     => wp_create_nonce( 'wp_rest' ),
				'webhookId' => $webhook_id,
				'mode'      => $mode,
				'examples'  => array(),
				'strings'   => array(
					'save'           => __( 'Save', 'webhook-router' ),
					'saving'         => __( 'Saving...', 'webhook-router' ),
					'saved'          => __( 'Saved!', 'webhook-router' ),
					'error'          => __( 'Error', 'webhook-router' ),
					'confirmDelete'  => __( 'Are you sure you want to delete this webhook?', 'webhook-router' ),
					'insertVariable' => __( 'Insert Variable', 'webhook-router' ),
				),
			)
		);
	}

	/**
	 * Register WP-CLI commands
	 */
	private function register_cli_commands() {
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'webhook-router', WebhookCommand::class );
		}
	}

	/**
	 * Plugin activation
	 */
	public static function activate() {
		// Create database tables
		Schema::create_tables();

		// Create default options
		self::create_default_options();

		// Flush rewrite rules
		flush_rewrite_rules();

		// Schedule cron jobs
		self::schedule_events();
	}

	/**
	 * Plugin deactivation
	 */
	public static function deactivate() {
		// Flush rewrite rules
		flush_rewrite_rules();

		// Clear scheduled events
		self::clear_scheduled_events();
	}

	/**
	 * Create default options
	 */
	private static function create_default_options() {
		$defaults = array(
			'webhook_router_enable_rate_limiting'      => true,
			'webhook_router_rate_limit_requests'       => 100,
			'webhook_router_default_retry_attempts'    => 3,
			'webhook_router_log_retention_days'        => 30,
			'webhook_router_enable_debug'              => false,
			'webhook_router_admin_email_notifications' => false,
			'webhook_router_require_signature'         => true,
			'webhook_router_cache_enabled'             => true,
			'webhook_router_cache_ttl'                 => 3600,
			'webhook_router_queue_batch_size'          => 20,
			'webhook_router_enable_forwarding'         => true,
			'webhook_router_enable_cors_proxy'         => false,
		);

		foreach ( $defaults as $option => $value ) {
			if ( get_option( $option ) === false ) {
				add_option( $option, $value );
			}
		}
	}

	/**
	 * Schedule events
	 */
	private static function schedule_events() {
		// Daily cleanup of old logs
		if ( ! wp_next_scheduled( 'webhook_router_cleanup_logs' ) ) {
			wp_schedule_event( time(), 'daily', 'webhook_router_cleanup_logs' );
		}

		// Daily cleanup of expired transients
		if ( ! wp_next_scheduled( 'webhook_router_cleanup_transients' ) ) {
			wp_schedule_event( time(), 'daily', 'webhook_router_cleanup_transients' );
		}
	}

	/**
	 * Clear scheduled events
	 */
	private static function clear_scheduled_events() {
		wp_clear_scheduled_hook( 'webhook_router_cleanup_logs' );
		wp_clear_scheduled_hook( 'webhook_router_cleanup_transients' );
	}
}
