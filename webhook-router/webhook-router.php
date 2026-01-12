<?php
/**
 * Plugin Name: Webhook Router
 * Plugin URI: https://github.com/webhook-router/webhook-router
 * Description: Advanced Webhook Router with JsonPath templates, Monaco code editor with PHP/WP autocomplete, data selection, and comprehensive logging.
 * Version: 2.0.0
 * Author: Webhook Router Team
 * Author URI: https://github.com/webhook-router
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: webhook-router
 * Domain Path: /languages
 * Requires at least: 6.7
 * Tested up to: 6.9
 * Requires PHP: 8.2
 * Requires Plugins:
 *
 * @package WebhookRouter
 */

declare( strict_types=1 );

namespace WebhookRouter;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Define plugin constants.
define( 'WEBHOOK_ROUTER_VERSION', '2.0.0' );
define( 'WEBHOOK_ROUTER_FILE', __FILE__ );
define( 'WEBHOOK_ROUTER_PATH', plugin_dir_path( __FILE__ ) );
define( 'WEBHOOK_ROUTER_URL', plugin_dir_url( __FILE__ ) );
define( 'WEBHOOK_ROUTER_BASENAME', plugin_basename( __FILE__ ) );

// Load Composer autoloader.
if ( file_exists( WEBHOOK_ROUTER_PATH . 'vendor/autoload.php' ) ) {
	require_once WEBHOOK_ROUTER_PATH . 'vendor/autoload.php';
}

/**
 * Initialize plugin.
 *
 * @since 1.0.0
 * @return void
 */
function init_plugin(): void {
	// Load text domain.
	load_plugin_textdomain( 'webhook-router', false, dirname( WEBHOOK_ROUTER_BASENAME ) . '/languages' );

	// Initialize plugin.
	$plugin = Plugin::get_instance();
	$plugin->init();
}
add_action( 'plugins_loaded', __NAMESPACE__ . '\\init_plugin' );

/**
 * Plugin activation callback.
 *
 * @since 1.0.0
 * @return void
 */
function activate_plugin(): void {
	Plugin::activate();
}
register_activation_hook( __FILE__, __NAMESPACE__ . '\\activate_plugin' );

/**
 * Plugin deactivation callback.
 *
 * @since 1.0.0
 * @return void
 */
function deactivate_plugin(): void {
	Plugin::deactivate();
}
register_deactivation_hook( __FILE__, __NAMESPACE__ . '\\deactivate_plugin' );
