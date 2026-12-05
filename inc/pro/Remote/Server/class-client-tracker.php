<?php
/**
 * Client Tracker.
 *
 * Tracks connected client sites and their activity.
 *
 * @package AnalogWP\CustomLibrary\Pro
 */

namespace AnalogWP\CustomLibrary\Pro\Remote\Server;

use AnalogWP\CustomLibrary\Pro\Core\Data\Connections_DB;

defined( 'ABSPATH' ) || exit;

/**
 * Class Client_Tracker.
 *
 * Tracks client site connections and sync activity.
 */
class Client_Tracker {

	/**
	 * Connections DB instance.
	 *
	 * @var Connections_DB
	 */
	private $connections_db;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->connections_db = new Connections_DB();
	}

	/**
	 * Log a sync event.
	 *
	 * @param string $site_id        Client site ID.
	 * @param int    $template_count Number of templates synced.
	 * @return void
	 */
	public function log_sync( $site_id, $template_count = 0 ) {
		if ( empty( $site_id ) ) {
			return;
		}

		$connection = $this->connections_db->get_by_site_id( $site_id, 'server' );

		if ( $connection ) {
			$this->connections_db->update_last_sync( $connection->id, $template_count );
		}
	}

	/**
	 * Get all connected clients.
	 *
	 * @return array
	 */
	public function get_clients() {
		return $this->connections_db->get_connections_by_mode( 'server' );
	}

	/**
	 * Get active clients only.
	 *
	 * @return array
	 */
	public function get_active_clients() {
		return $this->connections_db->get_active_clients();
	}

	/**
	 * Get client count.
	 *
	 * @param string $status Optional status filter.
	 * @return int
	 */
	public function get_client_count( $status = '' ) {
		return $this->connections_db->get_count( 'server', $status );
	}

	/**
	 * Revoke client access.
	 *
	 * @param int $connection_id Connection ID.
	 * @return bool
	 */
	public function revoke_client( $connection_id ) {
		$result = $this->connections_db->revoke_connection( $connection_id );

		if ( $result ) {
			/**
			 * Fires when a client is revoked.
			 *
			 * @param int $connection_id The revoked connection ID.
			 */
			do_action( 'analog_custom_library_client_revoked', $connection_id );
		}

		return $result;
	}

	/**
	 * Revoke all clients.
	 *
	 * @return int Number of clients revoked.
	 */
	public function revoke_all_clients() {
		$clients = $this->get_clients();
		$count   = 0;

		foreach ( $clients as $client ) {
			if ( $this->revoke_client( $client->id ) ) {
				++$count;
			}
		}

		return $count;
	}

	/**
	 * Get clients that haven't synced recently.
	 *
	 * @param int $days Number of days to consider inactive.
	 * @return array
	 */
	public function get_inactive_clients( $days = 30 ) {
		$clients  = $this->get_clients();
		$inactive = array();
		$cutoff   = strtotime( "-{$days} days" );

		foreach ( $clients as $client ) {
			$last_sync = strtotime( $client->last_sync ?? '1970-01-01' );
			if ( $last_sync < $cutoff ) {
				$inactive[] = $client;
			}
		}

		return $inactive;
	}

	/**
	 * Get client statistics.
	 *
	 * @return array
	 */
	public function get_stats() {
		$clients = $this->get_clients();

		$stats = array(
			'total'           => count( $clients ),
			'active'          => 0,
			'revoked'         => 0,
			'last_sync'       => null,
			'syncs_today'     => 0,
			'syncs_this_week' => 0,
		);

		$today_start = strtotime( 'today midnight' );
		$week_start  = strtotime( 'monday this week' );

		foreach ( $clients as $client ) {
			// Count by status.
			if ( 'active' === $client->status ) {
				++$stats['active'];
			} elseif ( 'revoked' === $client->status ) {
				++$stats['revoked'];
			}

			// Track last sync.
			if ( $client->last_sync ) {
				$sync_time = strtotime( $client->last_sync );

				if ( ! $stats['last_sync'] || $sync_time > strtotime( $stats['last_sync'] ) ) {
					$stats['last_sync'] = $client->last_sync;
				}

				if ( $sync_time >= $today_start ) {
					++$stats['syncs_today'];
				}

				if ( $sync_time >= $week_start ) {
					++$stats['syncs_this_week'];
				}
			}
		}

		return $stats;
	}

	/**
	 * Clean up old/inactive connections.
	 *
	 * @param int $days Delete connections inactive for this many days.
	 * @return int Number of connections deleted.
	 */
	public function cleanup_inactive( $days = 90 ) {
		$inactive = $this->get_inactive_clients( $days );
		$deleted  = 0;

		foreach ( $inactive as $client ) {
			if ( 'revoked' === $client->status ) {
				$this->connections_db->delete_connection( $client->id );
				++$deleted;
			}
		}

		return $deleted;
	}
}
