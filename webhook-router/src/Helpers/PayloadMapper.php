<?php
/**
 * Payload Mapper
 *
 * @package WebhookRouter
 */

namespace WebhookRouter\Helpers;

/**
 * Payload Mapper Class
 *
 * Transforms and remaps webhook payloads before forwarding
 */
class PayloadMapper {

	/**
	 * Apply mapping rules to payload
	 *
	 * @param array $payload Incoming payload
	 * @param array $rules   Mapping rules
	 * @return array Transformed payload
	 */
	public function map( $payload, $rules ) {
		if ( empty( $rules ) ) {
			return $payload;
		}

		$output = array();

		foreach ( $rules as $target_path => $source_path ) {
			$value = $this->get_value_by_path( $payload, $source_path );

			if ( $value !== null ) {
				$this->set_value_by_path( $output, $target_path, $value );
			}
		}

		return $output;
	}

	/**
	 * Get value from nested array using dot notation
	 *
	 * @param array  $data Array to search
	 * @param string $path Dot-notation path (e.g., 'user.email')
	 * @return mixed|null Value or null if not found
	 */
	private function get_value_by_path( $data, $path ) {
		// Handle direct value (not a path)
		if ( strpos( $path, '.' ) === false && strpos( $path, '[' ) === false ) {
			return isset( $data[ $path ] ) ? $data[ $path ] : null;
		}

		$keys    = $this->parse_path( $path );
		$current = $data;

		foreach ( $keys as $key ) {
			if ( is_array( $current ) && isset( $current[ $key ] ) ) {
				$current = $current[ $key ];
			} else {
				return null;
			}
		}

		return $current;
	}

	/**
	 * Set value in nested array using dot notation
	 *
	 * @param array  $data  Array to modify (by reference)
	 * @param string $path  Dot-notation path
	 * @param mixed  $value Value to set
	 */
	private function set_value_by_path( &$data, $path, $value ) {
		$keys    = $this->parse_path( $path );
		$current = &$data;

		foreach ( $keys as $i => $key ) {
			if ( $i === count( $keys ) - 1 ) {
				// Last key, set the value
				$current[ $key ] = $value;
			} else {
				// Intermediate key, ensure array exists
				if ( ! isset( $current[ $key ] ) || ! is_array( $current[ $key ] ) ) {
					$current[ $key ] = array();
				}
				$current = &$current[ $key ];
			}
		}
	}

	/**
	 * Parse path into array of keys
	 * Supports: 'user.email', 'items[0].name', 'data[key]'
	 *
	 * @param string $path Path string
	 * @return array Array of keys
	 */
	private function parse_path( $path ) {
		// Replace bracket notation with dot notation
		$path = preg_replace( '/\[([^\]]+)\]/', '.$1', $path );

		// Split by dots
		$keys = explode( '.', $path );

		return array_filter(
			$keys,
			function ( $key ) {
				return $key !== '';
			}
		);
	}

	/**
	 * Apply transformation template
	 * Uses placeholder syntax: {{source.path}}
	 *
	 * @param array $payload  Incoming payload
	 * @param array $template Template array with placeholders
	 * @return array Transformed payload
	 */
	public function apply_template( $payload, $template ) {
		if ( empty( $template ) ) {
			return $payload;
		}

		return $this->process_template_value( $template, $payload );
	}

	/**
	 * Process template value recursively
	 *
	 * @param mixed $value   Template value
	 * @param array $payload Source data
	 * @return mixed Processed value
	 */
	private function process_template_value( $value, $payload ) {
		if ( is_array( $value ) ) {
			$result = array();
			foreach ( $value as $key => $val ) {
				$result[ $key ] = $this->process_template_value( $val, $payload );
			}
			return $result;
		}

		if ( is_string( $value ) ) {
			// Replace placeholders: {{path.to.value}}
			return preg_replace_callback(
				'/\{\{([^}]+)\}\}/',
				function ( $matches ) use ( $payload ) {
					$path = trim( $matches[1] );

					// Check for filters: {{path|filter}}
					if ( strpos( $path, '|' ) !== false ) {
						list($path, $filter) = explode( '|', $path, 2 );
						$value               = $this->get_value_by_path( $payload, trim( $path ) );
						return $this->apply_filter( $value, trim( $filter ) );
					}

					return $this->get_value_by_path( $payload, $path ) ?? '';
				},
				$value
			);
		}

		return $value;
	}

	/**
	 * Apply filter to value
	 *
	 * @param mixed  $value  Value to filter
	 * @param string $filter Filter name
	 * @return mixed Filtered value
	 */
	private function apply_filter( $value, $filter ) {
		switch ( $filter ) {
			case 'upper':
			case 'uppercase':
				return is_string( $value ) ? strtoupper( $value ) : $value;

			case 'lower':
			case 'lowercase':
				return is_string( $value ) ? strtolower( $value ) : $value;

			case 'date':
				return is_numeric( $value ) ? date( 'Y-m-d H:i:s', $value ) : $value;

			case 'json':
				return is_array( $value ) ? wp_json_encode( $value ) : $value;

			case 'count':
				return is_array( $value ) ? count( $value ) : 0;

			case 'first':
				return is_array( $value ) && ! empty( $value ) ? reset( $value ) : $value;

			case 'last':
				return is_array( $value ) && ! empty( $value ) ? end( $value ) : $value;

			default:
				// Allow custom filters via WordPress filter
				return apply_filters( 'webhook_router_payload_filter_' . $filter, $value );
		}
	}

	/**
	 * Flatten nested array
	 *
	 * @param array  $array     Array to flatten
	 * @param string $prefix    Key prefix
	 * @param string $separator Separator for keys
	 * @return array Flattened array
	 */
	public function flatten( $array, $prefix = '', $separator = '.' ) {
		$result = array();

		foreach ( $array as $key => $value ) {
			$new_key = $prefix === '' ? $key : $prefix . $separator . $key;

			if ( is_array( $value ) ) {
				$result = array_merge( $result, $this->flatten( $value, $new_key, $separator ) );
			} else {
				$result[ $new_key ] = $value;
			}
		}

		return $result;
	}

	/**
	 * Parse mapping rules from configuration
	 * Format: "target_path => source_path"
	 *
	 * @param string $config Configuration string (one rule per line)
	 * @return array Parsed rules
	 */
	public function parse_rules( $config ) {
		if ( empty( $config ) ) {
			return array();
		}

		$rules = array();
		$lines = explode( "\n", $config );

		foreach ( $lines as $line ) {
			$line = trim( $line );

			// Skip empty lines and comments
			if ( empty( $line ) || strpos( $line, '#' ) === 0 || strpos( $line, '//' ) === 0 ) {
				continue;
			}

			// Parse rule: target => source
			if ( strpos( $line, '=>' ) !== false ) {
				list($target, $source)    = explode( '=>', $line, 2 );
				$rules[ trim( $target ) ] = trim( $source );
			}
		}

		return $rules;
	}

	/**
	 * Validate mapping rules
	 *
	 * @param array $rules Mapping rules
	 * @return array Validation errors (empty if valid)
	 */
	public function validate_rules( $rules ) {
		$errors = array();

		if ( ! is_array( $rules ) ) {
			$errors[] = __( 'Rules must be an array', 'webhook-router' );
			return $errors;
		}

		foreach ( $rules as $target => $source ) {
			if ( ! is_string( $target ) || empty( $target ) ) {
				$errors[] = __( 'Invalid target path', 'webhook-router' );
			}

			if ( ! is_string( $source ) || empty( $source ) ) {
				$errors[] = sprintf( __( 'Invalid source path for target: %s', 'webhook-router' ), $target );
			}
		}

		return $errors;
	}

	/**
	 * Example mappings for common providers
	 *
	 * @return array
	 */
	public function get_example_mappings() {
		return array(
			'github'  => array(
				'event'           => 'action',
				'repository_name' => 'repository.name',
				'repository_url'  => 'repository.html_url',
				'sender_name'     => 'sender.login',
			),
			'stripe'  => array(
				'event'       => 'type',
				'customer_id' => 'data.object.customer',
				'amount'      => 'data.object.amount',
				'currency'    => 'data.object.currency',
			),
			'hubspot' => array(
				'event'       => 'subscriptionType',
				'object_id'   => 'objectId',
				'portal_id'   => 'portalId',
				'occurred_at' => 'occurredAt',
			),
		);
	}
}
