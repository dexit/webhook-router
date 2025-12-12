<?php
/**
 * Database Schema
 *
 * @package WebhookRouter
 */

namespace WebhookRouter\Database;

/**
 * Database Schema Class
 */
class Schema {

	/**
	 * Database version
	 */
	const VERSION = '1.0.0';

	/**
	 * Create plugin database tables
	 */
	public static function create_tables() {
		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();
		$current_version = get_option( 'webhook_router_db_version', '0.0.0' );

		// Skip if already at current version
		if ( version_compare( $current_version, self::VERSION, '>=' ) ) {
			return;
		}

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		// Table 1: Webhooks Configuration
		$table_webhooks = $wpdb->prefix . 'webhook_router_webhooks';
		$sql_webhooks   = "CREATE TABLE {$table_webhooks} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            name varchar(255) NOT NULL,
            description text,
            endpoint varchar(255) NOT NULL,
            secret varchar(255) NOT NULL,
            signature_method varchar(50) NOT NULL DEFAULT 'auto',
            status varchar(20) NOT NULL DEFAULT 'active',
            event_types longtext NOT NULL,
            headers longtext,
            payload_mapping longtext,
            custom_script longtext,
            retry_attempts int(11) NOT NULL DEFAULT 3,
            timeout int(11) NOT NULL DEFAULT 30,
            forward_to_url varchar(500),
            enable_cors_proxy tinyint(1) NOT NULL DEFAULT 0,
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY (id),
            KEY status (status),
            KEY endpoint (endpoint),
            KEY created_at (created_at)
        ) {$charset_collate};";

		// Table 2: Webhook Logs
		$table_logs = $wpdb->prefix . 'webhook_router_logs';
		$sql_logs   = "CREATE TABLE {$table_logs} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            webhook_id bigint(20) unsigned DEFAULT NULL,
            event_type varchar(100) NOT NULL,
            webhook_data longtext NOT NULL,
            request_headers longtext,
            response_data longtext,
            forwarded_to varchar(500),
            forwarding_status varchar(20),
            forwarding_response longtext,
            status varchar(20) NOT NULL,
            error longtext,
            ip_address varchar(45),
            user_agent varchar(255),
            signature_valid tinyint(1) NOT NULL DEFAULT 0,
            processing_time float,
            forwarding_time float,
            retry_count int(11) NOT NULL DEFAULT 0,
            processed_at datetime NOT NULL,
            PRIMARY KEY (id),
            KEY webhook_id (webhook_id),
            KEY status (status),
            KEY event_type (event_type),
            KEY processed_at (processed_at),
            KEY status_event (status, event_type),
            KEY forwarding_status (forwarding_status)
        ) {$charset_collate};";

		// Table 3: Webhook Queue (optional, if not using Action Scheduler exclusively)
		$table_queue = $wpdb->prefix . 'webhook_router_queue';
		$sql_queue   = "CREATE TABLE {$table_queue} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            webhook_id bigint(20) unsigned NOT NULL,
            webhook_data longtext NOT NULL,
            status varchar(20) NOT NULL DEFAULT 'pending',
            priority int(11) NOT NULL DEFAULT 5,
            attempts int(11) NOT NULL DEFAULT 0,
            max_attempts int(11) NOT NULL DEFAULT 3,
            error longtext,
            created_at datetime NOT NULL,
            scheduled_at datetime NOT NULL,
            processed_at datetime,
            next_retry_at datetime,
            PRIMARY KEY (id),
            KEY status (status),
            KEY scheduled_at (scheduled_at),
            KEY status_scheduled (status, scheduled_at),
            KEY priority (priority),
            KEY webhook_id (webhook_id)
        ) {$charset_collate};";

		// Execute table creation
		dbDelta( $sql_webhooks );
		dbDelta( $sql_logs );
		dbDelta( $sql_queue );

		// Update database version
		update_option( 'webhook_router_db_version', self::VERSION );

		// Run any necessary migrations
		self::run_migrations( $current_version );
	}

	/**
	 * Drop plugin database tables
	 */
	public static function drop_tables() {
		global $wpdb;

		$tables = array(
			$wpdb->prefix . 'webhook_router_webhooks',
			$wpdb->prefix . 'webhook_router_logs',
			$wpdb->prefix . 'webhook_router_queue',
		);

		foreach ( $tables as $table ) {
			$wpdb->query( "DROP TABLE IF EXISTS {$table}" );
		}

		delete_option( 'webhook_router_db_version' );
	}

	/**
	 * Run database migrations
	 *
	 * @param string $from_version Version to migrate from
	 */
	private static function run_migrations( $from_version ) {
		// Add future migrations here
		// Example:
		// if (version_compare($from_version, '1.1.0', '<')) {
		// self::migrate_to_1_1_0();
		// }
	}

	/**
	 * Check if tables exist
	 *
	 * @return bool
	 */
	public static function tables_exist() {
		global $wpdb;

		$table = $wpdb->prefix . 'webhook_router_webhooks';
		$query = $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) );

		return $wpdb->get_var( $query ) === $table;
	}
}
