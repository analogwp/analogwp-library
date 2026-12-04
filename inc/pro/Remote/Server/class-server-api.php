<?php
/**
 * Server API.
 *
 * REST API endpoints for server mode.
 *
 * @package AnalogWP\CustomLibrary\Pro
 */

namespace AnalogWP\CustomLibrary\Pro\Remote\Server;

use AnalogWP\CustomLibrary\Core\Data\Library_Data;
use AnalogWP\CustomLibrary\Core\Data\Templates_DB;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

defined( 'ABSPATH' ) || exit;

/**
 * Class Server_API.
 *
 * REST API endpoints for template access.
 */
class Server_API {

	/**
	 * API namespace.
	 */
	const API_NAMESPACE = 'agwp-library-server/v1';

	/**
	 * Auth instance.
	 *
	 * @var Server_Auth
	 */
	private $auth;

	/**
	 * Constructor.
	 *
	 * @param Server_Auth $auth Authentication handler.
	 */
	public function __construct( Server_Auth $auth ) {
		$this->auth = $auth;
	}

	/**
	 * Register REST API routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		// Health check (no auth required).
		register_rest_route(
			self::API_NAMESPACE,
			'/health',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'health_check' ),
				'permission_callback' => '__return_true',
			)
		);

		// Handshake (auth required).
		register_rest_route(
			self::API_NAMESPACE,
			'/handshake',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'handshake' ),
				'permission_callback' => array( $this, 'authenticate_request' ),
			)
		);

		// List templates (auth required).
		register_rest_route(
			self::API_NAMESPACE,
			'/templates',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_templates' ),
				'permission_callback' => array( $this, 'authenticate_request' ),
				'args'                => array(
					'page'           => array(
						'default'           => 1,
						'sanitize_callback' => 'absint',
					),
					'per_page'       => array(
						'default'           => 50,
						'sanitize_callback' => 'absint',
					),
					'category'       => array(
						'sanitize_callback' => 'sanitize_text_field',
					),
					'search'         => array(
						'sanitize_callback' => 'sanitize_text_field',
					),
					'modified_after' => array(
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);

		// Get single template content (auth required).
		register_rest_route(
			self::API_NAMESPACE,
			'/template/(?P<id>\d+)',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_template' ),
				'permission_callback' => array( $this, 'authenticate_request' ),
				'args'                => array(
					'id' => array(
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);
	}

	/**
	 * Authenticate request permission callback.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return true|WP_Error
	 */
	public function authenticate_request( WP_REST_Request $request ) {
		$result = $this->auth->authenticate( $request );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		// Check if client is allowed.
		$site_id = $request->get_header( 'X-AGWP-Site-ID' );
		if ( $site_id && ! $this->auth->is_client_allowed( $site_id ) ) {
			return new WP_Error(
				'revoked_access',
				__( 'Your access has been revoked. Contact the server administrator.', 'analogwp-library' ),
				array( 'status' => 403 )
			);
		}

		return true;
	}

	/**
	 * Health check endpoint.
	 *
	 * Returns minimal information to confirm server is operational.
	 * Sensitive details (template count, version) are only available after authentication.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public function health_check( WP_REST_Request $request ) {
		return new WP_REST_Response(
			array(
				'success' => true,
				'data'    => array(
					'status'      => 'healthy',
					'api_version' => '1.0',
					'server_name' => get_bloginfo( 'name' ),
				),
			),
			200
		);
	}

	/**
	 * Handshake endpoint.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function handshake( WP_REST_Request $request ) {
		$client_url     = $request->get_param( 'client_url' );
		$client_name    = $request->get_param( 'client_name' );
		$plugin_version = $request->get_param( 'plugin_version' );
		$site_id        = $request->get_header( 'X-AGWP-Site-ID' );

		// Validate client URL.
		if ( empty( $client_url ) || ! filter_var( $client_url, FILTER_VALIDATE_URL ) ) {
			return new WP_Error(
				'invalid_client_url',
				__( 'A valid client URL is required.', 'analogwp-library' ),
				array( 'status' => 400 )
			);
		}

		// Check rate limit.
		$rate_check = $this->auth->check_rate_limit( $site_id ?: 'unknown', 'handshake' );
		if ( is_wp_error( $rate_check ) ) {
			return $rate_check;
		}

		// Register or update client.
		$connection_id = $this->auth->register_client( $site_id, $client_url, $client_name );

		// Get template count.
		$templates_db   = new Templates_DB();
		$templates      = $templates_db->get_templates();
		$template_count = count( $templates );

		/**
		 * Fires on successful handshake.
		 *
		 * @param string $site_id       Client site ID.
		 * @param string $client_url    Client URL.
		 * @param int    $connection_id Connection ID.
		 */
		do_action( 'analog_custom_library_server_handshake_success', $site_id, $client_url, $connection_id );

		return new WP_REST_Response(
			array(
				'success' => true,
				'data'    => array(
					'server_name'    => get_bloginfo( 'name' ),
					'server_url'     => get_site_url(),
					'template_count' => $template_count,
					'last_updated'   => gmdate( 'c' ),
					'features'       => array(
						'supports_categories' => true,
						'supports_search'     => true,
					),
				),
			),
			200
		);
	}

	/**
	 * Get templates endpoint.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_templates( WP_REST_Request $request ) {
		$site_id = $request->get_header( 'X-AGWP-Site-ID' );

		// Check rate limit.
		$rate_check = $this->auth->check_rate_limit( $site_id ?: 'unknown', 'templates' );
		if ( is_wp_error( $rate_check ) ) {
			return $rate_check;
		}

		// Get parameters.
		$page           = max( 1, $request->get_param( 'page' ) );
		$per_page       = min( 100, max( 1, $request->get_param( 'per_page' ) ) );
		$category       = $request->get_param( 'category' );
		$search         = $request->get_param( 'search' );
		$modified_after = $request->get_param( 'modified_after' );

		// Get all templates.
		$all_templates = Library_Data::templates();

		// Apply filters.
		$templates = $this->filter_templates( $all_templates, $category, $search, $modified_after );

		// Pagination.
		$total       = count( $templates );
		$total_pages = ceil( $total / $per_page );
		$offset      = ( $page - 1 ) * $per_page;
		$templates   = array_slice( $templates, $offset, $per_page );

		// Format for response (remove content to reduce payload).
		$templates = array_map( array( $this, 'format_template_for_list' ), $templates );

		// Track sync.
		/**
		 * Fires on successful template list fetch.
		 *
		 * @param string $site_id Client site ID.
		 * @param int    $count   Number of templates returned.
		 */
		do_action( 'analog_custom_library_server_sync_success', $site_id, count( $templates ) );

		$response = new WP_REST_Response(
			array(
				'success' => true,
				'data'    => array(
					'templates'    => $templates,
					'pagination'   => array(
						'total'        => $total,
						'total_pages'  => $total_pages,
						'current_page' => $page,
						'per_page'     => $per_page,
					),
					// Hierarchical category tree from the server's taxonomy.
					// Clients use this to reconstruct nested navigation.
					// Old clients that don't recognise the key simply ignore it.
					'categoryTree' => Library_Data::get_categories(),
				),
			),
			200
		);

		// Add rate limit headers.
		$headers = $this->auth->get_rate_limit_headers( $site_id ?: 'unknown', 'templates' );
		foreach ( $headers as $key => $value ) {
			$response->header( $key, $value );
		}

		return $response;
	}

	/**
	 * Get single template content.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_template( WP_REST_Request $request ) {
		$site_id     = $request->get_header( 'X-AGWP-Site-ID' );
		$template_id = $request->get_param( 'id' );

		// Check rate limit.
		$rate_check = $this->auth->check_rate_limit( $site_id ?: 'unknown', 'template_get' );
		if ( is_wp_error( $rate_check ) ) {
			return $rate_check;
		}

		// Get template content.
		$content = Library_Data::prepare_template_content( $template_id );

		if ( is_wp_error( $content ) ) {
			return new WP_Error(
				'template_not_found',
				__( 'Template not found.', 'analogwp-library' ),
				array( 'status' => 404 )
			);
		}

		// Get template meta.
		$templates_db = new Templates_DB();
		$template     = $templates_db->get_template_content( $template_id );

		if ( ! $template ) {
			return new WP_Error(
				'template_not_found',
				__( 'Template not found.', 'analogwp-library' ),
				array( 'status' => 404 )
			);
		}

		$meta = json_decode( $template->meta, true );

		// Get client info for tracking.
		$client_info = $this->auth->get_client_info( $site_id );

		/**
		 * Fires when a remote client fetches a template.
		 *
		 * @param array $import_data Import details for tracking.
		 */
		do_action(
			'analog_custom_library_remote_template_fetched',
			array(
				'template_id'     => $template_id,
				'template_title'  => $template->title,
				'import_type'     => 'remote',
				'import_method'   => 'template_get',
				'client_site_id'  => $site_id,
				'client_site_url' => $client_info['url'] ?? null,
				'client_name'     => $client_info['name'] ?? null,
				'status'          => 'success',
			)
		);

		$response = new WP_REST_Response(
			array(
				'success' => true,
				'data'    => array(
					'id'            => $template_id,
					'title'         => $template->title,
					'content'       => $content['content'],
					'page_settings' => array(),
					'template_type' => 'container',
					'version'       => $meta['version'] ?? AGWP_LIBRARY_VERSION,
				),
			),
			200
		);

		// Add rate limit headers.
		$headers = $this->auth->get_rate_limit_headers( $site_id ?: 'unknown', 'template_get' );
		foreach ( $headers as $key => $value ) {
			$response->header( $key, $value );
		}

		return $response;
	}

	/**
	 * Filter templates based on criteria.
	 *
	 * @param array  $templates       All templates.
	 * @param string $category        Category filter.
	 * @param string $search          Search term.
	 * @param string $modified_after  Modified after date.
	 * @return array
	 */
	private function filter_templates( $templates, $category, $search, $modified_after ) {
		if ( $category ) {
			$templates = array_filter(
				$templates,
				function ( $template ) use ( $category ) {
					return in_array( $category, $template['tags'] ?? array(), true );
				}
			);
		}

		if ( $search ) {
			$search_lower = strtolower( $search );
			$templates    = array_filter(
				$templates,
				function ( $template ) use ( $search_lower ) {
					$title    = strtolower( $template['title'] ?? '' );
					$keywords = array_map( 'strtolower', $template['keywords'] ?? array() );
					$tags     = array_map( 'strtolower', $template['tags'] ?? array() );

					return strpos( $title, $search_lower ) !== false
						|| in_array( $search_lower, $keywords, true )
						|| in_array( $search_lower, $tags, true );
				}
			);
		}

		if ( $modified_after ) {
			$after_timestamp = strtotime( $modified_after );
			if ( $after_timestamp ) {
				$templates = array_filter(
					$templates,
					function ( $template ) use ( $after_timestamp ) {
						return ( $template['modified'] ?? 0 ) > $after_timestamp;
					}
				);
			}
		}

		return array_values( $templates );
	}

	/**
	 * Format template for list response.
	 *
	 * @param array $template Template data.
	 * @return array
	 */
	private function format_template_for_list( $template ) {
		return array(
			'id'              => $template['id'],
			'title'           => $template['title'],
			'thumbnail'       => $template['thumbnail'],
			'published'       => $template['published'],
			'modified'        => $template['modified'],
			'tags'            => $template['tags'],
			'keywords'        => $template['keywords'],
			'is_pro'          => $template['is_pro'],
			'version'         => $template['version'],
			'requiredPlugins' => $template['requiredPlugins'] ?? array(),
		);
	}
}
