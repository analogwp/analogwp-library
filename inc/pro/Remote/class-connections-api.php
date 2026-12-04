<?php
/**
 * Connections REST API.
 *
 * REST API endpoints for managing connections.
 *
 * @package AnalogWP\CustomLibrary\Pro
 */

namespace AnalogWP\CustomLibrary\Pro\Remote;

use AnalogWP\CustomLibrary\Pro\Core\Data\Connections_DB;
use AnalogWP\CustomLibrary\Pro\Remote\Connection_Key;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

defined( 'ABSPATH' ) || exit;

/**
 * Connections API class.
 */
class Connections_API {

	/**
	 * API namespace.
	 */
	const NAMESPACE = 'agwp-library-pro/v1';

	/**
	 * Connections DB instance.
	 *
	 * @var Connections_DB
	 */
	private $connections_db;

	/**
	 * Mode Manager instance.
	 *
	 * @var Mode_Manager
	 */
	private $mode_manager;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->connections_db = new Connections_DB();
		$this->mode_manager   = Mode_Manager::get_instance();
	}

	/**
	 * Register REST API routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		// Get connections based on current mode.
		register_rest_route(
			self::NAMESPACE,
			'/connections',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_connections' ),
				'permission_callback' => array( $this, 'check_permissions' ),
			)
		);

		// Get connected clients (Server mode).
		register_rest_route(
			self::NAMESPACE,
			'/connections/clients',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_clients' ),
				'permission_callback' => array( $this, 'check_permissions' ),
			)
		);

		// Get connected servers (Client mode).
		register_rest_route(
			self::NAMESPACE,
			'/connections/servers',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_servers' ),
				'permission_callback' => array( $this, 'check_permissions' ),
			)
		);

		// Get connection stats.
		register_rest_route(
			self::NAMESPACE,
			'/connections/stats',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_stats' ),
				'permission_callback' => array( $this, 'check_permissions' ),
			)
		);

		// Add a server connection (Client mode only).
		register_rest_route(
			self::NAMESPACE,
			'/connections/add',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'add_connection' ),
				'permission_callback' => array( $this, 'check_permissions' ),
				'args'                => array(
					'connection_name' => array(
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
						'default'           => '',
					),
					'connection_code' => array(
						'type'              => 'string',
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
						'validate_callback' => function ( $value ) {
							return ! empty( trim( $value ) );
						},
					),
				),
			)
		);

		// Remove a connection (Client mode only).
		register_rest_route(
			self::NAMESPACE,
			'/connections/(?P<id>[\d]+)',
			array(
				'methods'             => WP_REST_Server::DELETABLE,
				'callback'            => array( $this, 'delete_connection' ),
				'permission_callback' => array( $this, 'check_permissions' ),
				'args'                => array(
					'id' => array(
						'type'              => 'integer',
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);

		// Sync a connection (Client mode only).
		register_rest_route(
			self::NAMESPACE,
			'/connections/(?P<id>[\d]+)/sync',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'sync_connection' ),
				'permission_callback' => array( $this, 'check_permissions' ),
				'args'                => array(
					'id' => array(
						'type'              => 'integer',
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);

		// Get revoked clients (Server mode only).
		register_rest_route(
			self::NAMESPACE,
			'/connections/revoked',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_revoked_clients' ),
				'permission_callback' => array( $this, 'check_permissions' ),
			)
		);

		// Unblock/reinstate a revoked connection (Server mode only).
		register_rest_route(
			self::NAMESPACE,
			'/connections/(?P<id>[\d]+)/unblock',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'unblock_connection' ),
				'permission_callback' => array( $this, 'check_permissions' ),
				'args'                => array(
					'id' => array(
						'type'              => 'integer',
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);
	}

	/**
	 * Check if user has permissions.
	 *
	 * @return bool|WP_Error
	 */
	public function check_permissions() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return new WP_Error(
				'rest_forbidden',
				__( 'You do not have permission to access this resource.', 'analogwp-library' ),
				array( 'status' => 403 )
			);
		}
		return true;
	}

	/**
	 * Get connections based on current mode.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public function get_connections( WP_REST_Request $request ) {
		$mode = $this->mode_manager->get_mode();

		$data = array(
			'mode'        => $mode,
			'connections' => array(),
		);

		if ( $this->mode_manager->is_server() ) {
			$data['connections'] = $this->format_clients( $this->connections_db->get_active_clients() );
			$data['revoked']     = $this->format_clients( $this->connections_db->get_revoked_clients() );
			$data['type']        = 'clients';
		} elseif ( $this->mode_manager->is_client() ) {
			$data['connections'] = $this->format_servers( $this->connections_db->get_active_servers() );
			$data['type']        = 'servers';
		}

		return new WP_REST_Response( $data, 200 );
	}

	/**
	 * Get connected clients (Server mode).
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_clients( WP_REST_Request $request ) {
		if ( ! $this->mode_manager->is_server() ) {
			return new WP_Error(
				'invalid_mode',
				__( 'This endpoint is only available in Server mode.', 'analogwp-library' ),
				array( 'status' => 400 )
			);
		}

		$clients = $this->connections_db->get_active_clients();

		return new WP_REST_Response(
			array(
				'clients' => $this->format_clients( $clients ),
				'total'   => count( $clients ),
			),
			200
		);
	}

	/**
	 * Get connected servers (Client mode).
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_servers( WP_REST_Request $request ) {
		if ( ! $this->mode_manager->is_client() ) {
			return new WP_Error(
				'invalid_mode',
				__( 'This endpoint is only available in Client mode.', 'analogwp-library' ),
				array( 'status' => 400 )
			);
		}

		$servers = $this->connections_db->get_active_servers();

		return new WP_REST_Response(
			array(
				'servers' => $this->format_servers( $servers ),
				'total'   => count( $servers ),
			),
			200
		);
	}

	/**
	 * Get revoked clients (Server mode only).
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_revoked_clients( WP_REST_Request $request ) {
		if ( ! $this->mode_manager->is_server() ) {
			return new WP_Error(
				'invalid_mode',
				__( 'This endpoint is only available in Server mode.', 'analogwp-library' ),
				array( 'status' => 400 )
			);
		}

		$revoked = $this->connections_db->get_revoked_clients();

		return new WP_REST_Response(
			array(
				'revoked' => $this->format_clients( $revoked ),
				'total'   => count( $revoked ),
			),
			200
		);
	}

	/**
	 * Unblock/reinstate a revoked connection (Server mode only).
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function unblock_connection( WP_REST_Request $request ) {
		if ( ! $this->mode_manager->is_server() ) {
			return new WP_Error(
				'invalid_mode',
				__( 'This endpoint is only available in Server mode.', 'analogwp-library' ),
				array( 'status' => 400 )
			);
		}

		$id = $request->get_param( 'id' );

		$result = $this->connections_db->reinstate_connection( $id );

		if ( ! $result ) {
			return new WP_Error(
				'unblock_failed',
				__( 'Failed to unblock the connection.', 'analogwp-library' ),
				array( 'status' => 500 )
			);
		}

		/**
		 * Fires after a client connection is reinstated.
		 *
		 * @param int $id Connection ID.
		 */
		do_action( 'analog_custom_library_client_reinstated', $id );

		return new WP_REST_Response(
			array(
				'success' => true,
				'message' => __( 'Connection has been unblocked successfully.', 'analogwp-library' ),
			),
			200
		);
	}

	/**
	 * Get connection stats.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public function get_stats( WP_REST_Request $request ) {
		$mode = $this->mode_manager->get_mode();

		$stats = array(
			'mode'              => $mode,
			'total_connections' => 0,
			'active_count'      => 0,
			'last_activity'     => null,
		);

		if ( $this->mode_manager->is_server() ) {
			$clients                    = $this->connections_db->get_active_clients();
			$stats['total_connections'] = count( $clients );
			$stats['active_count']      = count( $clients );
			$stats['type']              = 'clients';

			if ( ! empty( $clients ) ) {
				$stats['last_activity'] = $clients[0]->last_sync;
			}
		} elseif ( $this->mode_manager->is_client() ) {
			$servers                    = $this->connections_db->get_active_servers();
			$stats['total_connections'] = count( $servers );
			$stats['active_count']      = count( $servers );
			$stats['type']              = 'servers';

			if ( ! empty( $servers ) ) {
				$stats['last_activity'] = $servers[0]->last_sync;
			}
		}

		return new WP_REST_Response( $stats, 200 );
	}

	/**
	 * Add a new server connection (Client mode only).
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function add_connection( WP_REST_Request $request ) {
		// Verify we're in client mode.
		if ( ! $this->mode_manager->is_client() ) {
			return new WP_Error(
				'invalid_mode',
				__( 'Adding connections is only available in Client mode.', 'analogwp-library' ),
				array( 'status' => 400 )
			);
		}

		$connection_name = $request->get_param( 'connection_name' );
		$connection_code = $request->get_param( 'connection_code' );

		if ( empty( $connection_code ) ) {
			return new WP_Error(
				'missing_code',
				__( 'Connection code is required.', 'analogwp-library' ),
				array( 'status' => 400 )
			);
		}

		// Validate the connection code against the remote server.
		$connection_key = Connection_Key::get_instance();
		$result         = $connection_key->validate_connection_code( $connection_code );

		if ( is_wp_error( $result ) ) {
			return new WP_Error(
				'invalid_code',
				$result->get_error_message(),
				array( 'status' => 400 )
			);
		}

		// Check if connection already exists.
		$existing = $this->connections_db->connection_exists( $result['site_id'], 'client', $result['server_url'] );

		if ( $existing ) {
			// If existing connection has error status, update it instead of rejecting.
			if ( 'error' === $existing->status || empty( $existing->api_secret ) ) {
				$this->connections_db->update_connection(
					$existing->id,
					array(
						'connection_name' => $connection_name ?: $existing->connection_name,
						'api_key'         => $result['api_key'],
						'api_secret'      => $result['signature'],
						'template_count'  => $result['template_count'] ?? 0,
						'last_sync'       => current_time( 'mysql' ),
						'status'          => 'active',
						'error_message'   => null,
					)
				);

				// Get the updated connection.
				$servers = $this->connections_db->get_active_servers();

				return new WP_REST_Response(
					array(
						'success'     => true,
						'message'     => __( 'Connection restored successfully!', 'analogwp-library' ),
						'connection'  => $this->format_servers( array( $existing ) )[0] ?? null,
						'connections' => $this->format_servers( $servers ),
					),
					200
				);
			}

			return new WP_Error(
				'duplicate_connection',
				__( 'You are already connected to this server.', 'analogwp-library' ),
				array( 'status' => 400 )
			);
		}

		// Add the connection.
		$connection_id = $this->connections_db->add_connection(
			array(
				'mode'            => 'client',
				'connection_name' => $connection_name ?: $result['server_name'] ?? __( 'Remote Library', 'analogwp-library' ),
				'site_id'         => $result['site_id'],
				'server_url'      => $result['server_url'],
				'api_key'         => $result['api_key'],
				'api_secret'      => $result['signature'],
				'template_count'  => $result['template_count'] ?? 0,
				'last_sync'       => current_time( 'mysql' ),
				'status'          => 'active',
			)
		);

		if ( ! $connection_id ) {
			return new WP_Error(
				'save_failed',
				__( 'Failed to save connection.', 'analogwp-library' ),
				array( 'status' => 500 )
			);
		}

		// Get updated connections list.
		$servers = $this->connections_db->get_active_servers();

		return new WP_REST_Response(
			array(
				'success'       => true,
				'message'       => __( 'Successfully connected to server!', 'analogwp-library' ),
				'connectionId'  => $connection_id,
				'templateCount' => $result['template_count'] ?? 0,
				'connections'   => $this->format_servers( $servers ),
			),
			201
		);
	}

	/**
	 * Delete a connection.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function delete_connection( WP_REST_Request $request ) {
		$connection_id = $request->get_param( 'id' );

		if ( ! $connection_id ) {
			return new WP_Error(
				'invalid_id',
				__( 'Invalid connection ID.', 'analogwp-library' ),
				array( 'status' => 400 )
			);
		}

		// Verify the connection belongs to the current mode.
		$connection = $this->connections_db->get_connection( $connection_id );

		if ( ! $connection ) {
			return new WP_Error(
				'not_found',
				__( 'Connection not found.', 'analogwp-library' ),
				array( 'status' => 404 )
			);
		}

		// Only allow deleting connections that match the current mode.
		if ( $this->mode_manager->is_client() && 'client' !== $connection->mode ) {
			return new WP_Error(
				'permission_denied',
				__( 'You cannot delete this connection.', 'analogwp-library' ),
				array( 'status' => 403 )
			);
		}

		if ( $this->mode_manager->is_server() && 'server' !== $connection->mode ) {
			return new WP_Error(
				'permission_denied',
				__( 'You cannot delete this connection.', 'analogwp-library' ),
				array( 'status' => 403 )
			);
		}

		$result = $this->connections_db->delete_connection( $connection_id );

		if ( ! $result ) {
			return new WP_Error(
				'delete_failed',
				__( 'Failed to delete connection.', 'analogwp-library' ),
				array( 'status' => 500 )
			);
		}

		return new WP_REST_Response(
			array(
				'success' => true,
				'message' => __( 'Connection removed successfully.', 'analogwp-library' ),
			),
			200
		);
	}

	/**
	 * Sync a connection (refresh templates from server).
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function sync_connection( WP_REST_Request $request ) {
		if ( ! $this->mode_manager->is_client() ) {
			return new WP_Error(
				'invalid_mode',
				__( 'Syncing is only available in Client mode.', 'analogwp-library' ),
				array( 'status' => 400 )
			);
		}

		$connection_id = $request->get_param( 'id' );

		if ( ! $connection_id ) {
			return new WP_Error(
				'invalid_id',
				__( 'Invalid connection ID.', 'analogwp-library' ),
				array( 'status' => 400 )
			);
		}

		$connection = $this->connections_db->get_connection( $connection_id );

		if ( ! $connection || 'client' !== $connection->mode ) {
			return new WP_Error(
				'not_found',
				__( 'Connection not found.', 'analogwp-library' ),
				array( 'status' => 404 )
			);
		}

		// Perform the sync via Client Manager.
		$client_manager = Client\Client_Manager::get_instance();
		$sync_result    = $client_manager->sync_connection( $connection_id );

		if ( is_wp_error( $sync_result ) ) {
			return new WP_Error(
				'sync_failed',
				$sync_result->get_error_message(),
				array( 'status' => 500 )
			);
		}

		// Get the updated connection.
		$updated_connection = $this->connections_db->get_connection( $connection_id );

		return new WP_REST_Response(
			array(
				'success'       => true,
				'message'       => __( 'Connection synced successfully.', 'analogwp-library' ),
				'templateCount' => $updated_connection ? (int) $updated_connection->template_count : 0,
				'lastSync'      => $updated_connection ? $updated_connection->last_sync : null,
			),
			200
		);
	}

	/**
	 * Format clients data for API response.
	 *
	 * @param array $clients Raw clients data.
	 * @return array Formatted clients.
	 */
	private function format_clients( $clients ) {
		return array_map(
			function ( $client ) {
				return array(
					'id'            => (int) $client->id,
					'siteId'        => $client->site_id,
					'siteName'      => $client->connection_name ?: $this->extract_domain( $client->client_site_url ),
					'siteUrl'       => $client->client_site_url,
					'templateCount' => (int) $client->template_count,
					'lastSync'      => $client->last_sync,
					'lastSyncHuman' => $client->last_sync ? human_time_diff( strtotime( $client->last_sync ) ) . ' ' . __( 'ago', 'analogwp-library' ) : __( 'Never', 'analogwp-library' ),
					'status'        => $client->status,
					'createdAt'     => $client->created_at,
				);
			},
			$clients
		);
	}

	/**
	 * Format servers data for API response.
	 *
	 * @param array $servers Raw servers data.
	 * @return array Formatted servers.
	 */
	private function format_servers( $servers ) {
		return array_map(
			function ( $server ) {
				return array(
					'id'            => (int) $server->id,
					'siteId'        => $server->site_id,
					'name'          => $server->connection_name ?: $this->extract_domain( $server->server_url ),
					'serverUrl'     => $server->server_url,
					'templateCount' => (int) $server->template_count,
					'lastSync'      => $server->last_sync,
					'lastSyncHuman' => $server->last_sync ? human_time_diff( strtotime( $server->last_sync ) ) . ' ' . __( 'ago', 'analogwp-library' ) : __( 'Never', 'analogwp-library' ),
					'status'        => $server->status,
					'createdAt'     => $server->created_at,
				);
			},
			$servers
		);
	}

	/**
	 * Extract domain from URL.
	 *
	 * @param string $url URL to extract domain from.
	 * @return string Domain name.
	 */
	private function extract_domain( $url ) {
		if ( empty( $url ) ) {
			return __( 'Unknown', 'analogwp-library' );
		}

		$parsed = wp_parse_url( $url );
		return $parsed['host'] ?? $url;
	}
}
