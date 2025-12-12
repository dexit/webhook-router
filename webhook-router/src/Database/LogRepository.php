<?php
/**
 * Log Repository
 *
 * @package WebhookRouter
 */

namespace WebhookRouter\Database;

/**
 * Log Repository Class
 */
class LogRepository {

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
		$this->table_name = $wpdb->prefix . 'webhook_router_logs';
	}

	/**
	 * Get log by ID
	 *
	 * @param int $id Log ID
	 * @return array|null
	 */
	public function get( $id ) {
		global $wpdb;

		$log = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$this->table_name} WHERE id = %d", $id ),
			ARRAY_A
		);

		if ( $log ) {
			$log = $this->decode_json_fields( $log );
		}

		return $log;
	}

	/**
	 * Get all logs with optional filtering and pagination
	 *
	 * @param array $args Query arguments
	 * @return array
	 */
	public function get_all( $args = array() ) {
		global $wpdb;

		$defaults = array(
			'webhook_id'        => 0,
			'status'            => '',
			'event_type'        => '',
			'date_from'         => '',
			'date_to'           => '',
			'forwarding_status' => '',
			'orderby'           => 'processed_at',
			'order'             => 'DESC',
			'per_page'          => 20,
			'offset'            => 0,
		);

		$args = wp_parse_args( $args, $defaults );

		// Build WHERE clause
		$where = array( '1=1' );

		if ( ! empty( $args['webhook_id'] ) ) {
			$where[] = $wpdb->prepare( 'webhook_id = %d', $args['webhook_id'] );
		}

		if ( ! empty( $args['status'] ) ) {
			$where[] = $wpdb->prepare( 'status = %s', $args['status'] );
		}

		if ( ! empty( $args['event_type'] ) ) {
			$where[] = $wpdb->prepare( 'event_type = %s', $args['event_type'] );
		}

		if ( ! empty( $args['forwarding_status'] ) ) {
			$where[] = $wpdb->prepare( 'forwarding_status = %s', $args['forwarding_status'] );
		}

		if ( ! empty( $args['date_from'] ) ) {
			$where[] = $wpdb->prepare( 'processed_at >= %s', $args['date_from'] );
		}

		if ( ! empty( $args['date_to'] ) ) {
			$where[] = $wpdb->prepare( 'processed_at <= %s', $args['date_to'] );
		}

		$where_clause = implode( ' AND ', $where );

		// Sanitize ORDER BY
		$allowed_orderby = array( 'id', 'webhook_id', 'event_type', 'status', 'processed_at', 'processing_time' );
		$orderby         = in_array( $args['orderby'], $allowed_orderby, true ) ? $args['orderby'] : 'processed_at';
		$order           = strtoupper( $args['order'] ) === 'ASC' ? 'ASC' : 'DESC';

		// Get total count
		$total = $wpdb->get_var( "SELECT COUNT(*) FROM {$this->table_name} WHERE {$where_clause}" );

		// Get logs
		$logs = $wpdb->get_results(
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
		foreach ( $logs as &$log ) {
			$log = $this->decode_json_fields( $log );
		}

		return array(
			'logs'  => $logs,
			'total' => (int) $total,
		);
	}

	/**
	 * Create log entry
	 *
	 * @param array $data Log data
	 * @return int|false Log ID or false on failure
	 */
	public function create( $data ) {
		global $wpdb;

		$defaults = array(
			'status'          => 'pending',
			'signature_valid' => 0,
			'retry_count'     => 0,
			'processed_at'    => current_time( 'mysql' ),
		);

		$data = wp_parse_args( $data, $defaults );
		$data = $this->encode_json_fields( $data );

		if ( $wpdb->insert( $this->table_name, $data ) ) {
			return $wpdb->insert_id;
		}

		return false;
	}

	/**
	 * Update log entry
	 *
	 * @param int   $id   Log ID
	 * @param array $data Log data
	 * @return bool
	 */
	public function update( $id, $data ) {
		global $wpdb;

		$data = $this->encode_json_fields( $data );

		return $wpdb->update(
			$this->table_name,
			$data,
			array( 'id' => $id ),
			null,
			array( '%d' )
		) !== false;
	}

	/**
	 * Delete log entry
	 *
	 * @param int $id Log ID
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
	 * Bulk delete logs
	 *
	 * @param array $ids Log IDs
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
	 * Delete old logs
	 *
	 * @param int $days Number of days to keep
	 * @return int Number of deleted rows
	 */
	public function delete_old_logs( $days = 30 ) {
		global $wpdb;

		$date = date( 'Y-m-d H:i:s', strtotime( "-{$days} days" ) );

		return $wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$this->table_name} WHERE processed_at < %s",
				$date
			)
		);
	}

	/**
	 * Get logs by webhook ID
	 *
	 * @param int $webhook_id Webhook ID
	 * @param int $limit      Number of logs to retrieve
	 * @return array
	 */
	public function get_by_webhook( $webhook_id, $limit = 10 ) {
		global $wpdb;

		$logs = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$this->table_name}
                WHERE webhook_id = %d
                ORDER BY processed_at DESC
                LIMIT %d",
				$webhook_id,
				$limit
			),
			ARRAY_A
		);

		foreach ( $logs as &$log ) {
			$log = $this->decode_json_fields( $log );
		}

		return $logs;
	}

	/**
	 * Get failed logs for retry
	 *
	 * @param int $limit Number of logs to retrieve
	 * @return array
	 */
	public function get_failed_for_retry( $limit = 50 ) {
		global $wpdb;

		$logs = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$this->table_name}
                WHERE status = 'failed'
                AND retry_count < 3
                ORDER BY processed_at ASC
                LIMIT %d",
				$limit
			),
			ARRAY_A
		);

		foreach ( $logs as &$log ) {
			$log = $this->decode_json_fields( $log );
		}

		return $logs;
	}

	/**
	 * Get statistics
	 *
	 * @param array $args Query arguments
	 * @return array
	 */
	public function get_statistics( $args = array() ) {
		global $wpdb;

		$defaults = array(
			'date_from' => date( 'Y-m-d H:i:s', strtotime( '-30 days' ) ),
			'date_to'   => current_time( 'mysql' ),
		);

		$args = wp_parse_args( $args, $defaults );

		$where = $wpdb->prepare(
			'processed_at BETWEEN %s AND %s',
			$args['date_from'],
			$args['date_to']
		);

		// Total processed
		$total = $wpdb->get_var( "SELECT COUNT(*) FROM {$this->table_name} WHERE {$where}" );

		// By status
		$by_status = $wpdb->get_results(
			"SELECT status, COUNT(*) as count FROM {$this->table_name}
            WHERE {$where}
            GROUP BY status",
			ARRAY_A
		);

		// By event type
		$by_event = $wpdb->get_results(
			"SELECT event_type, COUNT(*) as count FROM {$this->table_name}
            WHERE {$where}
            GROUP BY event_type
            ORDER BY count DESC
            LIMIT 10",
			ARRAY_A
		);

		// Average processing time
		$avg_time = $wpdb->get_var(
			"SELECT AVG(processing_time) FROM {$this->table_name}
            WHERE {$where} AND processing_time IS NOT NULL"
		);

		// Forwarding statistics
		$forwarding_stats = $wpdb->get_results(
			"SELECT forwarding_status, COUNT(*) as count FROM {$this->table_name}
            WHERE {$where} AND forwarding_status IS NOT NULL
            GROUP BY forwarding_status",
			ARRAY_A
		);

		return array(
			'total'               => (int) $total,
			'by_status'           => $by_status,
			'by_event_type'       => $by_event,
			'avg_processing_time' => (float) $avg_time,
			'forwarding_stats'    => $forwarding_stats,
		);
	}

	/**
	 * Encode JSON fields
	 *
	 * @param array $data Data array
	 * @return array
	 */
	private function encode_json_fields( $data ) {
		$json_fields = array( 'webhook_data', 'request_headers', 'response_data', 'forwarding_response' );

		foreach ( $json_fields as $field ) {
			if ( isset( $data[ $field ] ) && ( is_array( $data[ $field ] ) || is_object( $data[ $field ] ) ) ) {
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
		$json_fields = array( 'webhook_data', 'request_headers', 'response_data', 'forwarding_response' );

		foreach ( $json_fields as $field ) {
			if ( isset( $data[ $field ] ) && is_string( $data[ $field ] ) ) {
				$decoded        = json_decode( $data[ $field ], true );
				$data[ $field ] = $decoded !== null ? $decoded : $data[ $field ];
			}
		}

		return $data;
	}
}
