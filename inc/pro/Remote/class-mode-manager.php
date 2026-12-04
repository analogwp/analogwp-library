<?php
/**
 * Mode Manager.
 *
 * Manages the operating mode of the Custom Library plugin (standalone, server, client).
 *
 * @package AnalogWP\CustomLibrary\Pro
 */

namespace AnalogWP\CustomLibrary\Pro\Remote;

use AnalogWP\CustomLibrary\Options;

defined( 'ABSPATH' ) || exit;

/**
 * Class Mode_Manager.
 *
 * Singleton class that manages the current operating mode of the plugin.
 */
class Mode_Manager {

	/**
	 * Operating mode constants.
	 */
	const MODE_STANDALONE = 'standalone';
	const MODE_SERVER     = 'server';
	const MODE_CLIENT     = 'client';

	/**
	 * Option key for storing the mode.
	 */
	const MODE_OPTION_KEY = 'remote_mode';

	/**
	 * Singleton instance.
	 *
	 * @var Mode_Manager|null
	 */
	private static $instance = null;

	/**
	 * Current mode cache.
	 *
	 * @var string|null
	 */
	private $current_mode = null;

	/**
	 * Options instance.
	 *
	 * @var Options
	 */
	private $options;

	/**
	 * Get singleton instance.
	 *
	 * @return Mode_Manager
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
		$this->options = Options::get_instance();
	}

	/**
	 * Initialize mode-specific components.
	 *
	 * @return void
	 */
	public function init() {
		$mode = $this->get_mode();

		switch ( $mode ) {
			case self::MODE_SERVER:
				$this->init_server_mode();
				break;
			case self::MODE_CLIENT:
				$this->init_client_mode();
				break;
			case self::MODE_STANDALONE:
			default:
				// Standalone mode - no additional initialization needed.
				break;
		}

		/**
		 * Fires after mode-specific initialization.
		 *
		 * @param string $mode The current operating mode.
		 */
		do_action( 'analog_custom_library_mode_initialized', $mode );
	}

	/**
	 * Get the current operating mode.
	 *
	 * @param bool $force_refresh Whether to bypass the cache.
	 * @return string One of: standalone, server, client.
	 */
	public function get_mode( $force_refresh = false ) {
		if ( $force_refresh || null === $this->current_mode ) {
			$mode = $this->options->get( self::MODE_OPTION_KEY );

			// Validate mode.
			if ( ! in_array( $mode, $this->get_available_modes(), true ) ) {
				$mode = self::MODE_STANDALONE;
			}

			$this->current_mode = $mode;
		}

		return $this->current_mode;
	}

	/**
	 * Clear the cached mode value.
	 *
	 * Useful after settings are saved to ensure fresh value is read.
	 *
	 * @return void
	 */
	public function clear_cache() {
		$this->current_mode = null;
	}

	/**
	 * Set the operating mode.
	 *
	 * @param string $mode One of: standalone, server, client.
	 * @return bool True on success, false on failure.
	 */
	public function set_mode( $mode ) {
		if ( ! in_array( $mode, $this->get_available_modes(), true ) ) {
			return false;
		}

		$old_mode = $this->get_mode();

		if ( $old_mode === $mode ) {
			return true; // No change needed.
		}

		$this->options->set( self::MODE_OPTION_KEY, $mode );
		$this->current_mode = $mode;

		/**
		 * Fires when the operating mode changes.
		 *
		 * @param string $mode     The new mode.
		 * @param string $old_mode The previous mode.
		 */
		do_action( 'analog_custom_library_mode_changed', $mode, $old_mode );

		return true;
	}

	/**
	 * Get available operating modes.
	 *
	 * @return array List of valid modes.
	 */
	public function get_available_modes() {
		return array(
			self::MODE_STANDALONE,
			self::MODE_SERVER,
			self::MODE_CLIENT,
		);
	}

	/**
	 * Get mode labels for UI.
	 *
	 * @return array Associative array of mode => label.
	 */
	public function get_mode_labels() {
		return array(
			self::MODE_STANDALONE => __( 'Standalone', 'analogwp-library' ),
			self::MODE_SERVER     => __( 'Server', 'analogwp-library' ),
			self::MODE_CLIENT     => __( 'Client', 'analogwp-library' ),
		);
	}

	/**
	 * Get mode descriptions for UI.
	 *
	 * @return array Associative array of mode => description.
	 */
	public function get_mode_descriptions() {
		return array(
			self::MODE_STANDALONE => __( 'Local library only. Templates are stored and used on this site only.', 'analogwp-library' ),
			self::MODE_SERVER     => __( 'Share your library with other sites. Generate a connection code for clients to connect.', 'analogwp-library' ),
			self::MODE_CLIENT     => __( 'Connect to a remote library server to access templates from another site.', 'analogwp-library' ),
		);
	}

	/**
	 * Check if currently in standalone mode.
	 *
	 * @return bool
	 */
	public function is_standalone() {
		return self::MODE_STANDALONE === $this->get_mode();
	}

	/**
	 * Check if currently in server mode.
	 *
	 * @return bool
	 */
	public function is_server() {
		return self::MODE_SERVER === $this->get_mode();
	}

	/**
	 * Check if currently in client mode.
	 *
	 * @return bool
	 */
	public function is_client() {
		return self::MODE_CLIENT === $this->get_mode();
	}

	/**
	 * Initialize server mode components.
	 *
	 * @return void
	 */
	private function init_server_mode() {
		// Server mode components will be loaded here.
		if ( class_exists( 'AnalogWP\CustomLibrary\Pro\Remote\Server\Server_Manager' ) ) {
			Server\Server_Manager::get_instance()->init();
		}
	}

	/**
	 * Initialize client mode components.
	 *
	 * @return void
	 */
	private function init_client_mode() {
		// Client mode components will be loaded here.
		if ( class_exists( 'AnalogWP\CustomLibrary\Pro\Remote\Client\Client_Manager' ) ) {
			Client\Client_Manager::get_instance()->init();
		}
	}

	/**
	 * Get unique site identifier.
	 *
	 * @return string 8-character hex hash of the site URL.
	 */
	public function get_site_id() {
		$site_url = get_site_url();
		return substr( hash( 'sha256', $site_url ), 0, 8 );
	}

	/**
	 * Check if the plugin can switch to a specific mode.
	 *
	 * @param string $mode The mode to switch to.
	 * @return bool|WP_Error True if can switch, WP_Error with reason if not.
	 */
	public function can_switch_to( $mode ) {
		// Validate mode.
		if ( ! in_array( $mode, $this->get_available_modes(), true ) ) {
			return new \WP_Error(
				'invalid_mode',
				__( 'Invalid operating mode specified.', 'analogwp-library' )
			);
		}

		// Check for HTTPS when switching to server mode (allow HTTP only in development).
		$allow_http = defined( 'AGWP_ALLOW_HTTP' ) && AGWP_ALLOW_HTTP
			&& ( ( defined( 'WP_DEBUG' ) && WP_DEBUG ) || 'local' === wp_get_environment_type() || 'development' === wp_get_environment_type() );

		if ( self::MODE_SERVER === $mode && ! is_ssl() && ! $allow_http ) {
			return new \WP_Error(
				'https_required',
				__( 'Server mode requires HTTPS. Please ensure your site uses SSL.', 'analogwp-library' )
			);
		}

		/**
		 * Filter whether the mode can be switched.
		 *
		 * @param bool|WP_Error $can_switch True if can switch, WP_Error if not.
		 * @param string        $mode       The target mode.
		 */
		return apply_filters( 'analog_custom_library_can_switch_mode', true, $mode );
	}
}
