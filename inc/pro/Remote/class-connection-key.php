<?php
/**
 * Connection Key.
 *
 * Handles generation and validation of shareable connection codes for server/client communication.
 *
 * @package AnalogWP\CustomLibrary\Pro
 */

namespace AnalogWP\CustomLibrary\Pro\Remote;

use AnalogWP\CustomLibrary\Options;

defined( 'ABSPATH' ) || exit;

/**
 * Class Connection_Key.
 *
 * Generates and validates secure connection codes for remote library access.
 */
class Connection_Key {

	/**
	 * Connection code prefix.
	 */
	const CODE_PREFIX = 'awpl';

	/**
	 * Option keys for storing server credentials.
	 */
	const OPTION_API_KEY    = 'server_api_key';
	const OPTION_API_SECRET = 'server_api_secret';

	/**
	 * Singleton instance.
	 *
	 * @var Connection_Key|null
	 */
	private static $instance = null;

	/**
	 * Options instance.
	 *
	 * @var Options
	 */
	private $options;

	/**
	 * Get singleton instance.
	 *
	 * @return Connection_Key
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Private constructor.
	 */
	private function __construct() {
		$this->options = Options::get_instance();
	}

	/**
	 * Generate a new API key pair.
	 *
	 * @param bool $regenerate Whether to regenerate even if keys exist.
	 * @return array{api_key: string, api_secret: string} The generated key pair.
	 */
	public function generate_api_keys( $regenerate = false ) {
		$existing_key = $this->options->get( self::OPTION_API_KEY );

		if ( $existing_key && ! $regenerate ) {
			return array(
				'api_key'    => $existing_key,
				'api_secret' => $this->options->get( self::OPTION_API_SECRET ),
			);
		}

		// Generate new keys.
		$api_key    = 'sk_live_' . $this->generate_random_string( 16 );
		$api_secret = $this->generate_random_string( 32 );

		// Store the keys.
		$this->options->set( self::OPTION_API_KEY, $api_key );
		$this->options->set( self::OPTION_API_SECRET, $api_secret );

		/**
		 * Fires when new API keys are generated.
		 *
		 * @param string $api_key The new API key.
		 */
		do_action( 'analog_custom_library_api_keys_generated', $api_key );

		return array(
			'api_key'    => $api_key,
			'api_secret' => $api_secret,
		);
	}

	/**
	 * Get the current API key.
	 *
	 * @return string|false The API key or false if not set.
	 */
	public function get_api_key() {
		return $this->options->get( self::OPTION_API_KEY );
	}

	/**
	 * Get the current API secret.
	 *
	 * @return string|false The API secret or false if not set.
	 */
	public function get_api_secret() {
		return $this->options->get( self::OPTION_API_SECRET );
	}

	/**
	 * Generate a shareable connection code.
	 *
	 * Format: awpl_{site_id}_{api_key}_{signature}
	 *
	 * @return string The shareable connection code.
	 */
	public function generate_connection_code() {
		$keys = $this->generate_api_keys();

		$site_id   = Mode_Manager::get_instance()->get_site_id();
		$api_key   = $keys['api_key'];
		$signature = $this->generate_signature( $site_id, $api_key, $keys['api_secret'] );

		// Include server URL encoded in the code.
		$server_url_encoded = $this->encode_url( get_site_url() );

		return sprintf(
			'%s_%s_%s_%s_%s',
			self::CODE_PREFIX,
			$site_id,
			$api_key,
			$signature,
			$server_url_encoded
		);
	}

	/**
	 * Parse a connection code into its components.
	 *
	 * @param string $code The connection code to parse.
	 * @return array|WP_Error Parsed components or error.
	 */
	public function parse_connection_code( $code ) {
		$code = trim( $code );

		// Validate prefix.
		if ( 0 !== strpos( $code, self::CODE_PREFIX . '_' ) ) {
			return new \WP_Error(
				'invalid_code_format',
				__( 'Invalid connection code format. Code must start with "awpl_".', 'analogwp-library' )
			);
		}

		// Split the code.
		$parts = explode( '_', $code );

		// Expected: prefix, site_id, sk, live, key, signature, url.
		if ( count( $parts ) < 7 ) {
			return new \WP_Error(
				'invalid_code_format',
				__( 'Invalid connection code format. The code appears to be incomplete.', 'analogwp-library' )
			);
		}

		// Reconstruct api_key (sk_live_xxx).
		$api_key = $parts[2] . '_' . $parts[3] . '_' . $parts[4];

		// Get signature.
		$signature = $parts[5];

		// Get encoded URL (remaining parts joined).
		$url_parts   = array_slice( $parts, 6 );
		$encoded_url = implode( '_', $url_parts );
		$server_url  = $this->decode_url( $encoded_url );

		return array(
			'site_id'    => $parts[1],
			'api_key'    => $api_key,
			'signature'  => $signature,
			'server_url' => $server_url,
		);
	}

	/**
	 * Validate a connection code by contacting the server.
	 *
	 * @param string $code The connection code to validate.
	 * @return array|WP_Error Server info on success, error on failure.
	 */
	public function validate_connection_code( $code ) {
		$parsed = $this->parse_connection_code( $code );

		if ( is_wp_error( $parsed ) ) {
			return $parsed;
		}

		// Validate server URL.
		if ( empty( $parsed['server_url'] ) || ! filter_var( $parsed['server_url'], FILTER_VALIDATE_URL ) ) {
			return new \WP_Error(
				'invalid_server_url',
				__( 'The connection code contains an invalid server URL.', 'analogwp-library' )
			);
		}

		// Attempt handshake with server.
		$handshake_result = $this->perform_handshake( $parsed );

		if ( is_wp_error( $handshake_result ) ) {
			return $handshake_result;
		}

		return array_merge( $parsed, $handshake_result );
	}

	/**
	 * Perform handshake with remote server.
	 *
	 * @param array $connection Connection details.
	 * @return array|WP_Error Server info on success, error on failure.
	 */
	private function perform_handshake( $connection ) {
		$endpoint = trailingslashit( $connection['server_url'] ) . 'wp-json/agwp-library-server/v1/handshake';

		$timestamp = time();
		$body_data = array(
			'client_url'     => get_site_url(),
			'client_name'    => get_bloginfo( 'name' ),
			'plugin_version' => AGWP_LIBRARY_VERSION,
		);

		$body_json = wp_json_encode( $body_data );

		// Generate signature using the connection code's signature as shared secret.
		$string_to_sign = $connection['api_key'] . '|' . $timestamp . '|' . $body_json;
		$signature      = hash_hmac( 'sha256', $string_to_sign, $connection['signature'] );

		// Only allow HTTP in development environments.
		$allow_http = defined( 'AGWP_ALLOW_HTTP' ) && AGWP_ALLOW_HTTP
			&& ( ( defined( 'WP_DEBUG' ) && WP_DEBUG ) || 'local' === wp_get_environment_type() || 'development' === wp_get_environment_type() );

		$response = wp_remote_post(
			$endpoint,
			array(
				'timeout'   => 30,
				'sslverify' => ! $allow_http,
				'headers'   => array(
					'Content-Type'     => 'application/json',
					'X-AGWP-API-Key'   => $connection['api_key'],
					'X-AGWP-Timestamp' => $timestamp,
					'X-AGWP-Signature' => $signature,
					'X-AGWP-Site-ID'   => Mode_Manager::get_instance()->get_site_id(),
				),
				'body'      => $body_json,
			)
		);

		if ( is_wp_error( $response ) ) {
			return new \WP_Error(
				'connection_failed',
				sprintf(
					/* translators: %s: error message */
					__( 'Failed to connect to server: %s', 'analogwp-library' ),
					$response->get_error_message()
				)
			);
		}

		$status_code = wp_remote_retrieve_response_code( $response );
		$body        = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( 200 !== $status_code ) {
			// WordPress REST API error format.
			if ( isset( $body['message'] ) ) {
				$error_message = $body['message'];
			} elseif ( isset( $body['data']['message'] ) ) {
				$error_message = $body['data']['message'];
			} elseif ( isset( $body['error']['message'] ) ) {
				$error_message = $body['error']['message'];
			} else {
				$error_message = sprintf(
					/* translators: %d: HTTP status code */
					__( 'Server returned error status %d.', 'analogwp-library' ),
					$status_code
				);
			}
			return new \WP_Error(
				'handshake_failed',
				$error_message
			);
		}

		if ( empty( $body['success'] ) || empty( $body['data'] ) ) {
			return new \WP_Error(
				'invalid_response',
				__( 'Invalid response from server.', 'analogwp-library' )
			);
		}

		return $body['data'];
	}

	/**
	 * Generate a signature for connection code.
	 *
	 * @param string $site_id    Site identifier.
	 * @param string $api_key    API key.
	 * @param string $api_secret API secret.
	 * @return string 16-character signature.
	 */
	private function generate_signature( $site_id, $api_key, $api_secret ) {
		$data = $site_id . '|' . $api_key;
		return substr( hash_hmac( 'sha256', $data, $api_secret ), 0, 16 );
	}

	/**
	 * Generate a request signature for API calls.
	 *
	 * @param string $api_key   API key.
	 * @param int    $timestamp Unix timestamp.
	 * @param string $body      Request body.
	 * @return string Full HMAC signature.
	 */
	public function generate_request_signature( $api_key, $timestamp, $body = '' ) {
		$api_secret = $this->get_api_secret();

		// For client-side, we don't have the secret, so we use the connection's stored secret.
		// This method is primarily used server-side for validation.
		$string_to_sign = $api_key . '|' . $timestamp . '|' . $body;

		return hash_hmac( 'sha256', $string_to_sign, $api_secret ?: 'client' );
	}

	/**
	 * Validate a request signature.
	 *
	 * @param string $api_key           API key from request.
	 * @param int    $timestamp         Timestamp from request.
	 * @param string $body              Request body.
	 * @param string $provided_signature Signature from request.
	 * @return bool True if valid.
	 */
	public function validate_request_signature( $api_key, $timestamp, $body, $provided_signature ) {
		$expected_signature = $this->generate_request_signature( $api_key, $timestamp, $body );
		return hash_equals( $expected_signature, $provided_signature );
	}

	/**
	 * Generate a random alphanumeric string.
	 *
	 * @param int $length Length of the string.
	 * @return string Random string.
	 */
	private function generate_random_string( $length = 16 ) {
		return wp_generate_password( $length, false, false );
	}

	/**
	 * Encode URL for inclusion in connection code.
	 *
	 * @param string $url URL to encode.
	 * @return string Encoded URL.
	 */
	private function encode_url( $url ) {
		// Remove protocol and encode.
		$url = preg_replace( '#^https?://#', '', $url );
		$url = rtrim( $url, '/' );
		// Replace special chars with safe alternatives.
		$url = str_replace( array( '.', '/', ':' ), array( '-dot-', '-sl-', '-co-' ), $url );
		return $url;
	}

	/**
	 * Decode URL from connection code.
	 *
	 * @param string $encoded Encoded URL.
	 * @return string Decoded URL.
	 */
	private function decode_url( $encoded ) {
		$url = str_replace( array( '-dot-', '-sl-', '-co-' ), array( '.', '/', ':' ), $encoded );
		// Add https by default.
		if ( 0 !== strpos( $url, 'http' ) ) {
			$url = 'https://' . $url;
		}
		return $url;
	}

	/**
	 * Revoke all API keys and generate new ones.
	 *
	 * @return array The new key pair.
	 */
	public function revoke_and_regenerate() {
		/**
		 * Fires before API keys are revoked.
		 *
		 * @param string $old_key The old API key being revoked.
		 */
		do_action( 'analog_custom_library_before_revoke_keys', $this->get_api_key() );

		return $this->generate_api_keys( true );
	}
}
