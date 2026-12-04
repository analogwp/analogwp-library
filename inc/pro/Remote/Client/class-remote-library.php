<?php
/**
 * Remote Library.
 *
 * Handles API communication with remote library servers.
 *
 * @package AnalogWP\CustomLibrary\Pro
 */

namespace AnalogWP\CustomLibrary\Pro\Remote\Client;

use AnalogWP\CustomLibrary\Pro\Remote\Connection_Key;
use AnalogWP\CustomLibrary\Pro\Remote\Mode_Manager;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Class Remote_Library.
 *
 * API client for remote library servers.
 */
class Remote_Library {

	/**
	 * Template cache instance.
	 *
	 * @var Template_Cache
	 */
	private $cache;

	/**
	 * Connection Key instance.
	 *
	 * @var Connection_Key
	 */
	private $connection_key;

	/**
	 * Request timeout in seconds.
	 */
	const REQUEST_TIMEOUT = 30;

	/**
	 * Category tree from the last fetch_templates() call.
	 *
	 * Populated as a side-effect of fetch_templates() so callers can retrieve
	 * the server's hierarchical categories without changing the return type
	 * (which would break backward compatibility).
	 *
	 * @var array
	 */
	private $last_fetched_categories = array();

	/**
	 * Constructor.
	 *
	 * @param Template_Cache $cache Template cache instance.
	 */
	public function __construct( Template_Cache $cache ) {
		$this->cache          = $cache;
		$this->connection_key = Connection_Key::get_instance();
	}

	/**
	 * Test connection to a server using connection code.
	 *
	 * @param string $connection_code The connection code.
	 * @return array|WP_Error Server info on success, WP_Error on failure.
	 */
	public function test_connection( $connection_code ) {
		// Validate connection code.
		$parsed = $this->connection_key->parse_connection_code( $connection_code );

		if ( is_wp_error( $parsed ) ) {
			return $parsed;
		}

		// First, check health endpoint (no auth required).
		$health_url = trailingslashit( $parsed['server_url'] ) . 'wp-json/agwp-library-server/v1/health';

		// Only skip SSL in development environments.
		$skip_ssl = defined( 'AGWP_SKIP_SSL' ) && AGWP_SKIP_SSL
			&& ( ( defined( 'WP_DEBUG' ) && WP_DEBUG ) || 'local' === wp_get_environment_type() || 'development' === wp_get_environment_type() );

		$response = wp_remote_get(
			$health_url,
			array(
				'timeout'   => self::REQUEST_TIMEOUT,
				'sslverify' => ! $skip_ssl,
			)
		);

		if ( is_wp_error( $response ) ) {
			return new WP_Error(
				'connection_failed',
				sprintf(
					/* translators: %s: error message */
					__( 'Failed to connect to server: %s', 'analogwp-library' ),
					$response->get_error_message()
				)
			);
		}

		$status_code = wp_remote_retrieve_response_code( $response );

		if ( 200 !== $status_code ) {
			return new WP_Error(
				'server_error',
				sprintf(
					/* translators: %d: HTTP status code */
					__( 'Server returned status code %d.', 'analogwp-library' ),
					$status_code
				)
			);
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( ! isset( $body['success'] ) || ! $body['success'] ) {
			return new WP_Error(
				'invalid_response',
				__( 'Invalid response from server.', 'analogwp-library' )
			);
		}

		// Now perform handshake with authentication.
		$handshake = $this->perform_handshake( $parsed );

		if ( is_wp_error( $handshake ) ) {
			return $handshake;
		}

		return array_merge( $body['data'], $handshake );
	}

	/**
	 * Perform handshake with server.
	 *
	 * @param array $connection Connection data (site_id, server_url, api_key).
	 * @return array|WP_Error Handshake response on success, WP_Error on failure.
	 */
	private function perform_handshake( $connection ) {
		$endpoint = trailingslashit( $connection['server_url'] ) . 'wp-json/agwp-library-server/v1/handshake';

		$body = wp_json_encode(
			array(
				'client_url'     => get_site_url(),
				'client_name'    => get_bloginfo( 'name' ),
				'plugin_version' => AGWP_LIBRARY_VERSION,
			)
		);

		$response = $this->make_authenticated_request( $endpoint, 'POST', $body, $connection );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( ! isset( $data['success'] ) || ! $data['success'] ) {
			return new WP_Error(
				'handshake_failed',
				$data['message'] ?? __( 'Handshake failed.', 'analogwp-library' )
			);
		}

		return $data['data'];
	}

	/**
	 * Fetch templates from a server.
	 *
	 * @param object $connection Connection object from database.
	 * @param int    $page       Page number.
	 * @param int    $per_page   Results per page.
	 * @return array|WP_Error Templates on success, WP_Error on failure.
	 */
	public function fetch_templates( $connection, $page = 1, $per_page = 100 ) {
		$endpoint = add_query_arg(
			array(
				'page'     => $page,
				'per_page' => $per_page,
			),
			trailingslashit( $connection->server_url ) . 'wp-json/agwp-library-server/v1/templates'
		);

		$conn_data = array(
			'site_id'    => $connection->site_id,
			'server_url' => $connection->server_url,
			'api_key'    => $connection->api_key,
			'api_secret' => $connection->api_secret,
		);

		$response = $this->make_authenticated_request( $endpoint, 'GET', '', $conn_data );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( ! isset( $data['success'] ) || ! $data['success'] ) {
			return new WP_Error(
				'fetch_failed',
				$data['message'] ?? __( 'Failed to fetch templates.', 'analogwp-library' )
			);
		}

		$templates = $data['data']['templates'] ?? array();

		// Capture the hierarchical category tree sent by the server (if present).
		// Only store on the first page to avoid overwriting with paginated requests.
		if ( 1 === $page && isset( $data['data']['categoryTree'] ) ) {
			$this->last_fetched_categories = $data['data']['categoryTree'];
		}

		// If there are more pages, fetch them.
		$pagination = $data['data']['pagination'] ?? array();

		if ( isset( $pagination['total_pages'] ) && $pagination['total_pages'] > $page ) {
			$more = $this->fetch_templates( $connection, $page + 1, $per_page );

			if ( ! is_wp_error( $more ) ) {
				$templates = array_merge( $templates, $more );
			}
		}

		return $templates;
	}

	/**
	 * Fetch a single template from server.
	 *
	 * @param object $connection  Connection object from database.
	 * @param int    $template_id Remote template ID.
	 * @return array|WP_Error Template data on success, WP_Error on failure.
	 */
	public function fetch_template( $connection, $template_id ) {
		$endpoint = trailingslashit( $connection->server_url ) . 'wp-json/agwp-library-server/v1/template/' . $template_id;

		$conn_data = array(
			'site_id'    => $connection->site_id,
			'server_url' => $connection->server_url,
			'api_key'    => $connection->api_key,
			'api_secret' => $connection->api_secret,
		);

		$response = $this->make_authenticated_request( $endpoint, 'GET', '', $conn_data );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( ! isset( $data['success'] ) || ! $data['success'] ) {
			return new WP_Error(
				'template_not_found',
				$data['message'] ?? __( 'Template not found.', 'analogwp-library' )
			);
		}

		return $data['data'];
	}

	/**
	 * Get the category tree captured during the last fetch_templates() call.
	 *
	 * @return array Array of { id, name, slug, parent } entries, or empty array.
	 */
	public function get_last_fetched_categories() {
		return $this->last_fetched_categories;
	}

	/**
	 * Make an authenticated request to the server.
	 *
	 * @param string $endpoint   Full URL endpoint.
	 * @param string $method     HTTP method (GET, POST).
	 * @param string $body       Request body (for POST).
	 * @param array  $connection Connection data.
	 * @return array|WP_Error Response array on success, WP_Error on failure.
	 */
	private function make_authenticated_request( $endpoint, $method, $body, $connection ) {
		$timestamp = time();
		$site_id   = Mode_Manager::get_instance()->get_site_id();

		// Generate signature.
		$api_secret = $this->get_api_secret_from_connection( $connection );
		$signature  = $this->generate_signature( $connection['api_key'], $timestamp, $body, $api_secret );

		$headers = array(
			'Content-Type'     => 'application/json',
			'X-AGWP-API-Key'   => $connection['api_key'],
			'X-AGWP-Timestamp' => $timestamp,
			'X-AGWP-Signature' => $signature,
			'X-AGWP-Site-ID'   => $site_id,
		);

		// Only skip SSL in development environments.
		$skip_ssl = defined( 'AGWP_SKIP_SSL' ) && AGWP_SKIP_SSL
			&& ( ( defined( 'WP_DEBUG' ) && WP_DEBUG ) || 'local' === wp_get_environment_type() || 'development' === wp_get_environment_type() );

		$args = array(
			'method'    => $method,
			'timeout'   => self::REQUEST_TIMEOUT,
			'headers'   => $headers,
			'sslverify' => ! $skip_ssl,
		);

		if ( 'POST' === $method && ! empty( $body ) ) {
			$args['body'] = $body;
		}

		$response = wp_remote_request( $endpoint, $args );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$status_code = wp_remote_retrieve_response_code( $response );

		if ( $status_code >= 400 ) {
			$body = json_decode( wp_remote_retrieve_body( $response ), true );
			return new WP_Error(
				'request_failed',
				$body['message'] ?? sprintf(
					/* translators: %d: HTTP status code */
					__( 'Request failed with status %d.', 'analogwp-library' ),
					$status_code
				),
				array( 'status' => $status_code )
			);
		}

		return $response;
	}

	/**
	 * Get API secret from connection data.
	 *
	 * The secret is the signature from the original connection code.
	 *
	 * @param array $connection Connection data.
	 * @return string
	 */
	private function get_api_secret_from_connection( $connection ) {
		// Use the api_secret field which stores the connection code signature.
		return $connection['api_secret'] ?? '';
	}

	/**
	 * Generate request signature.
	 *
	 * @param string $api_key   API key.
	 * @param int    $timestamp Request timestamp.
	 * @param string $body      Request body.
	 * @param string $secret    Shared secret.
	 * @return string
	 */
	private function generate_signature( $api_key, $timestamp, $body, $secret ) {
		$string_to_sign = $api_key . '|' . $timestamp . '|' . $body;
		return hash_hmac( 'sha256', $string_to_sign, $secret );
	}
}
