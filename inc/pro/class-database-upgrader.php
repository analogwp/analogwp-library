<?php
/**
 * Class Database_Upgrader.
 *
 * Handles database migrations for the features that used to ship in
 * Custom Library Pro. The option names and schema version are the ones Pro
 * used, so sites that ran Pro do not repeat these migrations.
 *
 * @package AnalogWP\CustomLibrary\Pro
 */

namespace AnalogWP\CustomLibrary\Pro;

use AnalogWP\CustomLibrary\Pro\Core\Data\Connections_DB;
use AnalogWP\CustomLibrary\Pro\Analytics\Import_Tracker_DB;

/**
 * Class Database_Upgrader
 */
class Database_Upgrader {

	/**
	 * Schema version of the former Pro tables.
	 *
	 * @var string
	 */
	const VERSION = '2.6.0';

	/**
	 * The slug of database option.
	 *
	 * @var string
	 */
	const OPTION = 'analog_custom_library_pro_db_version';

	/**
	 * The slug of previous database option.
	 *
	 * @var string
	 */
	const PREVIOUS_OPTION = 'analog_custom_library_pro_previous_db_version';

	/**
	 * Track if any migration failed.
	 *
	 * @var bool
	 */
	private $has_failed_migration = false;

	/**
	 * Hooked into admin_init and walks through an array of upgrade methods.
	 *
	 * @return void
	 */
	public function init() {
		$routines = array(
			'1.0.0' => 'upgrade_1_0_0',
			'2.0.0' => 'upgrade_2_0_0',
			'2.6.0' => 'upgrade_2_6_0',
		);

		$version = get_option( self::OPTION, '0.0.0' );

		if ( version_compare( self::VERSION, $version, '=' ) ) {
			return;
		}

		array_walk( $routines, array( $this, 'run_upgrade_routine' ), $version );

		// Only update DB version if all migrations succeeded.
		if ( ! $this->has_failed_migration ) {
			$this->finish_up( $version );
		}
	}

	/**
	 * Runs the upgrade routine.
	 *
	 * @param string $routine The method to call.
	 * @param string $version The new version.
	 * @param string $current_version The current set version.
	 *
	 * @return void
	 */
	protected function run_upgrade_routine( $routine, $version, $current_version ) {
		if ( version_compare( $current_version, $version, '<' ) ) {
			$result = $this->$routine( $current_version );

			// Track failed migrations (false return means failure).
			if ( false === $result ) {
				$this->has_failed_migration = true;
			}
		}
	}

	/**
	 * Runs the needed cleanup after an update, setting the DB version to latest version, flushing caches etc.
	 *
	 * @param string $previous_version The previous version.
	 *
	 * @return void
	 */
	protected function finish_up( $previous_version ) {
		update_option( self::PREVIOUS_OPTION, $previous_version );
		update_option( self::OPTION, self::VERSION );
	}

	/**
	 * Create connections table for Remote Library (Server/Client mode).
	 *
	 * @return void
	 */
	protected function upgrade_1_0_0() {
		// Create connections table if it doesn't exist.
		$connections_db = new Connections_DB();

		if ( ! $connections_db->installed() ) {
			$connections_db->create_table();
		}
	}

	/**
	 * Create import logs table for Analytics (Reports).
	 *
	 * @return bool True on success, false on failure.
	 */
	protected function upgrade_2_0_0() {
		// Load the Import_Tracker_DB class if not already loaded.
		if ( ! class_exists( 'AnalogWP\CustomLibrary\Pro\Analytics\Import_Tracker_DB' ) ) {
			require_once AGWP_LIBRARY_PLUGIN_DIR . 'inc/pro/Analytics/class-import-tracker-db.php';
		}

		// Create import logs table if it doesn't exist.
		if ( Import_Tracker_DB::table_exists() ) {
			return true;
		}

		return Import_Tracker_DB::create_table();
	}

	/**
	 * Make sure both tables exist when the features move into Custom Library,
	 * including on sites whose Pro install recorded a version without them.
	 *
	 * @return bool True on success, false on failure.
	 */
	protected function upgrade_2_6_0() {
		$this->upgrade_1_0_0();

		return $this->upgrade_2_0_0();
	}
}
