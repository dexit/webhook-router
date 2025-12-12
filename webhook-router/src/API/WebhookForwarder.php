<?php
/**
 * Webhook Forwarder
 *
 * @package WebhookRouter
 */

namespace WebhookRouter\API;

/**
 * Webhook Forwarder Class
 *
 * Forwards webhooks to external URLs with optional CORS proxy support
 */
class WebhookForwarder {

	/**
	 * Forward webhook to external URL
	 *
	 * @param string $url             Target URL
	 * @param array  $data            Webhook data
	 * @param array  $headers         Custom headers
	 * @param bool   $use_cors_proxy  Use CORS proxy
	 * @param int    $timeout         Request timeout in seconds
	 * @return array Response data with status
	 */
	public function forward( $url, $data, $headers = array(), $use_cors_proxy = false, $timeout = 30 ) {
		$start_time = microtime( true );

		// Validate URL
		if ( ! filter_var( $url, FILTER_VALIDATE_URL ) ) {
			return array(
				'success'     => false,
				'status_code' => 0,
				'error'       => 'Invalid URL',
				'duration'    => 0,
			);
		}

		// Apply CORS proxy if enabled
		if ( $use_cors_proxy ) {
			$url = $this->apply_cors_proxy( $url );
		}

		// Prepare headers
		$request_headers = $this->prepare_headers( $headers );

		// Prepare request arguments
		$args = array(
			'method'     => 'POST',
			'headers'    => $request_headers,
			'body'       => wp_json_encode( $data ),
			'timeout'    => $timeout,
			'sslverify'  => apply_filters( 'webhook_router_ssl_verify', true ),
			'user-agent' => 'WordPress Webhook Router/' . WEBHOOK_ROUTER_VERSION,
		);

		// Allow filtering of request arguments
		$args = apply_filters( 'webhook_router_forward_args', $args, $url, $data );

		// Make request
		$response = wp_remote_post( $url, $args );

		$duration = microtime( true ) - $start_time;

		// Handle response
		if ( is_wp_error( $response ) ) {
			return array(
				'success'          => false,
				'status_code'      => 0,
				'error'            => $response->get_error_message(),
				'duration'         => $duration,
				'response_body'    => null,
				'response_headers' => null,
			);
		}

		$status_code      = wp_remote_retrieve_response_code( $response );
		$response_body    = wp_remote_retrieve_body( $response );
		$response_headers = wp_remote_retrieve_headers( $response );

		return array(
			'success'          => $status_code >= 200 && $status_code < 300,
			'status_code'      => $status_code,
			'error'            => $status_code >= 400 ? "HTTP {$status_code}" : null,
			'duration'         => $duration,
			'response_body'    => $response_body,
			'response_headers' => $response_headers->getAll(),
		);
	}

	/**
	 * Forward webhook with retry logic
	 *
	 * @param string $url             Target URL
	 * @param array  $data            Webhook data
	 * @param array  $headers         Custom headers
	 * @param bool   $use_cors_proxy  Use CORS proxy
	 * @param int    $max_retries     Maximum retry attempts
	 * @param int    $timeout         Request timeout in seconds
	 * @return array Response data with status
	 */
	public function forward_with_retry( $url, $data, $headers = array(), $use_cors_proxy = false, $max_retries = 3, $timeout = 30 ) {
		$attempt       = 0;
		$last_response = null;

		while ( $attempt < $max_retries ) {
			$response = $this->forward( $url, $data, $headers, $use_cors_proxy, $timeout );

			if ( $response['success'] ) {
				return $response;
			}

			$last_response = $response;
			++$attempt;

			// Exponential backoff
			if ( $attempt < $max_retries ) {
				sleep( pow( 2, $attempt ) );
			}
		}

		// All retries failed
		return array_merge(
			$last_response,
			array(
				'retry_attempts' => $attempt,
			)
		);
	}

	/**
	 * Apply CORS proxy to URL
	 *
	 * @param string $url Original URL
	 * @return string Proxied URL
	 */
	private function apply_cors_proxy( $url ) {
		// Get CORS proxy URL from settings or filter
		$cors_proxy = apply_filters(
			'webhook_router_cors_proxy_url',
			get_option( 'webhook_router_cors_proxy_url', 'https://corsproxy.io/?' )
		);

		// If custom CORS proxy is set, use it
		if ( ! empty( $cors_proxy ) ) {
			return $cors_proxy . urlencode( $url );
		}

		return $url;
	}

	/**
	 * Prepare headers for forwarding
	 *
	 * @param array $custom_headers Custom headers from webhook config
	 * @return array Prepared headers
	 */
	private function prepare_headers( $custom_headers = array() ) {
		$headers = array(
			'Content-Type' => 'application/json',
			'Accept'       => 'application/json',
		);

		// Merge custom headers
		if ( ! empty( $custom_headers ) && is_array( $custom_headers ) ) {
			$headers = array_merge( $headers, $custom_headers );
		}

		// Allow filtering headers
		$headers = apply_filters( 'webhook_router_forward_headers', $headers );

		return $headers;
	}

	/**
	 * Validate forwarding URL
	 *
	 * @param string $url URL to validate
	 * @return bool True if valid
	 */
	public function validate_url( $url ) {
		if ( ! filter_var( $url, FILTER_VALIDATE_URL ) ) {
			return false;
		}

		$parsed = wp_parse_url( $url );

		// Check for valid scheme
		if ( ! isset( $parsed['scheme'] ) || ! in_array( $parsed['scheme'], array( 'http', 'https' ), true ) ) {
			return false;
		}

		// Check for host
		if ( ! isset( $parsed['host'] ) ) {
			return false;
		}

		// Check for blocked hosts (optional security measure)
		$blocked_hosts = apply_filters(
			'webhook_router_blocked_hosts',
			array(
				'localhost',
				'127.0.0.1',
				'0.0.0.0',
			)
		);

		if ( in_array( $parsed['host'], $blocked_hosts, true ) ) {
			return false;
		}

		return true;
	}

	/**
	 * Test forwarding URL
	 *
	 * @param string $url     Target URL
	 * @param array  $headers Custom headers
	 * @param bool   $use_cors_proxy Use CORS proxy
	 * @return array Test results
	 */
	public function test_forward( $url, $headers = array(), $use_cors_proxy = false ) {
		$test_data = array(
			'event'     => 'test',
			'message'   => 'This is a test webhook from WordPress Webhook Router',
			'timestamp' => current_time( 'mysql' ),
			'site_url'  => get_site_url(),
		);

		$result = $this->forward( $url, $test_data, $headers, $use_cors_proxy, 10 );

		return array(
			'url'       => $url,
			'test_data' => $test_data,
			'result'    => $result,
		);
	}

	/**
	 * Get forwarding statistics
	 *
	 * @param int $webhook_id Webhook ID (optional)
	 * @return array Statistics
	 */
	public function get_statistics( $webhook_id = null ) {
		$log_repo = new \WebhookRouter\Database\LogRepository();

		$args = array(
			'date_from' => date( 'Y-m-d H:i:s', strtotime( '-30 days' ) ),
			'date_to'   => current_time( 'mysql' ),
		);

		if ( $webhook_id ) {
			$args['webhook_id'] = $webhook_id;
		}

		$stats = $log_repo->get_statistics( $args );

		return array(
			'total_forwarded' => isset( $stats['forwarding_stats'] ) ? array_sum( array_column( $stats['forwarding_stats'], 'count' ) ) : 0,
			'successful'      => $this->get_count_by_status( $stats['forwarding_stats'], 'success' ),
			'failed'          => $this->get_count_by_status( $stats['forwarding_stats'], 'failed' ),
			'avg_duration'    => $stats['avg_processing_time'] ?? 0,
		);
	}

	/**
	 * Get count by forwarding status
	 *
	 * @param array  $stats  Statistics array
	 * @param string $status Status to count
	 * @return int Count
	 */
	private function get_count_by_status( $stats, $status ) {
		if ( ! is_array( $stats ) ) {
			return 0;
		}

		foreach ( $stats as $stat ) {
			if ( $stat['forwarding_status'] === $status ) {
				return (int) $stat['count'];
			}
		}

		return 0;
	}
}
