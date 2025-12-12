<?php
/**
 * Uninstall Script
 *
 * @package WebhookRouter
 */

// Exit if accessed directly or not uninstalling
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Load Composer autoloader
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
}

// Delete all plugin options
$options = [
    'webhook_router_db_version',
    'webhook_router_enable_rate_limiting',
    'webhook_router_rate_limit_requests',
    'webhook_router_default_retry_attempts',
    'webhook_router_log_retention_days',
    'webhook_router_enable_debug',
    'webhook_router_admin_email_notifications',
    'webhook_router_require_signature',
    'webhook_router_allowed_ips',
    'webhook_router_block_ips',
    'webhook_router_cache_enabled',
    'webhook_router_cache_ttl',
    'webhook_router_queue_batch_size',
    'webhook_router_enable_forwarding',
    'webhook_router_enable_cors_proxy',
    'webhook_router_cors_proxy_url',
];

foreach ($options as $option) {
    delete_option($option);
}

// Drop database tables
global $wpdb;

$tables = [
    $wpdb->prefix . 'webhook_router_webhooks',
    $wpdb->prefix . 'webhook_router_logs',
    $wpdb->prefix . 'webhook_router_queue',
];

foreach ($tables as $table) {
    $wpdb->query("DROP TABLE IF EXISTS {$table}");
}

// Clear transients
$wpdb->query(
    "DELETE FROM {$wpdb->options}
    WHERE option_name LIKE '_transient_webhook_router_%'
    OR option_name LIKE '_transient_timeout_webhook_router_%'"
);

// Clear scheduled events
wp_clear_scheduled_hook('webhook_router_cleanup_logs');
wp_clear_scheduled_hook('webhook_router_cleanup_transients');

// Clear Action Scheduler actions
if (class_exists('ActionScheduler_DBStore')) {
    $store = \ActionScheduler_DBStore::instance();
    $store->cancel_actions_by_group('webhook-router');
}
