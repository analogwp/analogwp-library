<?php
/**
 * Server Authentication.
 *
 * Handles authentication for incoming API requests.
 *
 * @package AnalogWP\CustomLibrary\Pro
 */

namespace AnalogWP\CustomLibrary\Pro\Remote\Server;

use AnalogWP\CustomLibrary\Pro\Remote\Connection_Key;
use AnalogWP\CustomLibrary\Pro\Remote\Mode_Manager;
use AnalogWP\CustomLibrary\Pro\Core\Data\Connections_DB;
use WP_Error;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * Class Server_Auth.
 *
 * Authentication middleware for server API endpoints.
 */
class Server_Auth {

	/**
	 * Timestamp tolerance in seconds.
	 */
	const TIMESTAMP_TOLERANCE = 300; // 5 minutes.

	/**
	 * Connection Key instance.
	 *
	 * @var Connection_Key
	 */
	private $connection_key;

	/**
	 * Connections DB instance.
	 *
	 * @var Connections_DB
	 */
	private $connections_db;

	/**
	 * Rate limiter data.
	 *
	 * @var array
	 */
	private $rate_limits = array(
		'handshake'    => array(
			'limit'  => 10,
			'window' => 3600,
		),
		'templates'    => array(
			'limit'  => 100,
			'window' => 3600,
		),
		'template_get' => array(
			'limit'  => 200,
			'window' => 3600,
		),
	);

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->connection_key = Connection_Key::get_instance();
		$this->connections_db = new Connections_DB();
	}

	/**
	 * Authenticate an incoming request.
	 *
	 * @param WP_REST_Request $request The request object.
	 * @return true|WP_Error True if authenticated, WP_Error otherwise.
	 */
	public function authenticate( WP_REST_Request $request ) {
		// Get headers.
		$api_key   = $request->get_header( 'X-AGWP-API-Key' );
		$timestamp = $request->get_header( 'X-AGWP-Timestamp' );
		$signature = $request->get_header( 'X-AGWP-Signature' );
		$site_id   = $request->get_header( 'X-AGWP-Site-ID' );

		// Check required headers.
		if ( empty( $api_key ) ) {
			return new WP_Error(
				'missing_api_key',
				__( 'API key is required.', 'analogwp-library' ),
				array( 'status' => 401 )
			);
		}

		if ( empty( $timestamp ) ) {
			return new WP_Error(
				'missing_timestamp',
				__( 'Request timestamp is required.', 'analogwp-library' ),
				array( 'status' => 401 )
			);
		}

		if ( empty( $signature ) ) {
			return new WP_Error(
				'missing_signature',
				__( 'Request signature is required.', 'analogwp-library' ),
				array( 'status' => 401 )
			);
		}

		// Validate API key.
		$stored_api_key = $this->connection_key->get_api_key();
		if ( $api_key !== $stored_api_key ) {
			return new WP_Error(
				'invalid_api_key',
				__( 'The API key provided is invalid.', 'analogwp-library' ),
				array( 'status' => 401 )
			);
		}

		// Validate timestamp.
		$timestamp_valid = $this->validate_timestamp( $timestamp );
		if ( is_wp_error( $timestamp_valid ) ) {
			return $timestamp_valid;
		}

		// Validate signature (skip in dev mode only when WP_DEBUG is also enabled).
		$skip_signature = defined( 'AGWP_SKIP_SIGNATURE' ) && AGWP_SKIP_SIGNATURE
			&& ( ( defined( 'WP_DEBUG' ) && WP_DEBUG ) || 'local' === wp_get_environment_type() || 'development' === wp_get_environment_type() );

		if ( ! $skip_signature ) {
			$body = $request->get_body();

			// The shared secret is the connection code signature.
			// This is generated from: site_id|api_key using api_secret.
			// The client has this from the connection code, and the server can regenerate it.
			$api_secret         = $this->connection_key->get_api_secret();
			$server_site_id     = Mode_Manager::get_instance()->get_site_id();
			$shared_secret_data = $server_site_id . '|' . $api_key;
			$shared_secret      = substr( hash_hmac( 'sha256', $shared_secret_data, $api_secret ), 0, 16 );

			// Now validate the request signature using this shared secret.
			$string_to_sign = $api_key . '|' . $timestamp . '|' . $body;
			$expected_sig   = hash_hmac( 'sha256', $string_to_sign, $shared_secret );

			if ( ! hash_equals( $expected_sig, $signature ) ) {
				return new WP_Error(
					'invalid_signature',
					__( 'Request signature is invalid.', 'analogwp-library' ),
					array( 'status' => 401 )
				);
			}
		}

		return true;
	}

	/**
	 * Validate request timestamp.
	 *
	 * @param int|string $timestamp Unix timestamp.
	 * @return true|WP_Error
	 */
	private function validate_timestamp( $timestamp ) {
		$request_time = intval( $timestamp );
		$current_time = time();

		$tolerance = self::TIMESTAMP_TOLERANCE;

		// Extended tolerance for development (only when in dev environment).
		if ( defined( 'AGWP_EXTENDED_TIMESTAMP' ) && AGWP_EXTENDED_TIMESTAMP ) {
			if ( ( defined( 'WP_DEBUG' ) && WP_DEBUG ) || 'local' === wp_get_environment_type() || 'development' === wp_get_environment_type() ) {
				$tolerance = HOUR_IN_SECONDS;
			}
		}

		if ( abs( $current_time - $request_time ) > $tolerance ) {
			return new WP_Error(
				'expired_timestamp',
				__( 'Request timestamp is too old or too far in the future.', 'analogwp-library' ),
				array( 'status' => 401 )
			);
		}

		return true;
	}

	/**
	 * Check rate limit for an endpoint.
	 *
	 * @param string $client_id Client identifier.
	 * @param string $endpoint  Endpoint name.
	 * @return true|WP_Error
	 */
	public function check_rate_limit( $client_id, $endpoint ) {
		if ( ! isset( $this->rate_limits[ $endpoint ] ) ) {
			return true;
		}

		$limit  = $this->rate_limits[ $endpoint ]['limit'];
		$window = $this->rate_limits[ $endpoint ]['window'];

		$transient_key = 'agwp_rate_' . md5( $client_id . '_' . $endpoint );
		$current_count = get_transient( $transient_key );

		if ( false === $current_count ) {
			$current_count = 0;
		}

		if ( $current_count >= $limit ) {
			return new WP_Error(
				'rate_limit_exceeded',
				sprintf(
					/* translators: %d: rate limit */
					__( 'Rate limit exceeded. Maximum %d requests per hour.', 'analogwp-library' ),
					$limit
				),
				array(
					'status'                => 429,
					'X-RateLimit-Limit'     => $limit,
					'X-RateLimit-Remaining' => 0,
				)
			);
		}

		// Increment counter.
		set_transient( $transient_key, $current_count + 1, $window );

		return true;
	}

	/**
	 * Get rate limit headers for response.
	 *
	 * @param string $client_id Client identifier.
	 * @param string $endpoint  Endpoint name.
	 * @return array
	 */
	public function get_rate_limit_headers( $client_id, $endpoint ) {
		if ( ! isset( $this->rate_limits[ $endpoint ] ) ) {
			return array();
		}

		$limit         = $this->rate_limits[ $endpoint ]['limit'];
		$window        = $this->rate_limits[ $endpoint ]['window'];
		$transient_key = 'agwp_rate_' . md5( $client_id . '_' . $endpoint );
		$current_count = get_transient( $transient_key ) ?: 0;

		return array(
			'X-RateLimit-Limit'     => $limit,
			'X-RateLimit-Remaining' => max( 0, $limit - $current_count ),
			'X-RateLimit-Reset'     => time() + $window,
		);
	}

	/**
	 * Register or update a client.
	 *
	 * @param string $site_id    Client site ID.
	 * @param string $site_url   Client site URL.
	 * @param string $site_name  Client site name.
	 * @return int|false Connection ID or false.
	 */
	public function register_client( $site_id, $site_url, $site_name = '' ) {
		$existing = $this->connections_db->get_by_site_id( $site_id, 'server' );

		if ( $existing ) {
			// Update existing.
			$this->connections_db->update_connection(
				$existing->id,
				array(
					'client_site_url' => $site_url,
					'connection_name' => $site_name ?: $existing->connection_name,
					'last_sync'       => current_time( 'mysql' ),
					'status'          => 'active',
					'updated_at'      => current_time( 'mysql' ),
				)
			);
			return $existing->id;
		}

		// Create new.
		return $this->connections_db->add_connection(
			array(
				'mode'            => 'server',
				'connection_name' => $site_name ?: __( 'Unknown Client', 'analogwp-library' ),
				'site_id'         => $site_id,
				'client_site_url' => $site_url,
				'api_key'         => $this->connection_key->get_api_key(),
				'last_sync'       => current_time( 'mysql' ),
				'status'          => 'active',
			)
		);
	}

	/**
	 * Check if a client is allowed (not revoked).
	 *
	 * @param string $site_id Client site ID.
	 * @return bool
	 */
	public function is_client_allowed( $site_id ) {
		$connection = $this->connections_db->get_by_site_id( $site_id, 'server' );

		if ( ! $connection ) {
			return true; // New client, allow by default.
		}

		return 'active' === $connection->status;
	}

	/**
	 * Get client information by site ID.
	 *
	 * @param string $site_id Client site ID.
	 * @return array Client info with 'url' and 'name' keys.
	 */
	public function get_client_info( $site_id ) {
		if ( empty( $site_id ) ) {
			return array(
				'url'  => null,
				'name' => null,
			);
		}

		$connection = $this->connections_db->get_by_site_id( $site_id, 'server' );

		if ( ! $connection ) {
			return array(
				'url'  => null,
				'name' => null,
			);
		}

		return array(
			'url'  => $connection->client_site_url ?? null,
			'name' => $connection->connection_name ?? null,
		);
	}
}
