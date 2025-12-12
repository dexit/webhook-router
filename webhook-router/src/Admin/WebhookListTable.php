<?php
/**
 * Webhook List Table
 *
 * @package WebhookRouter
 */

namespace WebhookRouter\Admin;

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Webhook List Table Class
 */
class WebhookListTable extends \WP_List_Table {

	/**
	 * Repository
	 *
	 * @var \WebhookRouter\Database\WebhookRepository
	 */
	private $repository;

	/**
	 * Constructor
	 */
	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'webhook',
				'plural'   => 'webhooks',
				'ajax'     => false,
			)
		);

		$this->repository = new \WebhookRouter\Database\WebhookRepository();
	}

	/**
	 * Get columns
	 *
	 * @return array
	 */
	public function get_columns() {
		return array(
			'cb'          => '<input type="checkbox" />',
			'name'        => __( 'Name', 'webhook-router' ),
			'endpoint'    => __( 'Endpoint', 'webhook-router' ),
			'event_types' => __( 'Events', 'webhook-router' ),
			'forward_to'  => __( 'Forwards To', 'webhook-router' ),
			'status'      => __( 'Status', 'webhook-router' ),
			'created_at'  => __( 'Created', 'webhook-router' ),
		);
	}

	/**
	 * Get sortable columns
	 *
	 * @return array
	 */
	protected function get_sortable_columns() {
		return array(
			'name'       => array( 'name', false ),
			'endpoint'   => array( 'endpoint', false ),
			'status'     => array( 'status', false ),
			'created_at' => array( 'created_at', true ),
		);
	}

	/**
	 * Get bulk actions
	 *
	 * @return array
	 */
	protected function get_bulk_actions() {
		return array(
			'delete'     => __( 'Delete', 'webhook-router' ),
			'activate'   => __( 'Activate', 'webhook-router' ),
			'deactivate' => __( 'Deactivate', 'webhook-router' ),
		);
	}

	/**
	 * Get views (status filters)
	 *
	 * @return array
	 */
	protected function get_views() {
		$current = isset( $_GET['status'] ) ? sanitize_text_field( $_GET['status'] ) : 'all';
		$counts  = $this->repository->get_count_by_status();

		$status_links = array(
			'all'      => sprintf(
				'<a href="%s" class="%s">%s <span class="count">(%d)</span></a>',
				admin_url( 'admin.php?page=' . Settings::MENU_SLUG ),
				$current === 'all' ? 'current' : '',
				__( 'All', 'webhook-router' ),
				$counts['all']
			),
			'active'   => sprintf(
				'<a href="%s" class="%s">%s <span class="count">(%d)</span></a>',
				admin_url( 'admin.php?page=' . Settings::MENU_SLUG . '&status=active' ),
				$current === 'active' ? 'current' : '',
				__( 'Active', 'webhook-router' ),
				$counts['active']
			),
			'inactive' => sprintf(
				'<a href="%s" class="%s">%s <span class="count">(%d)</span></a>',
				admin_url( 'admin.php?page=' . Settings::MENU_SLUG . '&status=inactive' ),
				$current === 'inactive' ? 'current' : '',
				__( 'Inactive', 'webhook-router' ),
				$counts['inactive']
			),
		);

		return $status_links;
	}

	/**
	 * Checkbox column
	 *
	 * @param array $item Item data
	 * @return string
	 */
	protected function column_cb( $item ) {
		return sprintf(
			'<input type="checkbox" name="webhook[]" value="%s" />',
			esc_attr( $item['id'] )
		);
	}

	/**
	 * Name column with row actions
	 *
	 * @param array $item Item data
	 * @return string
	 */
	protected function column_name( $item ) {
		$edit_url = add_query_arg(
			array(
				'page'    => Settings::MENU_SLUG . '-edit',
				'webhook' => $item['id'],
			),
			admin_url( 'admin.php' )
		);

		$delete_url = add_query_arg(
			array(
				'action'   => 'delete',
				'webhook'  => $item['id'],
				'_wpnonce' => wp_create_nonce( 'delete_webhook_' . $item['id'] ),
			)
		);

		$logs_url = add_query_arg(
			array(
				'page'    => Settings::MENU_SLUG . '-logs',
				'webhook' => $item['id'],
			),
			admin_url( 'admin.php' )
		);

		$actions = array(
			'edit'   => sprintf( '<a href="%s">%s</a>', esc_url( $edit_url ), __( 'Edit', 'webhook-router' ) ),
			'logs'   => sprintf( '<a href="%s">%s</a>', esc_url( $logs_url ), __( 'View Logs', 'webhook-router' ) ),
			'delete' => sprintf(
				'<a href="%s" class="webhook-router-delete" data-webhook-id="%d">%s</a>',
				esc_url( $delete_url ),
				$item['id'],
				__( 'Delete', 'webhook-router' )
			),
		);

		if ( $item['status'] === 'active' ) {
			$actions['test'] = sprintf(
				'<a href="#" class="webhook-router-test" data-webhook-id="%d">%s</a>',
				$item['id'],
				__( 'Test', 'webhook-router' )
			);
		}

		return sprintf(
			'<strong><a href="%s">%s</a></strong>%s',
			esc_url( $edit_url ),
			esc_html( $item['name'] ),
			$this->row_actions( $actions )
		);
	}

	/**
	 * Endpoint column
	 *
	 * @param array $item Item data
	 * @return string
	 */
	protected function column_endpoint( $item ) {
		$url = rest_url( 'webhook-router/v1/receive/' . $item['endpoint'] );
		return sprintf(
			'<code class="webhook-router-url">%s</code> <button type="button" class="button button-small webhook-router-copy" data-url="%s">%s</button>',
			esc_html( $item['endpoint'] ),
			esc_attr( $url ),
			__( 'Copy URL', 'webhook-router' )
		);
	}

	/**
	 * Event types column
	 *
	 * @param array $item Item data
	 * @return string
	 */
	protected function column_event_types( $item ) {
		$events = is_array( $item['event_types'] ) ? $item['event_types'] : array();

		if ( empty( $events ) ) {
			return '<span class="dashicons dashicons-minus" style="color:#999;"></span>';
		}

		$display   = array_slice( $events, 0, 3 );
		$remaining = count( $events ) - 3;

		$output = implode( ', ', array_map( 'esc_html', $display ) );

		if ( $remaining > 0 ) {
			$output .= sprintf( ' <span class="description">+%d more</span>', $remaining );
		}

		return $output;
	}

	/**
	 * Forward to column
	 *
	 * @param array $item Item data
	 * @return string
	 */
	protected function column_forward_to( $item ) {
		if ( empty( $item['forward_to_url'] ) ) {
			return '<span class="dashicons dashicons-minus" style="color:#999;"></span>';
		}

		$url         = esc_url( $item['forward_to_url'] );
		$display_url = strlen( $url ) > 40 ? substr( $url, 0, 40 ) . '...' : $url;

		$cors_badge = '';
		if ( ! empty( $item['enable_cors_proxy'] ) ) {
			$cors_badge = ' <span class="webhook-router-badge webhook-router-badge-info" title="' . __( 'CORS Proxy Enabled', 'webhook-router' ) . '">CORS</span>';
		}

		return sprintf(
			'<a href="%s" target="_blank" title="%s">%s</a>%s',
			$url,
			esc_attr( $url ),
			esc_html( $display_url ),
			$cors_badge
		);
	}

	/**
	 * Status column
	 *
	 * @param array $item Item data
	 * @return string
	 */
	protected function column_status( $item ) {
		if ( $item['status'] === 'active' ) {
			return '<span class="webhook-router-badge webhook-router-badge-success">' . __( 'Active', 'webhook-router' ) . '</span>';
		} else {
			return '<span class="webhook-router-badge webhook-router-badge-inactive">' . __( 'Inactive', 'webhook-router' ) . '</span>';
		}
	}

	/**
	 * Created at column
	 *
	 * @param array $item Item data
	 * @return string
	 */
	protected function column_created_at( $item ) {
		return sprintf(
			'<abbr title="%s">%s</abbr>',
			esc_attr( $item['created_at'] ),
			esc_html( human_time_diff( strtotime( $item['created_at'] ), current_time( 'timestamp' ) ) . ' ago' )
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
		$per_page     = 20;
		$current_page = $this->get_pagenum();

		// Get filters
		$status = isset( $_GET['status'] ) ? sanitize_text_field( $_GET['status'] ) : '';
		$search = isset( $_POST['s'] ) ? sanitize_text_field( $_POST['s'] ) : '';

		// Get sorting
		$orderby = isset( $_GET['orderby'] ) ? sanitize_text_field( $_GET['orderby'] ) : 'created_at';
		$order   = isset( $_GET['order'] ) ? sanitize_text_field( $_GET['order'] ) : 'DESC';

		// Get webhooks
		$args = array(
			'status'   => $status === 'all' ? '' : $status,
			'search'   => $search,
			'orderby'  => $orderby,
			'order'    => $order,
			'per_page' => $per_page,
			'offset'   => ( $current_page - 1 ) * $per_page,
		);

		$result = $this->repository->get_all( $args );

		$this->items = $result['webhooks'];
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

		$webhook_ids = isset( $_POST['webhook'] ) ? array_map( 'absint', $_POST['webhook'] ) : array();

		if ( empty( $webhook_ids ) ) {
			return;
		}

		switch ( $action ) {
			case 'delete':
				$deleted = $this->repository->bulk_delete( $webhook_ids );
				$message = sprintf(
					_n( '%d webhook deleted.', '%d webhooks deleted.', $deleted, 'webhook-router' ),
					$deleted
				);
				$this->show_admin_notice( $message, 'success' );
				break;

			case 'activate':
				$updated = $this->repository->bulk_update_status( $webhook_ids, 'active' );
				$message = sprintf(
					_n( '%d webhook activated.', '%d webhooks activated.', $updated, 'webhook-router' ),
					$updated
				);
				$this->show_admin_notice( $message, 'success' );
				break;

			case 'deactivate':
				$updated = $this->repository->bulk_update_status( $webhook_ids, 'inactive' );
				$message = sprintf(
					_n( '%d webhook deactivated.', '%d webhooks deactivated.', $updated, 'webhook-router' ),
					$updated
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
		_e( 'No webhooks found.', 'webhook-router' );
		echo ' <a href="' . esc_url( admin_url( 'admin.php?page=' . Settings::MENU_SLUG . '-add' ) ) . '">' . __( 'Create your first webhook', 'webhook-router' ) . '</a>';
	}
}
