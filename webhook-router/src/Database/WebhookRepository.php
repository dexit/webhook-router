<?php
/**
 * Webhook Repository
 *
 * @package WebhookRouter
 */

namespace WebhookRouter\Database;

/**
 * Webhook Repository Class
 */
class WebhookRepository {

	/**
	 * Table name
	 *
	 * @var string
	 */
	private $table_name;

	/**
	 * Constructor
	 */
	public function __construct() {
		global $wpdb;
		$this->table_name = $wpdb->prefix . 'webhook_router_webhooks';
	}

	/**
	 * Get webhook by ID
	 *
	 * @param int $id Webhook ID
	 * @return array|null
	 */
	public function get( $id ) {
		global $wpdb;

		$webhook = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$this->table_name} WHERE id = %d", $id ),
			ARRAY_A
		);

		if ( $webhook ) {
			$webhook = $this->decode_json_fields( $webhook );
		}

		return $webhook;
	}

	/**
	 * Get webhook by endpoint slug
	 *
	 * @param string $endpoint Endpoint slug
	 * @return array|null
	 */
	public function get_by_endpoint( $endpoint ) {
		global $wpdb;

		$webhook = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$this->table_name} WHERE endpoint = %s", $endpoint ),
			ARRAY_A
		);

		if ( $webhook ) {
			$webhook = $this->decode_json_fields( $webhook );
		}

		return $webhook;
	}

	/**
	 * Get all webhooks with optional filtering and pagination
	 *
	 * @param array $args Query arguments
	 * @return array
	 */
	public function get_all( $args = array() ) {
		global $wpdb;

		$defaults = array(
			'status'   => '',
			'search'   => '',
			'orderby'  => 'id',
			'order'    => 'DESC',
			'per_page' => 20,
			'offset'   => 0,
		);

		$args = wp_parse_args( $args, $defaults );

		// Build WHERE clause
		$where = array( '1=1' );

		if ( ! empty( $args['status'] ) ) {
			$where[] = $wpdb->prepare( 'status = %s', $args['status'] );
		}

		if ( ! empty( $args['search'] ) ) {
			$search  = '%' . $wpdb->esc_like( $args['search'] ) . '%';
			$where[] = $wpdb->prepare(
				'(name LIKE %s OR description LIKE %s OR endpoint LIKE %s)',
				$search,
				$search,
				$search
			);
		}

		$where_clause = implode( ' AND ', $where );

		// Sanitize ORDER BY
		$allowed_orderby = array( 'id', 'name', 'endpoint', 'status', 'created_at', 'updated_at' );
		$orderby         = in_array( $args['orderby'], $allowed_orderby, true ) ? $args['orderby'] : 'id';
		$order           = strtoupper( $args['order'] ) === 'ASC' ? 'ASC' : 'DESC';

		// Get total count
		$total = $wpdb->get_var( "SELECT COUNT(*) FROM {$this->table_name} WHERE {$where_clause}" );

		// Get webhooks
		$webhooks = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$this->table_name}
                WHERE {$where_clause}
                ORDER BY {$orderby} {$order}
                LIMIT %d OFFSET %d",
				$args['per_page'],
				$args['offset']
			),
			ARRAY_A
		);

		// Decode JSON fields
		foreach ( $webhooks as &$webhook ) {
			$webhook = $this->decode_json_fields( $webhook );
		}

		return array(
			'webhooks' => $webhooks,
			'total'    => (int) $total,
		);
	}

	/**
	 * Get active webhooks
	 *
	 * @return array
	 */
	public function get_active() {
		global $wpdb;

		$webhooks = $wpdb->get_results(
			"SELECT * FROM {$this->table_name} WHERE status = 'active' ORDER BY created_at DESC",
			ARRAY_A
		);

		foreach ( $webhooks as &$webhook ) {
			$webhook = $this->decode_json_fields( $webhook );
		}

		return $webhooks;
	}

	/**
	 * Create webhook
	 *
	 * @param array $data Webhook data
	 * @return int|false Webhook ID or false on failure
	 */
	public function create( $data ) {
		global $wpdb;

		$defaults = array(
			'status'            => 'active',
			'retry_attempts'    => 3,
			'timeout'           => 30,
			'enable_cors_proxy' => 0,
			'created_at'        => current_time( 'mysql' ),
			'updated_at'        => current_time( 'mysql' ),
		);

		$data = wp_parse_args( $data, $defaults );
		$data = $this->encode_json_fields( $data );

		if ( $wpdb->insert( $this->table_name, $data ) ) {
			return $wpdb->insert_id;
		}

		return false;
	}

	/**
	 * Update webhook
	 *
	 * @param int   $id   Webhook ID
	 * @param array $data Webhook data
	 * @return bool
	 */
	public function update( $id, $data ) {
		global $wpdb;

		$data['updated_at'] = current_time( 'mysql' );
		$data               = $this->encode_json_fields( $data );

		return $wpdb->update(
			$this->table_name,
			$data,
			array( 'id' => $id ),
			null,
			array( '%d' )
		) !== false;
	}

	/**
	 * Delete webhook
	 *
	 * @param int $id Webhook ID
	 * @return bool
	 */
	public function delete( $id ) {
		global $wpdb;

		return $wpdb->delete(
			$this->table_name,
			array( 'id' => $id ),
			array( '%d' )
		) !== false;
	}

	/**
	 * Bulk delete webhooks
	 *
	 * @param array $ids Webhook IDs
	 * @return int Number of deleted rows
	 */
	public function bulk_delete( $ids ) {
		global $wpdb;

		if ( empty( $ids ) ) {
			return 0;
		}

		$ids          = array_map( 'intval', $ids );
		$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );

		return $wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$this->table_name} WHERE id IN ({$placeholders})",
				...$ids
			)
		);
	}

	/**
	 * Bulk update webhook status
	 *
	 * @param array  $ids    Webhook IDs
	 * @param string $status New status
	 * @return int Number of updated rows
	 */
	public function bulk_update_status( $ids, $status ) {
		global $wpdb;

		if ( empty( $ids ) ) {
			return 0;
		}

		$ids          = array_map( 'intval', $ids );
		$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );

		return $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$this->table_name}
                SET status = %s, updated_at = %s
                WHERE id IN ({$placeholders})",
				$status,
				current_time( 'mysql' ),
				...$ids
			)
		);
	}

	/**
	 * Get webhook count by status
	 *
	 * @return array
	 */
	public function get_count_by_status() {
		global $wpdb;

		$results = $wpdb->get_results(
			"SELECT status, COUNT(*) as count FROM {$this->table_name} GROUP BY status",
			ARRAY_A
		);

		$counts = array(
			'all'      => 0,
			'active'   => 0,
			'inactive' => 0,
		);

		foreach ( $results as $row ) {
			$counts[ $row['status'] ] = (int) $row['count'];
			$counts['all']           += (int) $row['count'];
		}

		return $counts;
	}

	/**
	 * Encode JSON fields
	 *
	 * @param array $data Data array
	 * @return array
	 */
	private function encode_json_fields( $data ) {
		$json_fields = array( 'event_types', 'headers' );

		foreach ( $json_fields as $field ) {
			if ( isset( $data[ $field ] ) && is_array( $data[ $field ] ) ) {
				$data[ $field ] = wp_json_encode( $data[ $field ] );
			}
		}

		return $data;
	}

	/**
	 * Decode JSON fields
	 *
	 * @param array $data Data array
	 * @return array
	 */
	private function decode_json_fields( $data ) {
		$json_fields = array( 'event_types', 'headers' );

		foreach ( $json_fields as $field ) {
			if ( isset( $data[ $field ] ) && is_string( $data[ $field ] ) ) {
				$decoded        = json_decode( $data[ $field ], true );
				$data[ $field ] = is_array( $decoded ) ? $decoded : array();
			}
		}

		return $data;
	}
}
