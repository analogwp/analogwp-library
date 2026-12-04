<?php
/**
 * Connections Database.
 *
 * Handles database operations for server/client connections.
 *
 * @package AnalogWP\CustomLibrary\Pro
 */

namespace AnalogWP\CustomLibrary\Pro\Core\Data;

use AnalogWP\CustomLibrary\Core\Data\Base_DB;

defined( 'ABSPATH' ) || exit;

/**
 * Class Connections_DB.
 *
 * Database handler for the connections table.
 */
class Connections_DB extends Base_DB {

	/**
	 * The name of the cache group.
	 *
	 * @var string
	 */
	public $cache_group = 'analog_custom_library_connections';

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct();

		global $wpdb;

		$this->table_name  = $wpdb->prefix . 'analog_custom_library_connections';
		$this->primary_key = 'id';
		$this->version     = '1.0';

		if ( ! $this->installed() ) {
			$this->create_table();
		}
	}

	/**
	 * Get table columns and formats.
	 *
	 * @return array
	 */
	public function get_columns() {
		return array(
			'id'              => '%d',
			'mode'            => '%s',
			'connection_name' => '%s',
			'site_id'         => '%s',
			'server_url'      => '%s',
			'api_key'         => '%s',
			'api_secret'      => '%s',
			'client_site_url' => '%s',
			'template_count'  => '%d',
			'last_sync'       => '%s',
			'status'          => '%s',
			'error_message'   => '%s',
			'settings'        => '%s',
			'created_at'      => '%s',
			'updated_at'      => '%s',
		);
	}

	/**
	 * Get default column values.
	 *
	 * @return array
	 */
	public function get_column_defaults() {
		return array(
			'mode'            => 'client',
			'connection_name' => null,
			'site_id'         => '',
			'server_url'      => null,
			'api_key'         => '',
			'api_secret'      => null,
			'client_site_url' => null,
			'template_count'  => 0,
			'last_sync'       => null,
			'status'          => 'active',
			'error_message'   => null,
			'settings'        => null,
			'created_at'      => gmdate( 'Y-m-d H:i:s' ),
			'updated_at'      => gmdate( 'Y-m-d H:i:s' ),
		);
	}

	/**
	 * Create the connections table.
	 *
	 * @return void
	 */
	public function create_table() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table_name      = esc_sql( $this->table_name );
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table_name} (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			mode varchar(20) NOT NULL,
			connection_name varchar(255) DEFAULT NULL,
			site_id varchar(64) NOT NULL,
			server_url varchar(500) DEFAULT NULL,
			api_key varchar(255) NOT NULL,
			api_secret varchar(255) DEFAULT NULL,
			client_site_url varchar(500) DEFAULT NULL,
			template_count int(11) DEFAULT 0,
			last_sync datetime DEFAULT NULL,
			status varchar(20) DEFAULT 'active',
			error_message text DEFAULT NULL,
			settings longtext DEFAULT NULL,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY mode_idx (mode),
			KEY status_idx (status),
			KEY site_id_idx (site_id)
		) {$charset_collate};";

		dbDelta( $sql );

		update_option( $this->table_name . '_db_version', $this->version );
	}

	/**
	 * Get all connections by mode.
	 *
	 * @param string $mode Either 'server' or 'client'.
	 * @return array
	 */
	public function get_connections_by_mode( $mode ) {
		global $wpdb;

		$cache_key     = "connections_mode_{$mode}";
		$cached_result = wp_cache_get( $cache_key, $this->cache_group );

		if ( false !== $cached_result ) {
			return $cached_result;
		}

		$table_name = esc_sql( $this->table_name );

		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table_name} WHERE mode = %s ORDER BY created_at DESC", // phpcs:ignore
				$mode
			)
		);

		wp_cache_set( $cache_key, $results, $this->cache_group, 3600 );

		return $results;
	}

	/**
	 * Get all active client connections (for server mode).
	 *
	 * @return array
	 */
	public function get_active_clients() {
		global $wpdb;

		$cache_key     = 'active_clients';
		$cached_result = wp_cache_get( $cache_key, $this->cache_group );

		if ( false !== $cached_result ) {
			return $cached_result;
		}

		$table_name = esc_sql( $this->table_name );

		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table_name} WHERE mode = %s AND status = %s ORDER BY last_sync DESC", // phpcs:ignore
				'server',
				'active'
			)
		);

		wp_cache_set( $cache_key, $results, $this->cache_group, 3600 );

		return $results;
	}

	/**
	 * Get all revoked client connections (for server mode).
	 *
	 * @return array
	 */
	public function get_revoked_clients() {
		global $wpdb;

		$cache_key     = 'revoked_clients';
		$cached_result = wp_cache_get( $cache_key, $this->cache_group );

		if ( false !== $cached_result ) {
			return $cached_result;
		}

		$table_name = esc_sql( $this->table_name );

		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table_name} WHERE mode = %s AND status = %s ORDER BY last_sync DESC", // phpcs:ignore
				'server',
				'revoked'
			)
		);

		wp_cache_set( $cache_key, $results, $this->cache_group, 3600 );

		return $results;
	}

	/**
	 * Reinstate a revoked connection (set status back to active).
	 *
	 * @param int $id Connection ID.
	 * @return bool True on success, false on failure.
	 */
	public function reinstate_connection( $id ) {
		global $wpdb;

		$table_name = esc_sql( $this->table_name );

		$result = $wpdb->update(
			$table_name,
			array( 'status' => 'active' ),
			array( 'id' => $id ),
			array( '%s' ),
			array( '%d' )
		);

		// Clear caches.
		wp_cache_delete( 'active_clients', $this->cache_group );
		wp_cache_delete( 'revoked_clients', $this->cache_group );

		return false !== $result;
	}

	/**
	 * Get all active server connections (for client mode).
	 *
	 * @return array
	 */
	public function get_active_servers() {
		global $wpdb;

		$table_name = esc_sql( $this->table_name );

		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table_name} WHERE mode = %s AND status = %s ORDER BY connection_name ASC", // phpcs:ignore
				'client',
				'active'
			)
		);

		return $results ?: array();
	}

	/**
	 * Get a single connection by ID.
	 *
	 * @param int $connection_id The connection ID.
	 * @return object|null Connection object or null if not found.
	 */
	public function get_connection( $connection_id ) {
		return $this->get( $connection_id );
	}

	/**
	 * Get connection by site ID.
	 *
	 * @param string $site_id The site identifier.
	 * @param string $mode    Optional. Filter by mode.
	 * @return object|null
	 */
	public function get_by_site_id( $site_id, $mode = '' ) {
		global $wpdb;

		$table_name = esc_sql( $this->table_name );

		if ( $mode ) {
			$result = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT * FROM {$table_name} WHERE site_id = %s AND mode = %s LIMIT 1", // phpcs:ignore
					$site_id,
					$mode
				)
			);
		} else {
			$result = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT * FROM {$table_name} WHERE site_id = %s LIMIT 1", // phpcs:ignore
					$site_id
				)
			);
		}

		return $result;
	}

	/**
	 * Get connection by API key.
	 *
	 * @param string $api_key The API key.
	 * @return object|null
	 */
	public function get_by_api_key( $api_key ) {
		global $wpdb;

		$table_name = esc_sql( $this->table_name );

		return $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$table_name} WHERE api_key = %s LIMIT 1", // phpcs:ignore
				$api_key
			)
		);
	}

	/**
	 * Update connection status.
	 *
	 * @param int    $connection_id Connection ID.
	 * @param string $status        New status.
	 * @param string $error_message Optional error message.
	 * @return bool
	 */
	public function update_status( $connection_id, $status, $error_message = null ) {
		$data = array(
			'status'     => $status,
			'updated_at' => current_time( 'mysql' ),
		);

		if ( null !== $error_message ) {
			$data['error_message'] = $error_message;
		}

		$result = $this->update_connection( $connection_id, $data );

		$this->clear_cache();

		return $result;
	}

	/**
	 * Update last sync time.
	 *
	 * @param int $connection_id    Connection ID.
	 * @param int $template_count   Optional template count.
	 * @return bool
	 */
	public function update_last_sync( $connection_id, $template_count = null ) {
		$data = array(
			'last_sync'  => current_time( 'mysql' ),
			'updated_at' => current_time( 'mysql' ),
			'status'     => 'active',
		);

		if ( null !== $template_count ) {
			$data['template_count'] = absint( $template_count );
		}

		return $this->update_connection( $connection_id, $data );
	}

	/**
	 * Add a new connection.
	 *
	 * @param array $data Connection data.
	 * @return int|false Insert ID on success, false on failure.
	 */
	public function add_connection( $data ) {
		$data['created_at'] = current_time( 'mysql' );
		$data['updated_at'] = current_time( 'mysql' );

		$result = $this->insert_connection( $data );

		$this->clear_cache();

		return $result;
	}

	/**
	 * Insert a connection record.
	 *
	 * @param array $data Connection data.
	 * @return int|false
	 */
	private function insert_connection( $data ) {
		global $wpdb;

		$data = wp_parse_args( $data, $this->get_column_defaults() );

		$column_formats = $this->get_columns();
		$data           = array_change_key_case( $data );
		$data           = array_intersect_key( $data, $column_formats );
		$data_keys      = array_keys( $data );
		$column_formats = array_merge( array_flip( $data_keys ), $column_formats );

		$result = $wpdb->insert( $this->table_name, $data, $column_formats ); // phpcs:ignore

		if ( $result ) {
			return $wpdb->insert_id;
		}

		return false;
	}

	/**
	 * Update a connection record.
	 *
	 * @param int   $connection_id Connection ID.
	 * @param array $data          Data to update.
	 * @return bool
	 */
	public function update_connection( $connection_id, $data ) {
		global $wpdb;

		$connection_id = absint( $connection_id );

		if ( empty( $connection_id ) ) {
			return false;
		}

		$column_formats = $this->get_columns();
		$data           = array_change_key_case( $data );
		$data           = array_intersect_key( $data, $column_formats );
		$data_keys      = array_keys( $data );
		$column_formats = array_merge( array_flip( $data_keys ), $column_formats );

		$result = $wpdb->update(
			$this->table_name,
			$data,
			array( $this->primary_key => $connection_id ),
			$column_formats
		); // phpcs:ignore

		$this->clear_cache();

		return false !== $result;
	}

	/**
	 * Delete a connection.
	 *
	 * @param int $connection_id Connection ID.
	 * @return bool
	 */
	public function delete_connection( $connection_id ) {
		global $wpdb;

		$connection_id = absint( $connection_id );

		if ( empty( $connection_id ) ) {
			return false;
		}

		$result = $wpdb->delete(
			$this->table_name,
			array( $this->primary_key => $connection_id ),
			array( '%d' )
		); // phpcs:ignore

		$this->clear_cache();

		return false !== $result;
	}

	/**
	 * Revoke a connection (set status to revoked).
	 *
	 * @param int $connection_id Connection ID.
	 * @return bool
	 */
	public function revoke_connection( $connection_id ) {
		return $this->update_status( $connection_id, 'revoked' );
	}

	/**
	 * Check if a connection exists.
	 *
	 * @param string $site_id    Site identifier.
	 * @param string $mode       Connection mode.
	 * @param string $server_url Optional server URL for client connections.
	 * @return object|null
	 */
	public function connection_exists( $site_id, $mode, $server_url = '' ) {
		global $wpdb;

		$table_name = esc_sql( $this->table_name );

		if ( 'client' === $mode && $server_url ) {
			return $wpdb->get_row(
				$wpdb->prepare(
					"SELECT * FROM {$table_name} WHERE site_id = %s AND mode = %s AND server_url = %s LIMIT 1", // phpcs:ignore
					$site_id,
					$mode,
					$server_url
				)
			);
		}

		return $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$table_name} WHERE site_id = %s AND mode = %s LIMIT 1", // phpcs:ignore
				$site_id,
				$mode
			)
		);
	}

	/**
	 * Clear all caches.
	 *
	 * @return void
	 */
	public function clear_cache() {
		$cache_keys = array(
			'connections_mode_server',
			'connections_mode_client',
			'active_clients',
			'active_servers',
		);

		foreach ( $cache_keys as $key ) {
			wp_cache_delete( $key, $this->cache_group );
		}
	}

	/**
	 * Clear the template cache.
	 *
	 * Override parent method as connections don't have template_id.
	 *
	 * @param int $template_id Not used.
	 * @return void
	 */
	public function clear_template_cache( $template_id ) {
		$this->clear_cache();
	}

	/**
	 * Get connection count by status.
	 *
	 * @param string $mode   Connection mode.
	 * @param string $status Connection status.
	 * @return int
	 */
	public function get_count( $mode = '', $status = '' ) {
		global $wpdb;

		$table_name = esc_sql( $this->table_name );
		$where      = array( '1=1' );
		$values     = array();

		if ( $mode ) {
			$where[]  = 'mode = %s';
			$values[] = $mode;
		}

		if ( $status ) {
			$where[]  = 'status = %s';
			$values[] = $status;
		}

		$where_clause = implode( ' AND ', $where );

		if ( empty( $values ) ) {
			return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table_name} WHERE {$where_clause}" ); // phpcs:ignore
		}

		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$table_name} WHERE {$where_clause}", // phpcs:ignore
				$values
			)
		);
	}
}
