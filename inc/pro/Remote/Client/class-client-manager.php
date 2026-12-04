<?php
/**
 * Client Manager.
 *
 * Main orchestrator for Client mode functionality.
 *
 * @package AnalogWP\CustomLibrary\Pro
 */

namespace AnalogWP\CustomLibrary\Pro\Remote\Client;

use AnalogWP\CustomLibrary\Options;
use AnalogWP\CustomLibrary\Pro\Remote\Mode_Manager;
use AnalogWP\CustomLibrary\Pro\Remote\Connection_Key;
use AnalogWP\CustomLibrary\Pro\Core\Data\Connections_DB;

defined( 'ABSPATH' ) || exit;

/**
 * Class Client_Manager.
 *
 * Orchestrates client mode components.
 */
class Client_Manager {

	/**
	 * Singleton instance.
	 *
	 * @var Client_Manager|null
	 */
	private static $instance = null;

	/**
	 * Remote Library instance.
	 *
	 * @var Remote_Library|null
	 */
	private $remote_library = null;

	/**
	 * Template Cache instance.
	 *
	 * @var Template_Cache|null
	 */
	private $template_cache = null;

	/**
	 * Connections DB instance.
	 *
	 * @var Connections_DB
	 */
	private $connections_db;

	/**
	 * Get singleton instance.
	 *
	 * @return Client_Manager
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Private constructor.
	 */
	private function __construct() {
		$this->connections_db = new Connections_DB();
	}

	/**
	 * Initialize client mode.
	 *
	 * @return void
	 */
	public function init() {
		// Only initialize if in client mode.
		if ( ! Mode_Manager::get_instance()->is_client() ) {
			return;
		}

		// Initialize components.
		$this->template_cache = new Template_Cache();
		$this->remote_library = new Remote_Library( $this->template_cache );

		// Register hooks.
		$this->register_hooks();

		/**
		 * Fires when client mode is initialized.
		 */
		do_action( 'analog_custom_library_client_initialized' );
	}

	/**
	 * Register client-specific hooks.
	 *
	 * @return void
	 */
	private function register_hooks() {
		// Merge remote templates with local templates.
		add_filter( 'analog_library/templates', array( $this, 'merge_remote_templates' ), 20 );

		// Merge remote category hierarchies with local categories.
		add_filter( 'analog_library/categories', array( $this, 'merge_remote_categories' ), 20 );

		// Handle remote template content fetching.
		add_filter( 'analog_library/remote_template_content', array( $this, 'get_remote_template_content' ), 10, 2 );

		// Handle remote cache clearing.
		add_action( 'analog_library/clear_remote_caches', array( $this, 'clear_remote_caches' ) );

		// Add AJAX handlers for syncing.
		add_action( 'wp_ajax_agwp_sync_remote_library', array( $this, 'ajax_sync_library' ) );
	}

	/**
	 * Get remote template content.
	 *
	 * Hooked into 'analog_library/remote_template_content' filter.
	 *
	 * @param mixed  $content Current content (null if not handled).
	 * @param string $template_id Remote template ID (format: remote_{connection_id}_{remote_template_id}).
	 * @return array|\WP_Error|null
	 */
	public function get_remote_template_content( $content, $template_id ) {
		// Parse the remote template ID.
		$parts = explode( '_', $template_id );

		if ( count( $parts ) < 3 ) {
			return new \WP_Error( 'template_error', 'Invalid remote template ID format.' );
		}

		$connection_id      = intval( $parts[1] );
		$remote_template_id = intval( $parts[2] );

		// Get connection details.
		$connection = $this->connections_db->get( $connection_id );

		if ( ! $connection ) {
			return new \WP_Error( 'template_error', 'Connection not found.' );
		}

		// Ensure remote library is initialized.
		$remote_library = $this->get_remote_library();

		if ( ! $remote_library ) {
			return new \WP_Error( 'template_error', 'Remote library not available.' );
		}

		$template_data = $remote_library->fetch_template( $connection, $remote_template_id );

		if ( is_wp_error( $template_data ) ) {
			return $template_data;
		}

		if ( empty( $template_data['content'] ) ) {
			return new \WP_Error( 'template_content_error', 'No content found in remote template.' );
		}

		// Content might be JSON string or array.
		$template_content = $template_data['content'];
		if ( is_string( $template_content ) ) {
			$template_content = json_decode( $template_content, true );
		}

		return array( 'content' => $template_content );
	}

	/**
	 * Clear all remote template caches.
	 *
	 * Hooked into 'analog_library/clear_remote_caches' action.
	 *
	 * @return void
	 */
	public function clear_remote_caches() {
		// Ensure template cache is initialized.
		if ( null === $this->template_cache ) {
			$this->template_cache = new Template_Cache();
		}

		$this->template_cache->clear_all_caches();
	}

	/**
	 * Get the Remote Library instance.
	 *
	 * @return Remote_Library|null
	 */
	public function get_remote_library() {
		// Initialize if not already done (for non-client mode usage).
		if ( null === $this->remote_library ) {
			$this->template_cache = new Template_Cache();
			$this->remote_library = new Remote_Library( $this->template_cache );
		}

		return $this->remote_library;
	}

	/**
	 * Get template visibility setting.
	 *
	 * This setting only applies in Client mode.
	 *
	 * @return string One of 'show_all', 'show_only_remote', 'show_only_local'.
	 */
	private function get_template_visibility() {
		$options    = Options::get_instance();
		$visibility = $options->get( 'template_visibility' );

		return $visibility ? $visibility : 'show_all';
	}

	/**
	 * Merge remote templates with local templates.
	 *
	 * Respects the template_visibility setting:
	 * - show_all: Show both local and remote templates
	 * - show_only_remote: Show only remote templates
	 * - show_only_local: Show only local templates
	 *
	 * @param array $templates Local templates.
	 * @return array
	 */
	public function merge_remote_templates( $templates ) {
		$visibility = $this->get_template_visibility();

		// If showing only local templates, return local templates without merging remote.
		if ( 'show_only_local' === $visibility ) {
			return $templates;
		}

		$remote_templates = $this->get_all_remote_templates();

		// If showing only remote templates, return only remote templates.
		if ( 'show_only_remote' === $visibility ) {
			$result = array();
			foreach ( $remote_templates as $template ) {
				$template['is_remote'] = true;
				$result[]              = $template;
			}
			return $result;
		}

		// Default: show_all - merge remote templates with local.
		if ( empty( $remote_templates ) ) {
			return $templates;
		}

		// Merge remote templates, marking them with source.
		foreach ( $remote_templates as $template ) {
			$template['is_remote'] = true;
			$templates[]           = $template;
		}

		return $templates;
	}

	/**
	 * Merge remote server category hierarchies with local categories.
	 *
	 * Hooked into 'analog_library/categories' filter.
	 *
	 * Each remote category entry is re-keyed with a namespaced ID (prefixed
	 * with the connection_id * 100000) so it cannot collide with local term
	 * IDs.  Categories that already exist in the local list (matched by name)
	 * are **not** duplicated — the hierarchy from the remote server is kept
	 * only for genuinely new names.
	 *
	 * @param array $categories Local categories (from taxonomy).
	 * @return array Merged category list.
	 */
	public function merge_remote_categories( $categories ) {
		$visibility = $this->get_template_visibility();

		// When showing only local templates, remote categories are irrelevant.
		if ( 'show_only_local' === $visibility ) {
			return $categories;
		}

		// Ensure cache is available.
		if ( null === $this->template_cache ) {
			$this->template_cache = new Template_Cache();
		}

		// Index existing category names for fast lookup.
		$existing_names = array();
		foreach ( $categories as $cat ) {
			$existing_names[ $cat['name'] ] = true;
		}

		$connections = $this->connections_db->get_active_servers();

		foreach ( $connections as $connection ) {
			$remote_cats = $this->template_cache->get_cached_categories( $connection->id );

			if ( ! is_array( $remote_cats ) || empty( $remote_cats ) ) {
				continue;
			}

			// Build a map from remote original ID → namespaced ID.
			// Namespacing avoids collisions between servers and with local IDs.
			$id_offset = (int) $connection->id * 100000;
			$id_map    = array();

			foreach ( $remote_cats as $rcat ) {
				$id_map[ (int) $rcat['id'] ] = (int) $rcat['id'] + $id_offset;
			}

			foreach ( $remote_cats as $rcat ) {
				// Skip categories that already exist locally (by name).
				if ( isset( $existing_names[ $rcat['name'] ] ) ) {
					continue;
				}

				$namespaced_id     = $id_map[ (int) $rcat['id'] ];
				$namespaced_parent = 0;

				if ( ! empty( $rcat['parent'] ) ) {
					// Check whether the parent name already exists in the
					// local list.  If so, reference the local entry's ID.
					$parent_name = $this->find_remote_category_name( $remote_cats, (int) $rcat['parent'] );

					if ( $parent_name && isset( $existing_names[ $parent_name ] ) ) {
						// Find local ID for that name.
						foreach ( $categories as $lcat ) {
							if ( $lcat['name'] === $parent_name ) {
								$namespaced_parent = $lcat['id'];
								break;
							}
						}
					} elseif ( isset( $id_map[ (int) $rcat['parent'] ] ) ) {
						$namespaced_parent = $id_map[ (int) $rcat['parent'] ];
					}
				}

				$categories[]                    = array(
					'id'     => $namespaced_id,
					'name'   => $rcat['name'],
					'slug'   => $rcat['slug'] ?? sanitize_title( $rcat['name'] ),
					'parent' => $namespaced_parent,
				);
				$existing_names[ $rcat['name'] ] = true;
			}
		}

		// When showing only remote, remove local-only categories (those whose
		// name does not appear in any remote template's tags).
		if ( 'show_only_remote' === $visibility ) {
			$remote_tag_names = $this->collect_remote_tag_names();
			$categories       = array_values(
				array_filter(
					$categories,
					function ( $cat ) use ( $remote_tag_names ) {
						return isset( $remote_tag_names[ $cat['name'] ] );
					}
				)
			);
		}

		return $categories;
	}

	/**
	 * Find a category name by its ID in a flat category list.
	 *
	 * @param array $cats Flat category list from remote server.
	 * @param int   $id   Term ID to look up.
	 * @return string|null Category name or null.
	 */
	private function find_remote_category_name( $cats, $id ) {
		foreach ( $cats as $cat ) {
			if ( (int) $cat['id'] === $id ) {
				return $cat['name'];
			}
		}
		return null;
	}

	/**
	 * Collect all unique tag names from remote templates.
	 *
	 * @return array Associative array of name => true.
	 */
	private function collect_remote_tag_names() {
		$remote_templates = $this->get_all_remote_templates();
		$names            = array();

		foreach ( $remote_templates as $tpl ) {
			if ( ! empty( $tpl['tags'] ) && is_array( $tpl['tags'] ) ) {
				foreach ( $tpl['tags'] as $tag ) {
					$names[ $tag ] = true;
				}
			}
		}

		return $names;
	}

	/**
	 * Get all remote templates from connected servers.
	 *
	 * @return array
	 */
	public function get_all_remote_templates() {
		$connections = $this->connections_db->get_active_servers();
		$templates   = array();

		foreach ( $connections as $connection ) {
			$cached = $this->template_cache->get_cached_templates( $connection->id );

			if ( false === $cached ) {
				// Try to sync if cache is empty.
				$cached = $this->sync_connection( $connection->id );
			}

			if ( is_array( $cached ) ) {
				foreach ( $cached as $template ) {
					// Store original remote ID.
					$template['remote_template_id'] = $template['id'] ?? $template['template_id'] ?? 0;
					// Create unique ID for remote templates: remote_{connection_id}_{template_id}.
					$template['id']          = 'remote_' . $connection->id . '_' . $template['remote_template_id'];
					$template['template_id'] = $template['id'];
					$template['server_id']   = $connection->id;
					$template['server_name'] = $connection->connection_name;
					$templates[]             = $template;
				}
			}
		}

		return $templates;
	}

	/**
	 * Sync templates from a server connection.
	 *
	 * @param int $connection_id Connection ID.
	 * @return array|false Templates on success, false on failure.
	 */
	public function sync_connection( $connection_id ) {
		$connection = $this->get_connection( $connection_id );

		if ( ! $connection ) {
			return false;
		}

		$result = $this->remote_library->fetch_templates( $connection );

		if ( is_wp_error( $result ) ) {
			// Update connection with error.
			$this->connections_db->update_status(
				$connection_id,
				'error',
				$result->get_error_message()
			);
			return false;
		}

		// Cache templates.
		$this->template_cache->cache_templates( $connection_id, $result );

		// Cache the category tree returned by the server (if any).
		$remote_categories = $this->remote_library->get_last_fetched_categories();
		if ( ! empty( $remote_categories ) ) {
			$this->template_cache->cache_categories( $connection_id, $remote_categories );
		}

		// Update connection status.
		$this->connections_db->update_last_sync( $connection_id, count( $result ) );

		return $result;
	}

	/**
	 * Get a single template from remote server.
	 *
	 * @param int $connection_id Connection ID.
	 * @param int $template_id   Remote template ID.
	 * @return array|false Template data on success, false on failure.
	 */
	public function get_remote_template( $connection_id, $template_id ) {
		$connection = $this->get_connection( $connection_id );

		if ( ! $connection ) {
			return false;
		}

		// Check cache first.
		$cached = $this->template_cache->get_cached_template( $connection_id, $template_id );

		if ( false !== $cached ) {
			return $cached;
		}

		// Fetch from server.
		$result = $this->remote_library->fetch_template( $connection, $template_id );

		if ( is_wp_error( $result ) ) {
			return false;
		}

		// Cache the template.
		$this->template_cache->cache_template( $connection_id, $template_id, $result );

		return $result;
	}

	/**
	 * Test connection to a server.
	 *
	 * @param string $connection_code The connection code.
	 * @return array|WP_Error Connection info on success, WP_Error on failure.
	 */
	public function test_connection( $connection_code ) {
		return $this->remote_library->test_connection( $connection_code );
	}

	/**
	 * Add a new server connection.
	 *
	 * @param string $connection_code The connection code.
	 * @param string $name            Optional connection name.
	 * @return int|WP_Error Connection ID on success, WP_Error on failure.
	 */
	public function add_connection( $connection_code, $name = '' ) {
		// Parse and validate connection code.
		$connection_key = Connection_Key::get_instance();
		$parsed         = $connection_key->parse_connection_code( $connection_code );

		if ( is_wp_error( $parsed ) ) {
			return $parsed;
		}

		// Test connection first.
		$test = $this->test_connection( $connection_code );

		if ( is_wp_error( $test ) ) {
			return $test;
		}

		// Check if connection already exists.
		$existing = $this->connections_db->connection_exists(
			$parsed['site_id'],
			'client',
			$parsed['server_url']
		);

		if ( $existing ) {
			// Update existing connection.
			$this->connections_db->update_connection(
				$existing->id,
				array(
					'api_key'    => $parsed['api_key'],
					'status'     => 'active',
					'updated_at' => current_time( 'mysql' ),
				)
			);
			return $existing->id;
		}

		// Add new connection.
		$connection_id = $this->connections_db->add_connection(
			array(
				'mode'            => 'client',
				'connection_name' => $name ?: $test['server_name'] ?? __( 'Remote Server', 'analogwp-library' ),
				'site_id'         => $parsed['site_id'],
				'server_url'      => $parsed['server_url'],
				'api_key'         => $parsed['api_key'],
				'template_count'  => $test['template_count'] ?? 0,
				'status'          => 'active',
			)
		);

		if ( $connection_id ) {
			// Initial sync.
			$this->sync_connection( $connection_id );
		}

		return $connection_id;
	}

	/**
	 * Remove a server connection.
	 *
	 * @param int $connection_id Connection ID.
	 * @return bool
	 */
	public function remove_connection( $connection_id ) {
		// Clear cache.
		$this->template_cache->clear_cache( $connection_id );

		// Delete connection.
		return $this->connections_db->delete_connection( $connection_id );
	}

	/**
	 * Get a connection by ID.
	 *
	 * @param int $connection_id Connection ID.
	 * @return object|null
	 */
	public function get_connection( $connection_id ) {
		global $wpdb;

		$table_name = $wpdb->prefix . 'analog_custom_library_connections';

		return $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$table_name} WHERE id = %d", // phpcs:ignore
				$connection_id
			)
		);
	}

	/**
	 * Get all server connections.
	 *
	 * @return array
	 */
	public function get_connections() {
		return $this->connections_db->get_active_servers();
	}

	/**
	 * AJAX handler for syncing remote library.
	 *
	 * @return void
	 */
	public function ajax_sync_library() {
		check_ajax_referer( 'agwp-remote-settings', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'analogwp-library' ) ) );
		}

		$connection_id = isset( $_POST['connection_id'] ) ? absint( $_POST['connection_id'] ) : 0;

		if ( ! $connection_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid connection ID.', 'analogwp-library' ) ) );
		}

		$result = $this->sync_connection( $connection_id );

		if ( false === $result ) {
			wp_send_json_error( array( 'message' => __( 'Failed to sync templates.', 'analogwp-library' ) ) );
		}

		wp_send_json_success(
			array(
				'message' => sprintf(
					/* translators: %d: number of templates */
					__( 'Successfully synced %d templates.', 'analogwp-library' ),
					count( $result )
				),
				'count'   => count( $result ),
			)
		);
	}

	/**
	 * Get Remote Library instance.
	 *
	 * @return Remote_Library
	 */
	public function remote_library() {
		return $this->remote_library;
	}

	/**
	 * Get Template Cache instance.
	 *
	 * @return Template_Cache
	 */
	public function template_cache() {
		return $this->template_cache;
	}
}
