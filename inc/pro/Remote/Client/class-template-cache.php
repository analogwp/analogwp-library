<?php
/**
 * Template Cache.
 *
 * Handles caching of remote templates.
 *
 * @package AnalogWP\CustomLibrary\Pro
 */

namespace AnalogWP\CustomLibrary\Pro\Remote\Client;

defined( 'ABSPATH' ) || exit;

/**
 * Class Template_Cache.
 *
 * Caches remote templates locally.
 */
class Template_Cache {

	/**
	 * Cache expiry time in seconds.
	 */
	const CACHE_EXPIRY = 3600; // 1 hour.

	/**
	 * Cache prefix for transients.
	 */
	const CACHE_PREFIX = 'agwp_remote_tpl_';

	/**
	 * Full template cache prefix.
	 */
	const TEMPLATE_PREFIX = 'agwp_remote_full_';

	/**
	 * Category tree cache prefix.
	 */
	const CATEGORY_PREFIX = 'agwp_remote_cat_';

	/**
	 * Constructor.
	 */
	public function __construct() {}

	/**
	 * Get cached templates for a connection.
	 *
	 * @param int $connection_id Connection ID.
	 * @return array|false Templates array or false if not cached.
	 */
	public function get_cached_templates( $connection_id ) {
		$cache_key = self::CACHE_PREFIX . $connection_id;
		$cached    = get_transient( $cache_key );

		if ( false === $cached ) {
			return false;
		}

		return $cached;
	}

	/**
	 * Cache templates for a connection.
	 *
	 * @param int   $connection_id Connection ID.
	 * @param array $templates     Templates array.
	 * @param int   $expiry        Optional cache expiry in seconds.
	 * @return bool
	 */
	public function cache_templates( $connection_id, $templates, $expiry = null ) {
		if ( null === $expiry ) {
			$expiry = self::CACHE_EXPIRY;
		}

		/**
		 * Filter the cache expiry time for remote templates.
		 *
		 * @param int $expiry        Expiry time in seconds.
		 * @param int $connection_id Connection ID.
		 */
		$expiry = apply_filters( 'analog_custom_library_remote_cache_expiry', $expiry, $connection_id );

		$cache_key = self::CACHE_PREFIX . $connection_id;
		return set_transient( $cache_key, $templates, $expiry );
	}

	/**
	 * Get cached category tree for a connection.
	 *
	 * @param int $connection_id Connection ID.
	 * @return array|false Category tree array or false if not cached.
	 */
	public function get_cached_categories( $connection_id ) {
		$cache_key = self::CATEGORY_PREFIX . $connection_id;
		$cached    = get_transient( $cache_key );

		return false === $cached ? false : $cached;
	}

	/**
	 * Cache category tree for a connection.
	 *
	 * @param int   $connection_id Connection ID.
	 * @param array $categories    Category tree array.
	 * @param int   $expiry        Optional cache expiry in seconds.
	 * @return bool
	 */
	public function cache_categories( $connection_id, $categories, $expiry = null ) {
		if ( null === $expiry ) {
			$expiry = self::CACHE_EXPIRY;
		}

		/** This filter is documented in class-template-cache.php */
		$expiry = apply_filters( 'analog_custom_library_remote_cache_expiry', $expiry, $connection_id );

		$cache_key = self::CATEGORY_PREFIX . $connection_id;
		return set_transient( $cache_key, $categories, $expiry );
	}

	/**
	 * Get a cached single template.
	 *
	 * @param int $connection_id Connection ID.
	 * @param int $template_id   Template ID.
	 * @return array|false Template data or false if not cached.
	 */
	public function get_cached_template( $connection_id, $template_id ) {
		$cache_key = self::TEMPLATE_PREFIX . $connection_id . '_' . $template_id;
		return get_transient( $cache_key );
	}

	/**
	 * Cache a single template.
	 *
	 * @param int   $connection_id Connection ID.
	 * @param int   $template_id   Template ID.
	 * @param array $template      Template data.
	 * @param int   $expiry        Optional cache expiry.
	 * @return bool
	 */
	public function cache_template( $connection_id, $template_id, $template, $expiry = null ) {
		if ( null === $expiry ) {
			$expiry = self::CACHE_EXPIRY * 2; // Cache full templates longer.
		}

		$cache_key = self::TEMPLATE_PREFIX . $connection_id . '_' . $template_id;
		return set_transient( $cache_key, $template, $expiry );
	}

	/**
	 * Clear cache for a connection.
	 *
	 * @param int $connection_id Connection ID.
	 * @return void
	 */
	public function clear_cache( $connection_id ) {
		// Clear templates list cache.
		delete_transient( self::CACHE_PREFIX . $connection_id );

		// Clear category tree cache.
		delete_transient( self::CATEGORY_PREFIX . $connection_id );

		// Clear individual template caches.
		$this->clear_template_caches( $connection_id );
	}

	/**
	 * Clear all remote template caches.
	 *
	 * @return void
	 */
	public function clear_all_caches() {
		global $wpdb;

		// Delete all transients matching our prefix.
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s",
				'_transient_' . self::CACHE_PREFIX . '%',
				'_transient_' . self::TEMPLATE_PREFIX . '%',
				'_transient_' . self::CATEGORY_PREFIX . '%'
			)
		); // phpcs:ignore

		// Also delete timeout entries.
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s",
				'_transient_timeout_' . self::CACHE_PREFIX . '%',
				'_transient_timeout_' . self::TEMPLATE_PREFIX . '%',
				'_transient_timeout_' . self::CATEGORY_PREFIX . '%'
			)
		); // phpcs:ignore
	}

	/**
	 * Clear individual template caches for a connection.
	 *
	 * @param int $connection_id Connection ID.
	 * @return void
	 */
	private function clear_template_caches( $connection_id ) {
		global $wpdb;

		$prefix = self::TEMPLATE_PREFIX . $connection_id . '_';

		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
				'_transient_' . $prefix . '%'
			)
		); // phpcs:ignore

		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
				'_transient_timeout_' . $prefix . '%'
			)
		); // phpcs:ignore
	}

	/**
	 * Check if cache is stale.
	 *
	 * @param int $connection_id Connection ID.
	 * @return bool
	 */
	public function is_cache_stale( $connection_id ) {
		$cache_key = self::CACHE_PREFIX . $connection_id;
		$timeout   = get_option( '_transient_timeout_' . $cache_key );

		if ( false === $timeout ) {
			return true;
		}

		// Consider stale if expires within 5 minutes.
		return ( $timeout - time() ) < 300;
	}

	/**
	 * Get cache info for a connection.
	 *
	 * @param int $connection_id Connection ID.
	 * @return array
	 */
	public function get_cache_info( $connection_id ) {
		$cache_key = self::CACHE_PREFIX . $connection_id;
		$timeout   = get_option( '_transient_timeout_' . $cache_key );
		$cached    = $this->get_cached_templates( $connection_id );

		return array(
			'has_cache'      => false !== $cached,
			'template_count' => is_array( $cached ) ? count( $cached ) : 0,
			'expires_at'     => $timeout ? gmdate( 'Y-m-d H:i:s', $timeout ) : null,
			'is_stale'       => $this->is_cache_stale( $connection_id ),
		);
	}

	/**
	 * Pre-warm cache by fetching all templates.
	 *
	 * @param int    $connection_id Connection ID.
	 * @param object $connection    Connection object.
	 * @return bool
	 */
	public function warm_cache( $connection_id, $connection ) {
		$remote_library = new Remote_Library( $this );
		$templates      = $remote_library->fetch_templates( $connection );

		if ( is_wp_error( $templates ) ) {
			return false;
		}

		return $this->cache_templates( $connection_id, $templates );
	}
}
