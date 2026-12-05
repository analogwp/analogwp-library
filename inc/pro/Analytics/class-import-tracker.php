<?php
/**
 * Import Tracker Class.
 *
 * Handles tracking of template imports from both local and remote sources.
 *
 * @package AnalogWP\CustomLibrary\Pro
 */

namespace AnalogWP\CustomLibrary\Pro\Analytics;

defined( 'ABSPATH' ) || exit;

use AnalogWP\CustomLibrary\Options;
use AnalogWP\CustomLibrary\Pro\Settings\Tabs\Reports;

/**
 * Import Tracker class.
 */
class Import_Tracker {

	/**
	 * Singleton instance.
	 *
	 * @var Import_Tracker
	 */
	private static $instance = null;

	/**
	 * Database handler.
	 *
	 * @var Import_Tracker_DB
	 */
	private $db;

	/**
	 * Get singleton instance.
	 *
	 * @return Import_Tracker
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->db = new Import_Tracker_DB();
		$this->register_hooks();
		$this->schedule_cleanup();
	}

	/**
	 * Register action hooks for tracking imports.
	 *
	 * @return void
	 */
	private function register_hooks() {
		// Hook into local imports (from Free plugin).
		add_action( 'analog_custom_library_template_imported', array( $this, 'handle_local_import' ), 10, 1 );

		// Hook into remote template fetches (Server mode).
		add_action( 'analog_custom_library_remote_template_fetched', array( $this, 'handle_remote_import' ), 10, 1 );

		// Hook for scheduled cleanup.
		add_action( 'agwp_cleanup_old_import_logs', array( $this, 'run_scheduled_cleanup' ) );
	}

	/**
	 * Schedule the cleanup cron job.
	 *
	 * @return void
	 */
	private function schedule_cleanup() {
		if ( ! wp_next_scheduled( 'agwp_cleanup_old_import_logs' ) ) {
			wp_schedule_event( time(), 'daily', 'agwp_cleanup_old_import_logs' );
		}
	}

	/**
	 * Run scheduled cleanup of old import logs.
	 *
	 * @return void
	 */
	public function run_scheduled_cleanup() {
		$retention_days = $this->get_retention_days();

		// If set to 'never', don't cleanup.
		if ( null === $retention_days ) {
			return;
		}

		$this->db->cleanup_old_logs( $retention_days );
	}

	/**
	 * Check if tracking is enabled.
	 *
	 * @return bool
	 */
	private function is_tracking_enabled() {
		// Load the settings class if available.
		if ( class_exists( Reports::class ) ) {
			return Reports::is_tracking_enabled();
		}

		// Default to enabled if settings class not loaded.
		$options = Options::get_instance();
		if ( ! $options->has( 'reports_tracking_enabled' ) ) {
			return true; // Default to enabled.
		}

		return $options->get( 'reports_tracking_enabled' );
	}

	/**
	 * Get retention days from settings.
	 *
	 * @return int|null Number of days, or null for never.
	 */
	private function get_retention_days() {
		// Load the settings class if available.
		if ( class_exists( Reports::class ) ) {
			return Reports::get_retention_days();
		}

		$retention_map = array(
			'1_week'  => 7,
			'1_month' => 30,
			'3_month' => 90,
			'1_year'  => 365,
			'never'   => null,
		);

		// Default to 1 year if settings class not loaded.
		$options = Options::get_instance();
		if ( ! $options->has( 'reports_auto_delete_after' ) ) {
			return 365; // Default to 1 year.
		}

		$value = $options->get( 'reports_auto_delete_after' );
		return $retention_map[ $value ] ?? 365;
	}

	/**
	 * Handle local import tracking.
	 *
	 * @param array $data Import data from the hook.
	 * @return void
	 */
	public function handle_local_import( array $data ) {
		// Check if tracking is enabled.
		if ( ! $this->is_tracking_enabled() ) {
			return;
		}

		$import_data = array(
			'template_id'    => $data['template_id'] ?? 0,
			'template_title' => $data['template_title'] ?? '',
			'import_type'    => 'local',
			'import_method'  => $data['import_method'] ?? 'unknown',
			'user_id'        => $data['user_id'] ?? get_current_user_id(),
			'ip_address'     => $this->get_client_ip(),
			'status'         => $data['status'] ?? 'success',
			'error_message'  => $data['error_message'] ?? null,
		);

		$this->log_import( $import_data );
	}

	/**
	 * Handle remote import tracking (Server mode).
	 *
	 * @param array $data Import data from the hook.
	 * @return void
	 */
	public function handle_remote_import( array $data ) {
		// Check if tracking is enabled.
		if ( ! $this->is_tracking_enabled() ) {
			return;
		}

		$import_data = array(
			'template_id'     => $data['template_id'] ?? 0,
			'template_title'  => $data['template_title'] ?? '',
			'import_type'     => 'remote',
			'import_method'   => $data['import_method'] ?? 'template_get',
			'client_site_id'  => $data['client_site_id'] ?? null,
			'client_site_url' => $data['client_site_url'] ?? null,
			'client_name'     => $data['client_name'] ?? null,
			'ip_address'      => $this->get_client_ip(),
			'status'          => $data['status'] ?? 'success',
			'error_message'   => $data['error_message'] ?? null,
		);

		$this->log_import( $import_data );
	}

	/**
	 * Log an import to the database.
	 *
	 * @param array $data Import data.
	 * @return bool Whether the insert was successful.
	 */
	public function log_import( array $data ) {
		// Check if table exists.
		if ( ! Import_Tracker_DB::table_exists() ) {
			Import_Tracker_DB::create_table();
		}

		$result = $this->db->insert( $data );

		/**
		 * Fires after an import is logged.
		 *
		 * @param array $data   The import data.
		 * @param bool  $result Whether the insert was successful.
		 */
		do_action( 'analog_custom_library_import_logged', $data, (bool) $result );

		return (bool) $result;
	}

	/**
	 * Log a local import manually.
	 *
	 * @param int    $template_id    Template ID.
	 * @param string $template_title Template title.
	 * @param string $import_method  Import method (editor, direct, insert).
	 * @param string $status         Import status (success, failed).
	 * @param string $error_message  Error message if failed.
	 * @return bool
	 */
	public function log_local_import( $template_id, $template_title, $import_method = 'editor', $status = 'success', $error_message = null ) {
		return $this->log_import(
			array(
				'template_id'    => $template_id,
				'template_title' => $template_title,
				'import_type'    => 'local',
				'import_method'  => $import_method,
				'user_id'        => get_current_user_id(),
				'ip_address'     => $this->get_client_ip(),
				'status'         => $status,
				'error_message'  => $error_message,
			)
		);
	}

	/**
	 * Log a remote import manually.
	 *
	 * @param int    $template_id     Template ID.
	 * @param string $template_title  Template title.
	 * @param string $client_site_id  Client site ID.
	 * @param string $client_site_url Client site URL.
	 * @param string $client_name     Client display name.
	 * @param string $status          Import status.
	 * @param string $error_message   Error message if failed.
	 * @return bool
	 */
	public function log_remote_import( $template_id, $template_title, $client_site_id, $client_site_url = null, $client_name = null, $status = 'success', $error_message = null ) {
		return $this->log_import(
			array(
				'template_id'     => $template_id,
				'template_title'  => $template_title,
				'import_type'     => 'remote',
				'import_method'   => 'template_get',
				'client_site_id'  => $client_site_id,
				'client_site_url' => $client_site_url,
				'client_name'     => $client_name,
				'ip_address'      => $this->get_client_ip(),
				'status'          => $status,
				'error_message'   => $error_message,
			)
		);
	}

	/**
	 * Get client IP address.
	 *
	 * @return string|null
	 */
	private function get_client_ip() {
		$ip_keys = array(
			'HTTP_CF_CONNECTING_IP', // Cloudflare.
			'HTTP_X_FORWARDED_FOR',
			'HTTP_X_REAL_IP',
			'REMOTE_ADDR',
		);

		foreach ( $ip_keys as $key ) {
			if ( ! empty( $_SERVER[ $key ] ) ) {
				$ip = sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) );
				// Handle comma-separated IPs (X-Forwarded-For).
				if ( strpos( $ip, ',' ) !== false ) {
					$ip = trim( explode( ',', $ip )[0] );
				}
				// Validate IP.
				if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
					return $ip;
				}
			}
		}

		return null;
	}

	/**
	 * Get the database handler.
	 *
	 * @return Import_Tracker_DB
	 */
	public function get_db() {
		return $this->db;
	}
}
