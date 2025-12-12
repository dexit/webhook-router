<?php
/**
 * Log List Table
 *
 * @package WebhookRouter
 */

namespace WebhookRouter\Admin;

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Log List Table Class
 */
class LogListTable extends \WP_List_Table {

	/**
	 * Repository
	 *
	 * @var \WebhookRouter\Database\LogRepository
	 */
	private $repository;

	/**
	 * Webhook Repository
	 *
	 * @var \WebhookRouter\Database\WebhookRepository
	 */
	private $webhook_repository;

	/**
	 * Constructor
	 */
	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'log',
				'plural'   => 'logs',
				'ajax'     => false,
			)
		);

		$this->repository         = new \WebhookRouter\Database\LogRepository();
		$this->webhook_repository = new \WebhookRouter\Database\WebhookRepository();
	}

	/**
	 * Get columns
	 *
	 * @return array
	 */
	public function get_columns() {
		return array(
			'cb'              => '<input type="checkbox" />',
			'id'              => __( 'ID', 'webhook-router' ),
			'webhook'         => __( 'Webhook', 'webhook-router' ),
			'event_type'      => __( 'Event Type', 'webhook-router' ),
			'status'          => __( 'Status', 'webhook-router' ),
			'forwarding'      => __( 'Forwarding', 'webhook-router' ),
			'ip_address'      => __( 'IP Address', 'webhook-router' ),
			'processing_time' => __( 'Time', 'webhook-router' ),
			'processed_at'    => __( 'Date', 'webhook-router' ),
		);
	}

	/**
	 * Get sortable columns
	 *
	 * @return array
	 */
	protected function get_sortable_columns() {
		return array(
			'id'              => array( 'id', true ),
			'event_type'      => array( 'event_type', false ),
			'status'          => array( 'status', false ),
			'processing_time' => array( 'processing_time', false ),
			'processed_at'    => array( 'processed_at', false ),
		);
	}

	/**
	 * Get bulk actions
	 *
	 * @return array
	 */
	protected function get_bulk_actions() {
		return array(
			'delete' => __( 'Delete', 'webhook-router' ),
			'retry'  => __( 'Retry Failed', 'webhook-router' ),
		);
	}

	/**
	 * Get views (status filters)
	 *
	 * @return array
	 */
	protected function get_views() {
		$current_status = isset( $_GET['log_status'] ) ? sanitize_text_field( $_GET['log_status'] ) : 'all';
		$webhook_id     = isset( $_GET['webhook'] ) ? absint( $_GET['webhook'] ) : 0;

		$base_url = admin_url( 'admin.php?page=' . Settings::MENU_SLUG . '-logs' );
		if ( $webhook_id ) {
			$base_url .= '&webhook=' . $webhook_id;
		}

		// Get counts
		$args              = $webhook_id ? array( 'webhook_id' => $webhook_id ) : array();
		$result_all        = $this->repository->get_all( array_merge( $args, array( 'per_page' => 0 ) ) );
		$result_success    = $this->repository->get_all(
			array_merge(
				$args,
				array(
					'status'   => 'success',
					'per_page' => 0,
				)
			)
		);
		$result_failed     = $this->repository->get_all(
			array_merge(
				$args,
				array(
					'status'   => 'failed',
					'per_page' => 0,
				)
			)
		);
		$result_processing = $this->repository->get_all(
			array_merge(
				$args,
				array(
					'status'   => 'processing',
					'per_page' => 0,
				)
			)
		);

		$status_links = array(
			'all'        => sprintf(
				'<a href="%s" class="%s">%s <span class="count">(%d)</span></a>',
				$base_url,
				$current_status === 'all' ? 'current' : '',
				__( 'All', 'webhook-router' ),
				$result_all['total']
			),
			'success'    => sprintf(
				'<a href="%s" class="%s"><span style="color:#46b450;">●</span> %s <span class="count">(%d)</span></a>',
				$base_url . '&log_status=success',
				$current_status === 'success' ? 'current' : '',
				__( 'Success', 'webhook-router' ),
				$result_success['total']
			),
			'failed'     => sprintf(
				'<a href="%s" class="%s"><span style="color:#dc3232;">●</span> %s <span class="count">(%d)</span></a>',
				$base_url . '&log_status=failed',
				$current_status === 'failed' ? 'current' : '',
				__( 'Failed', 'webhook-router' ),
				$result_failed['total']
			),
			'processing' => sprintf(
				'<a href="%s" class="%s"><span style="color:#ffb900;">●</span> %s <span class="count">(%d)</span></a>',
				$base_url . '&log_status=processing',
				$current_status === 'processing' ? 'current' : '',
				__( 'Processing', 'webhook-router' ),
				$result_processing['total']
			),
		);

		return $status_links;
	}

	/**
	 * Extra table navigation
	 *
	 * @param string $which Top or bottom
	 */
	protected function extra_tablenav( $which ) {
		if ( $which !== 'top' ) {
			return;
		}

		$webhook_id = isset( $_GET['webhook'] ) ? absint( $_GET['webhook'] ) : 0;
		$event_type = isset( $_GET['event_type'] ) ? sanitize_text_field( $_GET['event_type'] ) : '';

		?>
		<div class="alignleft actions">
			<?php if ( ! $webhook_id ) : ?>
			<select name="webhook" id="filter-by-webhook">
				<option value=""><?php _e( 'All Webhooks', 'webhook-router' ); ?></option>
				<?php
				$webhooks = $this->webhook_repository->get_all( array( 'per_page' => 9999 ) );
				foreach ( $webhooks['webhooks'] as $webhook ) {
					printf(
						'<option value="%d" %s>%s</option>',
						$webhook['id'],
						selected( $webhook_id, $webhook['id'], false ),
						esc_html( $webhook['name'] )
					);
				}
				?>
			</select>
			<?php endif; ?>

			<select name="event_type" id="filter-by-event-type">
				<option value=""><?php _e( 'All Event Types', 'webhook-router' ); ?></option>
				<?php
				// Get unique event types from logs
				global $wpdb;
				$table       = $wpdb->prefix . 'webhook_router_logs';
				$event_types = $wpdb->get_col( "SELECT DISTINCT event_type FROM {$table} ORDER BY event_type" );
				foreach ( $event_types as $et ) {
					printf(
						'<option value="%s" %s>%s</option>',
						esc_attr( $et ),
						selected( $event_type, $et, false ),
						esc_html( $et )
					);
				}
				?>
			</select>

			<?php submit_button( __( 'Filter', 'webhook-router' ), '', 'filter_action', false ); ?>
		</div>
		<?php
	}

	/**
	 * Checkbox column
	 *
	 * @param array $item Item data
	 * @return string
	 */
	protected function column_cb( $item ) {
		return sprintf(
			'<input type="checkbox" name="log[]" value="%s" />',
			esc_attr( $item['id'] )
		);
	}

	/**
	 * ID column
	 *
	 * @param array $item Item data
	 * @return string
	 */
	protected function column_id( $item ) {
		$view_url = add_query_arg(
			array(
				'page' => Settings::MENU_SLUG . '-view-log',
				'log'  => $item['id'],
			),
			admin_url( 'admin.php' )
		);

		$actions = array(
			'view' => sprintf( '<a href="%s">%s</a>', esc_url( $view_url ), __( 'View Details', 'webhook-router' ) ),
		);

		if ( $item['status'] === 'failed' && $item['retry_count'] < 3 ) {
			$actions['retry'] = sprintf(
				'<a href="#" class="webhook-router-retry-log" data-log-id="%d">%s</a>',
				$item['id'],
				__( 'Retry', 'webhook-router' )
			);
		}

		return sprintf(
			'<strong>#%d</strong>%s',
			$item['id'],
			$this->row_actions( $actions )
		);
	}

	/**
	 * Webhook column
	 *
	 * @param array $item Item data
	 * @return string
	 */
	protected function column_webhook( $item ) {
		if ( ! $item['webhook_id'] ) {
			return '<span class="description">' . __( 'N/A', 'webhook-router' ) . '</span>';
		}

		$webhook = $this->webhook_repository->get( $item['webhook_id'] );

		if ( ! $webhook ) {
			return '<span class="description">' . __( 'Deleted', 'webhook-router' ) . '</span>';
		}

		$webhook_url = add_query_arg(
			array(
				'page'    => Settings::MENU_SLUG . '-edit',
				'webhook' => $webhook['id'],
			),
			admin_url( 'admin.php' )
		);

		return sprintf(
			'<a href="%s">%s</a>',
			esc_url( $webhook_url ),
			esc_html( $webhook['name'] )
		);
	}

	/**
	 * Event type column
	 *
	 * @param array $item Item data
	 * @return string
	 */
	protected function column_event_type( $item ) {
		return '<code>' . esc_html( $item['event_type'] ) . '</code>';
	}

	/**
	 * Status column
	 *
	 * @param array $item Item data
	 * @return string
	 */
	protected function column_status( $item ) {
		$badges = array(
			'success'    => '<span class="webhook-router-badge webhook-router-badge-success">' . __( 'Success', 'webhook-router' ) . '</span>',
			'failed'     => '<span class="webhook-router-badge webhook-router-badge-error">' . __( 'Failed', 'webhook-router' ) . '</span>',
			'processing' => '<span class="webhook-router-badge webhook-router-badge-warning">' . __( 'Processing', 'webhook-router' ) . '</span>',
			'pending'    => '<span class="webhook-router-badge webhook-router-badge-info">' . __( 'Pending', 'webhook-router' ) . '</span>',
		);

		$badge = isset( $badges[ $item['status'] ] ) ? $badges[ $item['status'] ] : '<span class="webhook-router-badge">' . esc_html( $item['status'] ) . '</span>';

		if ( ! empty( $item['signature_valid'] ) ) {
			$badge .= ' <span class="dashicons dashicons-shield" title="' . __( 'Signature Verified', 'webhook-router' ) . '" style="color:#46b450;"></span>';
		}

		if ( ! empty( $item['retry_count'] ) ) {
			$badge .= ' <span class="description">(' . sprintf( __( 'Retry %d', 'webhook-router' ), $item['retry_count'] ) . ')</span>';
		}

		return $badge;
	}

	/**
	 * Forwarding column
	 *
	 * @param array $item Item data
	 * @return string
	 */
	protected function column_forwarding( $item ) {
		if ( empty( $item['forwarded_to'] ) ) {
			return '<span class="dashicons dashicons-minus" style="color:#999;"></span>';
		}

		$status_badges = array(
			'success' => '<span class="webhook-router-badge webhook-router-badge-success">✓</span>',
			'failed'  => '<span class="webhook-router-badge webhook-router-badge-error">✗</span>',
		);

		$badge = isset( $status_badges[ $item['forwarding_status'] ] ) ? $status_badges[ $item['forwarding_status'] ] : '';

		$time = ! empty( $item['forwarding_time'] ) ? sprintf( ' <span class="description">%.2fs</span>', $item['forwarding_time'] ) : '';

		return $badge . $time;
	}

	/**
	 * IP address column
	 *
	 * @param array $item Item data
	 * @return string
	 */
	protected function column_ip_address( $item ) {
		if ( empty( $item['ip_address'] ) ) {
			return '<span class="description">' . __( 'N/A', 'webhook-router' ) . '</span>';
		}

		return '<code>' . esc_html( $item['ip_address'] ) . '</code>';
	}

	/**
	 * Processing time column
	 *
	 * @param array $item Item data
	 * @return string
	 */
	protected function column_processing_time( $item ) {
		if ( empty( $item['processing_time'] ) ) {
			return '<span class="description">' . __( 'N/A', 'webhook-router' ) . '</span>';
		}

		$time  = (float) $item['processing_time'];
		$color = $time < 1 ? '#46b450' : ( $time < 3 ? '#ffb900' : '#dc3232' );

		return sprintf(
			'<span style="color:%s;">%.3fs</span>',
			$color,
			$time
		);
	}

	/**
	 * Processed at column
	 *
	 * @param array $item Item data
	 * @return string
	 */
	protected function column_processed_at( $item ) {
		return sprintf(
			'<abbr title="%s">%s</abbr>',
			esc_attr( $item['processed_at'] ),
			esc_html( human_time_diff( strtotime( $item['processed_at'] ), current_time( 'timestamp' ) ) . ' ago' )
		);
	}

	/**
	 * Default column
	 *
	 * @param array  $item        Item data
	 * @param string $column_name Column name
	 * @return string
	 */
	protected function column_default( $item, $column_name ) {
		return isset( $item[ $column_name ] ) ? esc_html( $item[ $column_name ] ) : '';
	}

	/**
	 * Prepare items for display
	 */
	public function prepare_items() {
		// Handle bulk actions
		$this->process_bulk_action();

		// Get current page
		$per_page     = 50;
		$current_page = $this->get_pagenum();

		// Get filters
		$webhook_id = isset( $_GET['webhook'] ) ? absint( $_GET['webhook'] ) : 0;
		$status     = isset( $_GET['log_status'] ) && $_GET['log_status'] !== 'all' ? sanitize_text_field( $_GET['log_status'] ) : '';
		$event_type = isset( $_GET['event_type'] ) ? sanitize_text_field( $_GET['event_type'] ) : '';

		// Get sorting
		$orderby = isset( $_GET['orderby'] ) ? sanitize_text_field( $_GET['orderby'] ) : 'processed_at';
		$order   = isset( $_GET['order'] ) ? sanitize_text_field( $_GET['order'] ) : 'DESC';

		// Get logs
		$args = array(
			'webhook_id' => $webhook_id,
			'status'     => $status,
			'event_type' => $event_type,
			'orderby'    => $orderby,
			'order'      => $order,
			'per_page'   => $per_page,
			'offset'     => ( $current_page - 1 ) * $per_page,
		);

		$result = $this->repository->get_all( $args );

		$this->items = $result['logs'];
		$total_items = $result['total'];

		// Set pagination
		$this->set_pagination_args(
			array(
				'total_items' => $total_items,
				'per_page'    => $per_page,
				'total_pages' => ceil( $total_items / $per_page ),
			)
		);

		// Set column headers
		$this->_column_headers = array(
			$this->get_columns(),
			array(), // Hidden columns
			$this->get_sortable_columns(),
		);
	}

	/**
	 * Process bulk actions
	 */
	public function process_bulk_action() {
		$action = $this->current_action();

		if ( ! $action ) {
			return;
		}

		// Verify nonce
		if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( $_POST['_wpnonce'], 'bulk-' . $this->_args['plural'] ) ) {
			return;
		}

		$log_ids = isset( $_POST['log'] ) ? array_map( 'absint', $_POST['log'] ) : array();

		if ( empty( $log_ids ) ) {
			return;
		}

		switch ( $action ) {
			case 'delete':
				$deleted = $this->repository->bulk_delete( $log_ids );
				$message = sprintf(
					_n( '%d log deleted.', '%d logs deleted.', $deleted, 'webhook-router' ),
					$deleted
				);
				$this->show_admin_notice( $message, 'success' );
				break;

			case 'retry':
				// Queue logs for retry
				foreach ( $log_ids as $log_id ) {
					$log = $this->repository->get( $log_id );
					if ( $log && $log['status'] === 'failed' ) {
						as_enqueue_async_action(
							'webhook_router_process_webhook',
							array( $log['webhook_id'], json_decode( $log['webhook_data'], true ), $log_id ),
							'webhook-router-retry'
						);
					}
				}
				$message = sprintf(
					_n( '%d log queued for retry.', '%d logs queued for retry.', count( $log_ids ), 'webhook-router' ),
					count( $log_ids )
				);
				$this->show_admin_notice( $message, 'success' );
				break;
		}
	}

	/**
	 * Show admin notice
	 *
	 * @param string $message Message text
	 * @param string $type    Notice type (success, error, warning, info)
	 */
	private function show_admin_notice( $message, $type = 'success' ) {
		add_action(
			'admin_notices',
			function () use ( $message, $type ) {
				printf(
					'<div class="notice notice-%s is-dismissible"><p>%s</p></div>',
					esc_attr( $type ),
					esc_html( $message )
				);
			}
		);
	}

	/**
	 * Message when no items found
	 */
	public function no_items() {
		_e( 'No logs found.', 'webhook-router' );
	}
}
