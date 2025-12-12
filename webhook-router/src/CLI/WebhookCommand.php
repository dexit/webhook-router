<?php
/**
 * WP-CLI Commands for Webhook Router
 *
 * @package WebhookRouter
 */

namespace WebhookRouter\CLI;

use WebhookRouter\Database\WebhookRepository;
use WebhookRouter\Database\LogRepository;
use WebhookRouter\Queue\WebhookProcessor;
use WP_CLI;

/**
 * Manage webhooks via WP-CLI
 */
class WebhookCommand {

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
	 * Constructor
	 */
	public function __construct() {
		$this->webhook_repo = new WebhookRepository();
		$this->log_repo     = new LogRepository();
	}

	/**
	 * List all webhooks
	 *
	 * ## OPTIONS
	 *
	 * [--status=<status>]
	 * : Filter by status (active, inactive)
	 *
	 * [--format=<format>]
	 * : Output format (table, json, csv, yaml)
	 * ---
	 * default: table
	 * options:
	 *   - table
	 *   - json
	 *   - csv
	 *   - yaml
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     wp webhook-router list
	 *     wp webhook-router list --status=active
	 *     wp webhook-router list --format=json
	 *
	 * @param array $args       Positional arguments
	 * @param array $assoc_args Associative arguments
	 */
	public function list( $args, $assoc_args ) {
		$status = $assoc_args['status'] ?? '';
		$format = $assoc_args['format'] ?? 'table';

		$result = $this->webhook_repo->get_all(
			array(
				'status'   => $status,
				'per_page' => 999,
			)
		);

		if ( empty( $result['webhooks'] ) ) {
			WP_CLI::warning( 'No webhooks found.' );
			return;
		}

		$webhooks = array_map(
			function ( $webhook ) {
				return array(
					'ID'       => $webhook['id'],
					'Name'     => $webhook['name'],
					'Endpoint' => $webhook['endpoint'],
					'Status'   => $webhook['status'],
					'Events'   => is_array( $webhook['event_types'] ) ? implode( ', ', $webhook['event_types'] ) : '',
					'Created'  => $webhook['created_at'],
				);
			},
			$result['webhooks']
		);

		WP_CLI\Utils\format_items( $format, $webhooks, array( 'ID', 'Name', 'Endpoint', 'Status', 'Events', 'Created' ) );
	}

	/**
	 * Get webhook details
	 *
	 * ## OPTIONS
	 *
	 * <id>
	 * : Webhook ID
	 *
	 * [--format=<format>]
	 * : Output format (table, json, yaml)
	 * ---
	 * default: table
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     wp webhook-router get 1
	 *     wp webhook-router get 1 --format=json
	 *
	 * @param array $args       Positional arguments
	 * @param array $assoc_args Associative arguments
	 */
	public function get( $args, $assoc_args ) {
		$webhook_id = absint( $args[0] );
		$format     = $assoc_args['format'] ?? 'table';

		$webhook = $this->webhook_repo->get( $webhook_id );

		if ( ! $webhook ) {
			WP_CLI::error( 'Webhook not found.' );
		}

		// Format for display
		$display = array(
			'ID'                => $webhook['id'],
			'Name'              => $webhook['name'],
			'Description'       => $webhook['description'],
			'Endpoint'          => $webhook['endpoint'],
			'Status'            => $webhook['status'],
			'Event Types'       => is_array( $webhook['event_types'] ) ? implode( ', ', $webhook['event_types'] ) : '',
			'Retry Attempts'    => $webhook['retry_attempts'],
			'Timeout'           => $webhook['timeout'] . 's',
			'Forward To'        => $webhook['forward_to_url'] ?? 'N/A',
			'CORS Proxy'        => $webhook['enable_cors_proxy'] ? 'Yes' : 'No',
			'Signature Method'  => $webhook['signature_method'] ?? 'auto',
			'Created'           => $webhook['created_at'],
			'Updated'           => $webhook['updated_at'],
		);

		if ( $format === 'table' ) {
			foreach ( $display as $key => $value ) {
				WP_CLI::line( sprintf( '%s: %s', WP_CLI::colorize( "%B{$key}%n" ), $value ) );
			}
		} else {
			WP_CLI\Utils\format_items( $format, array( $display ), array_keys( $display ) );
		}

		// Show URL
		WP_CLI::line( '' );
		WP_CLI::success( sprintf( 'Webhook URL: %s', rest_url( 'webhook-router/v1/receive/' . $webhook['endpoint'] ) ) );
	}

	/**
	 * Create a new webhook
	 *
	 * ## OPTIONS
	 *
	 * <name>
	 * : Webhook name
	 *
	 * <endpoint>
	 * : Endpoint slug (URL-safe)
	 *
	 * [--description=<description>]
	 * : Webhook description
	 *
	 * [--secret=<secret>]
	 * : Secret key for signature verification
	 *
	 * [--status=<status>]
	 * : Status (active, inactive)
	 * ---
	 * default: active
	 * ---
	 *
	 * [--forward-to=<url>]
	 * : Forward webhooks to this URL
	 *
	 * ## EXAMPLES
	 *
	 *     wp webhook-router create "GitHub Webhook" github-events --secret=mysecret123
	 *     wp webhook-router create "Stripe Webhook" stripe --forward-to=https://example.com/stripe
	 *
	 * @param array $args       Positional arguments
	 * @param array $assoc_args Associative arguments
	 */
	public function create( $args, $assoc_args ) {
		$name     = $args[0];
		$endpoint = sanitize_title( $args[1] );

		// Validate endpoint
		if ( ! preg_match( '/^[a-z0-9-]+$/', $endpoint ) ) {
			WP_CLI::error( 'Endpoint must contain only lowercase letters, numbers, and hyphens.' );
		}

		// Check if endpoint already exists
		$existing = $this->webhook_repo->get_by_endpoint( $endpoint );
		if ( $existing ) {
			WP_CLI::error( 'Endpoint already exists.' );
		}

		// Generate secret if not provided
		$secret = $assoc_args['secret'] ?? wp_generate_password( 32, false );

		$data = array(
			'name'           => $name,
			'endpoint'       => $endpoint,
			'description'    => $assoc_args['description'] ?? '',
			'secret'         => $secret,
			'status'         => $assoc_args['status'] ?? 'active',
			'retry_attempts' => 3,
			'timeout'        => 30,
			'forward_to_url' => $assoc_args['forward-to'] ?? '',
		);

		$id = $this->webhook_repo->create( $data );

		if ( ! $id ) {
			WP_CLI::error( 'Failed to create webhook.' );
		}

		WP_CLI::success( sprintf( 'Webhook created with ID: %d', $id ) );
		WP_CLI::line( sprintf( 'Webhook URL: %s', rest_url( 'webhook-router/v1/receive/' . $endpoint ) ) );
		WP_CLI::line( sprintf( 'Secret: %s', $secret ) );
	}

	/**
	 * Update a webhook
	 *
	 * ## OPTIONS
	 *
	 * <id>
	 * : Webhook ID
	 *
	 * [--name=<name>]
	 * : Webhook name
	 *
	 * [--status=<status>]
	 * : Status (active, inactive)
	 *
	 * [--forward-to=<url>]
	 * : Forward webhooks to this URL
	 *
	 * ## EXAMPLES
	 *
	 *     wp webhook-router update 1 --status=inactive
	 *     wp webhook-router update 1 --name="Updated Name" --forward-to=https://new-url.com
	 *
	 * @param array $args       Positional arguments
	 * @param array $assoc_args Associative arguments
	 */
	public function update( $args, $assoc_args ) {
		$webhook_id = absint( $args[0] );

		$webhook = $this->webhook_repo->get( $webhook_id );
		if ( ! $webhook ) {
			WP_CLI::error( 'Webhook not found.' );
		}

		$data = array();

		if ( isset( $assoc_args['name'] ) ) {
			$data['name'] = $assoc_args['name'];
		}

		if ( isset( $assoc_args['status'] ) ) {
			$data['status'] = $assoc_args['status'];
		}

		if ( isset( $assoc_args['forward-to'] ) ) {
			$data['forward_to_url'] = $assoc_args['forward-to'];
		}

		if ( empty( $data ) ) {
			WP_CLI::warning( 'No fields to update.' );
			return;
		}

		$success = $this->webhook_repo->update( $webhook_id, $data );

		if ( ! $success ) {
			WP_CLI::error( 'Failed to update webhook.' );
		}

		WP_CLI::success( 'Webhook updated successfully.' );
	}

	/**
	 * Delete a webhook
	 *
	 * ## OPTIONS
	 *
	 * <id>...
	 * : One or more webhook IDs to delete
	 *
	 * [--yes]
	 * : Skip confirmation
	 *
	 * ## EXAMPLES
	 *
	 *     wp webhook-router delete 1
	 *     wp webhook-router delete 1 2 3 --yes
	 *
	 * @param array $args       Positional arguments
	 * @param array $assoc_args Associative arguments
	 */
	public function delete( $args, $assoc_args ) {
		$webhook_ids = array_map( 'absint', $args );

		// Confirm deletion
		if ( ! isset( $assoc_args['yes'] ) ) {
			WP_CLI::confirm( sprintf( 'Are you sure you want to delete %d webhook(s)?', count( $webhook_ids ) ) );
		}

		$deleted = $this->webhook_repo->bulk_delete( $webhook_ids );

		WP_CLI::success( sprintf( 'Deleted %d webhook(s).', $deleted ) );
	}

	/**
	 * Test a webhook by sending a test payload
	 *
	 * ## OPTIONS
	 *
	 * <id>
	 * : Webhook ID
	 *
	 * ## EXAMPLES
	 *
	 *     wp webhook-router test 1
	 *
	 * @param array $args       Positional arguments
	 * @param array $assoc_args Associative arguments
	 */
	public function test( $args, $assoc_args ) {
		$webhook_id = absint( $args[0] );

		$webhook = $this->webhook_repo->get( $webhook_id );
		if ( ! $webhook ) {
			WP_CLI::error( 'Webhook not found.' );
		}

		if ( $webhook['status'] !== 'active' ) {
			WP_CLI::warning( 'Webhook is not active.' );
		}

		// Send test webhook
		$test_data = array(
			'event'      => 'test',
			'message'    => 'Test webhook from WP-CLI',
			'timestamp'  => current_time( 'mysql' ),
			'webhook_id' => $webhook_id,
		);

		if ( ! empty( $webhook['forward_to_url'] ) ) {
			$forwarder = new \WebhookRouter\API\WebhookForwarder();
			$result    = $forwarder->test_forward(
				$webhook['forward_to_url'],
				$webhook['headers'] ?? array(),
				(bool) $webhook['enable_cors_proxy']
			);

			if ( $result['success'] ) {
				WP_CLI::success( 'Test webhook forwarded successfully.' );
				WP_CLI::line( sprintf( 'Response: %s', wp_json_encode( $result['response'] ) ) );
			} else {
				WP_CLI::error( sprintf( 'Test failed: %s', $result['error'] ?? 'Unknown error' ) );
			}
		} else {
			WP_CLI::warning( 'No forwarding URL configured. Test data:' );
			WP_CLI::line( wp_json_encode( $test_data, JSON_PRETTY_PRINT ) );
		}
	}

	/**
	 * View webhook logs
	 *
	 * ## OPTIONS
	 *
	 * [<webhook-id>]
	 * : Filter by webhook ID
	 *
	 * [--status=<status>]
	 * : Filter by status (success, failed, processing)
	 *
	 * [--limit=<limit>]
	 * : Number of logs to show
	 * ---
	 * default: 20
	 * ---
	 *
	 * [--format=<format>]
	 * : Output format
	 * ---
	 * default: table
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     wp webhook-router logs
	 *     wp webhook-router logs 1
	 *     wp webhook-router logs --status=failed --limit=50
	 *
	 * @param array $args       Positional arguments
	 * @param array $assoc_args Associative arguments
	 */
	public function logs( $args, $assoc_args ) {
		$webhook_id = isset( $args[0] ) ? absint( $args[0] ) : null;
		$status     = $assoc_args['status'] ?? '';
		$limit      = absint( $assoc_args['limit'] ?? 20 );
		$format     = $assoc_args['format'] ?? 'table';

		$result = $this->log_repo->get_all(
			array(
				'webhook_id' => $webhook_id,
				'status'     => $status,
				'per_page'   => $limit,
			)
		);

		if ( empty( $result['logs'] ) ) {
			WP_CLI::warning( 'No logs found.' );
			return;
		}

		$logs = array_map(
			function ( $log ) {
				return array(
					'ID'         => $log['id'],
					'Webhook'    => $log['webhook_id'],
					'Event'      => $log['event_type'] ?? 'N/A',
					'Status'     => $log['status'],
					'Duration'   => sprintf( '%.3fs', $log['processing_time'] ),
					'Created'    => $log['created_at'],
				);
			},
			$result['logs']
		);

		WP_CLI\Utils\format_items( $format, $logs, array( 'ID', 'Webhook', 'Event', 'Status', 'Duration', 'Created' ) );

		WP_CLI::line( sprintf( 'Showing %d of %d logs', count( $logs ), $result['total'] ) );
	}

	/**
	 * Process the webhook queue
	 *
	 * ## OPTIONS
	 *
	 * [--limit=<limit>]
	 * : Number of webhooks to process
	 * ---
	 * default: 20
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     wp webhook-router process-queue
	 *     wp webhook-router process-queue --limit=50
	 *
	 * @param array $args       Positional arguments
	 * @param array $assoc_args Associative arguments
	 */
	public function process_queue( $args, $assoc_args ) {
		$limit = absint( $assoc_args['limit'] ?? 20 );

		WP_CLI::line( 'Processing failed webhook queue...' );

		WebhookProcessor::process_failed_queue( $limit );

		WP_CLI::success( 'Queue processed.' );
	}

	/**
	 * Clean up old logs
	 *
	 * ## OPTIONS
	 *
	 * [--days=<days>]
	 * : Delete logs older than this many days
	 * ---
	 * default: 30
	 * ---
	 *
	 * [--yes]
	 * : Skip confirmation
	 *
	 * ## EXAMPLES
	 *
	 *     wp webhook-router cleanup-logs
	 *     wp webhook-router cleanup-logs --days=7 --yes
	 *
	 * @param array $args       Positional arguments
	 * @param array $assoc_args Associative arguments
	 */
	public function cleanup_logs( $args, $assoc_args ) {
		$days = absint( $assoc_args['days'] ?? 30 );

		if ( ! isset( $assoc_args['yes'] ) ) {
			WP_CLI::confirm( sprintf( 'Delete logs older than %d days?', $days ) );
		}

		$deleted = $this->log_repo->delete_old_logs( $days );

		WP_CLI::success( sprintf( 'Deleted %d old log(s).', $deleted ) );
	}

	/**
	 * Get webhook statistics
	 *
	 * ## OPTIONS
	 *
	 * [<webhook-id>]
	 * : Get statistics for specific webhook
	 *
	 * [--format=<format>]
	 * : Output format
	 * ---
	 * default: table
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     wp webhook-router stats
	 *     wp webhook-router stats 1
	 *
	 * @param array $args       Positional arguments
	 * @param array $assoc_args Associative arguments
	 */
	public function stats( $args, $assoc_args ) {
		$webhook_id = isset( $args[0] ) ? absint( $args[0] ) : null;
		$format     = $assoc_args['format'] ?? 'table';

		$args_array = $webhook_id ? array( 'webhook_id' => $webhook_id ) : array();
		$stats      = $this->log_repo->get_statistics( $args_array );

		$display = array(
			array(
				'Metric' => 'Total Logs',
				'Value'  => number_format_i18n( $stats['total'] ),
			),
			array(
				'Metric' => 'Successful',
				'Value'  => number_format_i18n( $stats['by_status']['success'] ?? 0 ),
			),
			array(
				'Metric' => 'Failed',
				'Value'  => number_format_i18n( $stats['by_status']['failed'] ?? 0 ),
			),
			array(
				'Metric' => 'Processing',
				'Value'  => number_format_i18n( $stats['by_status']['processing'] ?? 0 ),
			),
			array(
				'Metric' => 'Avg Processing Time',
				'Value'  => $stats['avg_processing_time'] . 's',
			),
		);

		WP_CLI\Utils\format_items( $format, $display, array( 'Metric', 'Value' ) );
	}
}
