<?php
/**
 * Analytics REST API.
 *
 * REST API endpoints for import analytics.
 *
 * @package AnalogWP\CustomLibrary\Pro
 */

namespace AnalogWP\CustomLibrary\Pro\Analytics;

use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

defined( 'ABSPATH' ) || exit;

/**
 * Analytics API class.
 */
class Analytics_API {

	/**
	 * API namespace.
	 */
	const API_NAMESPACE = 'agwp-library-pro/v1';

	/**
	 * Database handler.
	 *
	 * @var Import_Tracker_DB
	 */
	private $db;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->db = new Import_Tracker_DB();
	}

	/**
	 * Register REST API routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		// Get summary statistics.
		register_rest_route(
			self::API_NAMESPACE,
			'/analytics/stats',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_stats' ),
				'permission_callback' => array( $this, 'check_permission' ),
				'args'                => array(
					'days' => array(
						'default'           => '30',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);

		// Get recent imports.
		register_rest_route(
			self::API_NAMESPACE,
			'/analytics/imports',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_imports' ),
				'permission_callback' => array( $this, 'check_permission' ),
				'args'                => array(
					'days'     => array(
						'default'           => '30',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'page'     => array(
						'default'           => 1,
						'sanitize_callback' => 'absint',
					),
					'per_page' => array(
						'default'           => 20,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);

		// Get top templates.
		register_rest_route(
			self::API_NAMESPACE,
			'/analytics/top-templates',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_top_templates' ),
				'permission_callback' => array( $this, 'check_permission' ),
				'args'                => array(
					'days'  => array(
						'default'           => '30',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'limit' => array(
						'default'           => 10,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);

		// Get imports by client.
		register_rest_route(
			self::API_NAMESPACE,
			'/analytics/clients',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_imports_by_client' ),
				'permission_callback' => array( $this, 'check_permission' ),
				'args'                => array(
					'days'  => array(
						'default'           => '30',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'limit' => array(
						'default'           => 10,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);

		// Export to CSV.
		register_rest_route(
			self::API_NAMESPACE,
			'/analytics/export',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'export_csv' ),
				'permission_callback' => array( $this, 'check_permission' ),
				'args'                => array(
					'days' => array(
						'default'           => '30',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);

		// Cleanup old logs.
		register_rest_route(
			self::API_NAMESPACE,
			'/analytics/cleanup',
			array(
				'methods'             => WP_REST_Server::DELETABLE,
				'callback'            => array( $this, 'cleanup_logs' ),
				'permission_callback' => array( $this, 'check_admin_permission' ),
				'args'                => array(
					'days' => array(
						'default'           => 90,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);
	}

	/**
	 * Check if user has permission to access analytics.
	 *
	 * @return bool|WP_Error
	 */
	public function check_permission() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return new WP_Error(
				'rest_forbidden',
				__( 'You do not have permission to access analytics.', 'analogwp-library' ),
				array( 'status' => 403 )
			);
		}
		return true;
	}

	/**
	 * Check if user has admin permission.
	 *
	 * @return bool|WP_Error
	 */
	public function check_admin_permission() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return new WP_Error(
				'rest_forbidden',
				__( 'You do not have permission to perform this action.', 'analogwp-library' ),
				array( 'status' => 403 )
			);
		}
		return true;
	}

	/**
	 * Parse days parameter.
	 *
	 * @param string $days Days string.
	 * @return int|string
	 */
	private function parse_days( $days ) {
		if ( 'all' === $days ) {
			return 'all';
		}
		return absint( $days );
	}

	/**
	 * Get summary statistics.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public function get_stats( WP_REST_Request $request ) {
		$days  = $this->parse_days( $request->get_param( 'days' ) );
		$stats = $this->db->get_summary_stats( $days );

		return new WP_REST_Response( $stats, 200 );
	}

	/**
	 * Get recent imports.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public function get_imports( WP_REST_Request $request ) {
		$days     = $this->parse_days( $request->get_param( 'days' ) );
		$page     = max( 1, $request->get_param( 'page' ) );
		$per_page = min( 100, max( 1, $request->get_param( 'per_page' ) ) );

		$result = $this->db->get_recent_imports( $days, $page, $per_page );

		return new WP_REST_Response( $result, 200 );
	}

	/**
	 * Get top templates.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public function get_top_templates( WP_REST_Request $request ) {
		$days  = $this->parse_days( $request->get_param( 'days' ) );
		$limit = min( 50, max( 1, $request->get_param( 'limit' ) ) );

		$templates = $this->db->get_top_templates( $days, $limit );

		return new WP_REST_Response( array( 'items' => $templates ), 200 );
	}

	/**
	 * Get imports grouped by client.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public function get_imports_by_client( WP_REST_Request $request ) {
		$days  = $this->parse_days( $request->get_param( 'days' ) );
		$limit = min( 50, max( 1, $request->get_param( 'limit' ) ) );

		$clients = $this->db->get_imports_by_client( $days, $limit );

		return new WP_REST_Response( array( 'items' => $clients ), 200 );
	}

	/**
	 * Export logs to CSV.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function export_csv( WP_REST_Request $request ) {
		$days = $this->parse_days( $request->get_param( 'days' ) );
		$csv  = $this->db->export_csv( $days );

		if ( empty( $csv ) ) {
			return new WP_Error(
				'no_data',
				__( 'No data available for export.', 'analogwp-library' ),
				array( 'status' => 404 )
			);
		}

		$response = new WP_REST_Response( $csv, 200 );
		$response->header( 'Content-Type', 'text/csv; charset=utf-8' );
		$response->header( 'Content-Disposition', 'attachment; filename="import-analytics.csv"' );

		return $response;
	}

	/**
	 * Cleanup old log entries.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public function cleanup_logs( WP_REST_Request $request ) {
		$days    = max( 1, $request->get_param( 'days' ) );
		$deleted = $this->db->cleanup_old_logs( $days );

		return new WP_REST_Response(
			array(
				'success' => true,
				'deleted' => $deleted,
				'message' => sprintf(
					/* translators: %d: number of deleted entries */
					__( '%d log entries deleted.', 'analogwp-library' ),
					$deleted
				),
			),
			200
		);
	}
}
