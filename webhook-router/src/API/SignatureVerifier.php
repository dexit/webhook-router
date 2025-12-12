<?php
/**
 * Signature Verifier
 *
 * @package WebhookRouter
 */

namespace WebhookRouter\API;

/**
 * Signature Verifier Class
 *
 * Supports multiple signature verification styles:
 * - GitHub: sha256=<hex>
 * - Shopify/WooCommerce: Base64 HMAC
 * - Hubspot: sha256=<hex> with timestamp
 * - Twilio: Base64 with sorted params
 * - Stripe: v1,t=<timestamp>,v1=<hex>
 */
class SignatureVerifier {

	/**
	 * Verify webhook signature
	 *
	 * @param string $payload     Raw request body
	 * @param string $signature   Signature from header
	 * @param string $secret      Secret key
	 * @param string $method      Verification method (auto, github, shopify, hubspot, twilio, stripe)
	 * @param array  $context     Additional context (timestamp, url, etc.)
	 * @return bool
	 */
	public function verify( $payload, $signature, $secret, $method = 'auto', $context = array() ) {
		if ( empty( $signature ) || empty( $secret ) ) {
			return false;
		}

		// Auto-detect method if not specified
		if ( $method === 'auto' ) {
			$method = $this->detect_method( $signature );
		}

		switch ( $method ) {
			case 'github':
				return $this->verify_github( $payload, $signature, $secret );

			case 'shopify':
			case 'woocommerce':
				return $this->verify_shopify( $payload, $signature, $secret );

			case 'hubspot':
				return $this->verify_hubspot( $payload, $signature, $secret, $context );

			case 'twilio':
				return $this->verify_twilio( $signature, $secret, $context );

			case 'stripe':
				return $this->verify_stripe( $payload, $signature, $secret, $context );

			case 'generic':
			default:
				return $this->verify_generic( $payload, $signature, $secret );
		}
	}

	/**
	 * Detect signature method from format
	 *
	 * @param string $signature Signature string
	 * @return string Method name
	 */
	private function detect_method( $signature ) {
		// GitHub style: sha256=<hex>
		if ( preg_match( '/^sha256=([a-f0-9]{64})$/i', $signature ) ) {
			return 'github';
		}

		// Stripe style: v1,t=<timestamp>,v1=<hex>
		if ( preg_match( '/^v1,t=\d+,v1=[a-f0-9]+$/i', $signature ) ) {
			return 'stripe';
		}

		// Hubspot style: sha256=<hex> (distinguished by timestamp presence in context)
		if ( preg_match( '/^sha256=([a-f0-9]{64})$/i', $signature ) ) {
			return 'hubspot';
		}

		// Base64 encoded (Shopify, WooCommerce)
		if ( preg_match( '/^[A-Za-z0-9+\/]+=*$/', $signature ) && strlen( $signature ) > 30 ) {
			return 'shopify';
		}

		return 'generic';
	}

	/**
	 * Verify GitHub-style signature
	 * Format: sha256=<hex_signature>
	 *
	 * @param string $payload   Request body
	 * @param string $signature Signature header
	 * @param string $secret    Secret key
	 * @return bool
	 */
	private function verify_github( $payload, $signature, $secret ) {
		// Remove 'sha256=' prefix
		if ( strpos( $signature, 'sha256=' ) === 0 ) {
			$signature = substr( $signature, 7 );
		}

		$expected = hash_hmac( 'sha256', $payload, $secret );

		return hash_equals( $expected, $signature );
	}

	/**
	 * Verify Shopify/WooCommerce-style signature
	 * Format: Base64 encoded HMAC-SHA256
	 *
	 * @param string $payload   Request body
	 * @param string $signature Signature header
	 * @param string $secret    Secret key
	 * @return bool
	 */
	private function verify_shopify( $payload, $signature, $secret ) {
		$expected = base64_encode( hash_hmac( 'sha256', $payload, $secret, true ) );

		return hash_equals( $expected, $signature );
	}

	/**
	 * Verify Hubspot-style signature
	 * Format: sha256=<hex_signature>
	 * Concatenates: secret + body + timestamp
	 *
	 * @param string $payload   Request body
	 * @param string $signature Signature header
	 * @param string $secret    Secret key
	 * @param array  $context   Must contain 'timestamp' or 'request_timestamp' header
	 * @return bool
	 */
	private function verify_hubspot( $payload, $signature, $secret, $context ) {
		// Remove 'sha256=' prefix
		if ( strpos( $signature, 'sha256=' ) === 0 ) {
			$signature = substr( $signature, 7 );
		}

		// Get timestamp from context (X-HubSpot-Request-Timestamp header)
		$timestamp = $context['timestamp'] ?? $context['request_timestamp'] ?? '';

		if ( empty( $timestamp ) ) {
			// Fallback to GitHub-style if no timestamp
			return $this->verify_github( 'sha256=' . $signature, $signature, $secret );
		}

		// HubSpot concatenates: client_secret + http_uri + request_body
		// Simplified version: secret + body + timestamp
		$source_string = $secret . $payload . $timestamp;
		$expected      = hash( 'sha256', $source_string );

		// Verify timestamp is recent (within 5 minutes)
		if ( abs( time() - (int) $timestamp ) > 300 ) {
			return false;
		}

		return hash_equals( $expected, $signature );
	}

	/**
	 * Verify Twilio-style signature
	 * Creates signature from URL + sorted POST params
	 *
	 * @param string $signature Signature header
	 * @param string $secret    Auth token
	 * @param array  $context   Must contain 'url' and 'params'
	 * @return bool
	 */
	private function verify_twilio( $signature, $secret, $context ) {
		$url    = $context['url'] ?? '';
		$params = $context['params'] ?? array();

		if ( empty( $url ) || empty( $params ) ) {
			return false;
		}

		// Sort params by key
		ksort( $params );

		// Concatenate url with params
		$data = $url;
		foreach ( $params as $key => $value ) {
			$data .= $key . $value;
		}

		// Generate signature
		$expected = base64_encode( hash_hmac( 'sha1', $data, $secret, true ) );

		return hash_equals( $expected, $signature );
	}

	/**
	 * Verify Stripe-style signature
	 * Format: v1,t=<timestamp>,v1=<hex_signature>
	 *
	 * @param string $payload   Request body
	 * @param string $signature Signature header
	 * @param string $secret    Webhook secret
	 * @param array  $context   Additional context
	 * @return bool
	 */
	private function verify_stripe( $payload, $signature, $secret, $context ) {
		// Parse signature header
		$parts          = explode( ',', $signature );
		$timestamp      = null;
		$signature_hash = null;

		foreach ( $parts as $part ) {
			list($key, $value) = explode( '=', $part, 2 );
			if ( $key === 't' ) {
				$timestamp = $value;
			} elseif ( $key === 'v1' ) {
				$signature_hash = $value;
			}
		}

		if ( ! $timestamp || ! $signature_hash ) {
			return false;
		}

		// Check timestamp (within 5 minutes)
		if ( abs( time() - (int) $timestamp ) > 300 ) {
			return false;
		}

		// Create signed payload: timestamp.payload
		$signed_payload = $timestamp . '.' . $payload;
		$expected       = hash_hmac( 'sha256', $signed_payload, $secret );

		return hash_equals( $expected, $signature_hash );
	}

	/**
	 * Verify generic HMAC signature
	 * Tries multiple common formats
	 *
	 * @param string $payload   Request body
	 * @param string $signature Signature
	 * @param string $secret    Secret key
	 * @return bool
	 */
	private function verify_generic( $payload, $signature, $secret ) {
		// Try hex
		$hex = hash_hmac( 'sha256', $payload, $secret );
		if ( hash_equals( $hex, $signature ) ) {
			return true;
		}

		// Try base64
		$base64 = base64_encode( hash_hmac( 'sha256', $payload, $secret, true ) );
		if ( hash_equals( $base64, $signature ) ) {
			return true;
		}

		// Try with sha256= prefix
		if ( strpos( $signature, 'sha256=' ) === 0 ) {
			$sig_without_prefix = substr( $signature, 7 );
			if ( hash_equals( $hex, $sig_without_prefix ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Generate signature for testing
	 *
	 * @param string $payload Request body
	 * @param string $secret  Secret key
	 * @param string $method  Signature method
	 * @param array  $context Additional context
	 * @return string Generated signature
	 */
	public function generate( $payload, $secret, $method = 'github', $context = array() ) {
		switch ( $method ) {
			case 'github':
				return 'sha256=' . hash_hmac( 'sha256', $payload, $secret );

			case 'shopify':
			case 'woocommerce':
				return base64_encode( hash_hmac( 'sha256', $payload, $secret, true ) );

			case 'hubspot':
				$timestamp     = $context['timestamp'] ?? time();
				$source_string = $secret . $payload . $timestamp;
				return 'sha256=' . hash( 'sha256', $source_string );

			case 'twilio':
				$url    = $context['url'] ?? '';
				$params = $context['params'] ?? array();
				ksort( $params );
				$data = $url;
				foreach ( $params as $key => $value ) {
					$data .= $key . $value;
				}
				return base64_encode( hash_hmac( 'sha1', $data, $secret, true ) );

			case 'stripe':
				$timestamp      = $context['timestamp'] ?? time();
				$signed_payload = $timestamp . '.' . $payload;
				$signature_hash = hash_hmac( 'sha256', $signed_payload, $secret );
				return sprintf( 'v1,t=%d,v1=%s', $timestamp, $signature_hash );

			default:
				return hash_hmac( 'sha256', $payload, $secret );
		}
	}

	/**
	 * Get supported methods
	 *
	 * @return array
	 */
	public function get_supported_methods() {
		return array(
			'auto'    => __( 'Auto-detect', 'webhook-router' ),
			'github'  => __( 'GitHub (sha256=hex)', 'webhook-router' ),
			'shopify' => __( 'Shopify/WooCommerce (Base64)', 'webhook-router' ),
			'hubspot' => __( 'HubSpot (with timestamp)', 'webhook-router' ),
			'twilio'  => __( 'Twilio (URL + params)', 'webhook-router' ),
			'stripe'  => __( 'Stripe (versioned)', 'webhook-router' ),
			'generic' => __( 'Generic HMAC-SHA256', 'webhook-router' ),
		);
	}
}
