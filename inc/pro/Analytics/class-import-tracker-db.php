<?php
/**
 * Import Tracker Database Class.
 *
 * Handles database operations for template import tracking.
 *
 * @package AnalogWP\CustomLibrary\Pro
 */

namespace AnalogWP\CustomLibrary\Pro\Analytics;

defined( 'ABSPATH' ) || exit;

/**
 * Import Tracker DB class.
 */
class Import_Tracker_DB {

	/**
	 * Table name without prefix.
	 *
	 * @var string
	 */
	const TABLE_NAME = 'agwp_import_logs';

	/**
	 * Database version.
	 *
	 * @var string
	 */
	const DB_VERSION = '1.0.0';

	/**
	 * Option key for database version.
	 *
	 * @var string
	 */
	const DB_VERSION_OPTION = 'agwp_import_logs_db_version';

	/**
	 * Get the full table name with prefix.
	 *
	 * @return string
	 */
	public static function get_table_name() {
		global $wpdb;
		return $wpdb->prefix . self::TABLE_NAME;
	}

	/**
	 * Create the import logs table.
	 *
	 * @return bool True on success, false on failure.
	 */
	public static function create_table() {
		global $wpdb;

		$table_name      = self::get_table_name();
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table_name} (
			id              BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			template_id     BIGINT(20) UNSIGNED NOT NULL,
			template_title  VARCHAR(255) NOT NULL DEFAULT '',
			import_type     VARCHAR(20) NOT NULL DEFAULT 'local',
			import_method   VARCHAR(50) NOT NULL DEFAULT '',
			client_site_id  VARCHAR(64) DEFAULT NULL,
			client_site_url VARCHAR(255) DEFAULT NULL,
			client_name     VARCHAR(255) DEFAULT NULL,
			user_id         BIGINT(20) UNSIGNED DEFAULT NULL,
			ip_address      VARCHAR(45) DEFAULT NULL,
			status          VARCHAR(20) NOT NULL DEFAULT 'success',
			error_message   TEXT DEFAULT NULL,
			created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			KEY idx_template_id (template_id),
			KEY idx_import_type (import_type),
			KEY idx_client_site_id (client_site_id),
			KEY idx_created_at (created_at),
			KEY idx_status (status)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );

		// Verify the table was created successfully.
		if ( ! self::table_exists() ) {
			error_log( 'Custom Library Pro: Failed to create import_logs table.' );
			return false;
		}

		update_option( self::DB_VERSION_OPTION, self::DB_VERSION );
		return true;
	}

	/**
	 * Check if table exists.
	 *
	 * @return bool
	 */
	public static function table_exists() {
		global $wpdb;
		$table_name = self::get_table_name();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name ) ) === $table_name;
	}

	/**
	 * Drop the table (for uninstall).
	 *
	 * @return void
	 */
	public static function drop_table() {
		global $wpdb;
		$table_name = self::get_table_name();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
		$wpdb->query( "DROP TABLE IF EXISTS {$table_name}" );
		delete_option( self::DB_VERSION_OPTION );
	}

	/**
	 * Insert an import log entry.
	 *
	 * @param array $data Import data.
	 * @return int|false The number of rows inserted, or false on error.
	 */
	public function insert( array $data ) {
		global $wpdb;

		$defaults = array(
			'template_id'     => 0,
			'template_title'  => '',
			'import_type'     => 'local',
			'import_method'   => '',
			'client_site_id'  => null,
			'client_site_url' => null,
			'client_name'     => null,
			'user_id'         => null,
			'ip_address'      => null,
			'status'          => 'success',
			'error_message'   => null,
			'created_at'      => current_time( 'mysql' ),
		);

		$data = wp_parse_args( $data, $defaults );

		// Sanitize data.
		$data['template_id']     = absint( $data['template_id'] );
		$data['template_title']  = sanitize_text_field( $data['template_title'] );
		$data['import_type']     = sanitize_key( $data['import_type'] );
		$data['import_method']   = sanitize_key( $data['import_method'] );
		$data['client_site_id']  = $data['client_site_id'] ? sanitize_text_field( $data['client_site_id'] ) : null;
		$data['client_site_url'] = $data['client_site_url'] ? esc_url_raw( $data['client_site_url'] ) : null;
		$data['client_name']     = $data['client_name'] ? sanitize_text_field( $data['client_name'] ) : null;
		$data['user_id']         = $data['user_id'] ? absint( $data['user_id'] ) : null;
		$data['ip_address']      = $data['ip_address'] ? sanitize_text_field( $data['ip_address'] ) : null;
		$data['status']          = in_array( $data['status'], array( 'success', 'failed' ), true ) ? $data['status'] : 'success';
		$data['error_message']   = $data['error_message'] ? sanitize_textarea_field( $data['error_message'] ) : null;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		return $wpdb->insert(
			self::get_table_name(),
			$data,
			array(
				'%d', // template_id.
				'%s', // template_title.
				'%s', // import_type.
				'%s', // import_method.
				'%s', // client_site_id.
				'%s', // client_site_url.
				'%s', // client_name.
				'%d', // user_id.
				'%s', // ip_address.
				'%s', // status.
				'%s', // error_message.
				'%s', // created_at.
			)
		);
	}

	/**
	 * Get summary statistics.
	 *
	 * @param int|string $days Number of days to look back, or 'all' for all time.
	 * @return array
	 */
	public function get_summary_stats( $days = 30 ) {
		global $wpdb;

		$table_name = self::get_table_name();
		$where      = '';

		if ( 'all' !== $days && is_numeric( $days ) ) {
			$date  = gmdate( 'Y-m-d H:i:s', strtotime( "-{$days} days" ) );
			$where = $wpdb->prepare( 'WHERE created_at >= %s', $date );
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$results = $wpdb->get_row(
			"SELECT 
				COUNT(*) as total,
				SUM(CASE WHEN import_type = 'local' THEN 1 ELSE 0 END) as local_count,
				SUM(CASE WHEN import_type = 'remote' THEN 1 ELSE 0 END) as remote_count,
				SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_count
			FROM {$table_name}
			{$where}",
			ARRAY_A
		);

		return array(
			'total'  => (int) ( $results['total'] ?? 0 ),
			'local'  => (int) ( $results['local_count'] ?? 0 ),
			'remote' => (int) ( $results['remote_count'] ?? 0 ),
			'failed' => (int) ( $results['failed_count'] ?? 0 ),
		);
	}

	/**
	 * Get top imported templates.
	 *
	 * @param int|string $days  Number of days to look back, or 'all'.
	 * @param int        $limit Number of results to return.
	 * @return array
	 */
	public function get_top_templates( $days = 30, $limit = 10 ) {
		global $wpdb;

		$table_name = self::get_table_name();
		$where      = "WHERE status = 'success'";

		if ( 'all' !== $days && is_numeric( $days ) ) {
			$date   = gmdate( 'Y-m-d H:i:s', strtotime( "-{$days} days" ) );
			$where .= $wpdb->prepare( ' AND created_at >= %s', $date );
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT 
					template_id,
					template_title,
					COUNT(*) as import_count
				FROM {$table_name}
				{$where}
				GROUP BY template_id, template_title
				ORDER BY import_count DESC
				LIMIT %d",
				$limit
			),
			ARRAY_A
		);

		return array_map(
			function ( $row ) {
				return array(
					'template_id'    => (int) $row['template_id'],
					'template_title' => $row['template_title'],
					'import_count'   => (int) $row['import_count'],
				);
			},
			$results ?: array()
		);
	}

	/**
	 * Get recent imports with pagination.
	 *
	 * @param int|string $days     Number of days to look back, or 'all'.
	 * @param int        $page     Page number.
	 * @param int        $per_page Items per page.
	 * @return array
	 */
	public function get_recent_imports( $days = 30, $page = 1, $per_page = 20 ) {
		global $wpdb;

		$table_name = self::get_table_name();
		$where      = '1=1';

		if ( 'all' !== $days && is_numeric( $days ) ) {
			$date   = gmdate( 'Y-m-d H:i:s', strtotime( "-{$days} days" ) );
			$where .= $wpdb->prepare( ' AND created_at >= %s', $date );
		}

		$offset = ( $page - 1 ) * $per_page;

		// Get total count.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table_name} WHERE {$where}" );

		// Get items.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$items = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table_name} WHERE {$where} ORDER BY created_at DESC LIMIT %d OFFSET %d",
				$per_page,
				$offset
			),
			ARRAY_A
		);

		return array(
			'items'       => $items ?: array(),
			'total'       => $total,
			'total_pages' => ceil( $total / $per_page ),
			'page'        => $page,
			'per_page'    => $per_page,
		);
	}

	/**
	 * Get imports by client site.
	 *
	 * @param int|string $days  Number of days, or 'all'.
	 * @param int        $limit Number of results.
	 * @return array
	 */
	public function get_imports_by_client( $days = 30, $limit = 10 ) {
		global $wpdb;

		$table_name = self::get_table_name();
		$where      = "WHERE import_type = 'remote' AND status = 'success'";

		if ( 'all' !== $days && is_numeric( $days ) ) {
			$date   = gmdate( 'Y-m-d H:i:s', strtotime( "-{$days} days" ) );
			$where .= $wpdb->prepare( ' AND created_at >= %s', $date );
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT 
					client_site_id,
					client_site_url,
					client_name,
					COUNT(*) as import_count
				FROM {$table_name}
				{$where}
				GROUP BY client_site_id, client_site_url, client_name
				ORDER BY import_count DESC
				LIMIT %d",
				$limit
			),
			ARRAY_A
		);

		return $results ?: array();
	}

	/**
	 * Cleanup old log entries.
	 *
	 * @param int $days Number of days to keep.
	 * @return int Number of rows deleted.
	 */
	public function cleanup_old_logs( $days = 90 ) {
		global $wpdb;

		$table_name = self::get_table_name();
		$date       = gmdate( 'Y-m-d H:i:s', strtotime( "-{$days} days" ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return (int) $wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$table_name} WHERE created_at < %s",
				$date
			)
		);
	}

	/**
	 * Export logs to CSV format.
	 *
	 * @param int|string $days Number of days, or 'all'.
	 * @return string CSV content.
	 */
	public function export_csv( $days = 30 ) {
		global $wpdb;

		$table_name = self::get_table_name();
		$where      = '1=1';

		if ( 'all' !== $days && is_numeric( $days ) ) {
			$date   = gmdate( 'Y-m-d H:i:s', strtotime( "-{$days} days" ) );
			$where .= $wpdb->prepare( ' AND created_at >= %s', $date );
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$results = $wpdb->get_results(
			"SELECT 
				id,
				template_id,
				template_title,
				import_type,
				import_method,
				client_site_id,
				client_site_url,
				client_name,
				status,
				error_message,
				created_at
			FROM {$table_name}
			WHERE {$where}
			ORDER BY created_at DESC",
			ARRAY_A
		);

		if ( empty( $results ) ) {
			return '';
		}

		// Build CSV.
		$output = fopen( 'php://temp', 'r+' );

		// Header row.
		fputcsv(
			$output,
			array(
				'ID',
				'Template ID',
				'Template Title',
				'Import Type',
				'Import Method',
				'Client Site ID',
				'Client Site URL',
				'Client Name',
				'Status',
				'Error Message',
				'Date',
			)
		);

		// Data rows.
		foreach ( $results as $row ) {
			fputcsv( $output, $row );
		}

		rewind( $output );
		$csv = stream_get_contents( $output );
		fclose( $output );

		return $csv;
	}
}
