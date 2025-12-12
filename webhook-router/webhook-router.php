<?php
/**
 * Plugin Name: Webhook Router
 * Plugin URI: https://github.com/webhook-router/webhook-router
 * Description: Receive webhooks, route to WordPress REST API hooks/actions, forward to external URLs with CORS proxy support and comprehensive logging
 * Version: 1.0.0
 * Author: Webhook Router Team
 * Author URI: https://github.com/webhook-router
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: webhook-router
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 7.4
 *
 * @package WebhookRouter
 */

namespace WebhookRouter;

// Exit if accessed directly
defined('ABSPATH') || exit;

// Define plugin constants
define('WEBHOOK_ROUTER_VERSION', '1.0.0');
define('WEBHOOK_ROUTER_FILE', __FILE__);
define('WEBHOOK_ROUTER_PATH', plugin_dir_path(__FILE__));
define('WEBHOOK_ROUTER_URL', plugin_dir_url(__FILE__));
define('WEBHOOK_ROUTER_BASENAME', plugin_basename(__FILE__));

// Load Composer autoloader
if (file_exists(WEBHOOK_ROUTER_PATH . 'vendor/autoload.php')) {
    require_once WEBHOOK_ROUTER_PATH . 'vendor/autoload.php';
}

/**
 * Initialize plugin
 */
function init_plugin() {
    // Load text domain
    load_plugin_textdomain('webhook-router', false, dirname(WEBHOOK_ROUTER_BASENAME) . '/languages');

    // Initialize plugin
    $plugin = Plugin::get_instance();
    $plugin->init();
}
add_action('plugins_loaded', __NAMESPACE__ . '\\init_plugin');

/**
 * Activation hook
 */
register_activation_hook(__FILE__, function() {
    Plugin::activate();
});

/**
 * Deactivation hook
 */
register_deactivation_hook(__FILE__, function() {
    Plugin::deactivate();
});
