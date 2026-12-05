<?php
/**
 * Server Manager.
 *
 * Main orchestrator for Server mode functionality.
 *
 * @package AnalogWP\CustomLibrary\Pro
 */

namespace AnalogWP\CustomLibrary\Pro\Remote\Server;

use AnalogWP\CustomLibrary\Pro\Remote\Mode_Manager;
use AnalogWP\CustomLibrary\Pro\Remote\Connection_Key;

defined( 'ABSPATH' ) || exit;

/**
 * Class Server_Manager.
 *
 * Orchestrates server mode components.
 */
class Server_Manager {

	/**
	 * Singleton instance.
	 *
	 * @var Server_Manager|null
	 */
	private static $instance = null;

	/**
	 * Server API instance.
	 *
	 * @var Server_API|null
	 */
	private $api = null;

	/**
	 * Server Auth instance.
	 *
	 * @var Server_Auth|null
	 */
	private $auth = null;

	/**
	 * Client Tracker instance.
	 *
	 * @var Client_Tracker|null
	 */
	private $tracker = null;

	/**
	 * Get singleton instance.
	 *
	 * @return Server_Manager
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
	private function __construct() {}

	/**
	 * Initialize server mode.
	 *
	 * @return void
	 */
	public function init() {
		// Only initialize if in server mode.
		if ( ! Mode_Manager::get_instance()->is_server() ) {
			return;
		}

		// Initialize components.
		$this->auth    = new Server_Auth();
		$this->api     = new Server_API( $this->auth );
		$this->tracker = new Client_Tracker();

		// Register hooks.
		$this->register_hooks();

		/**
		 * Fires when server mode is initialized.
		 */
		do_action( 'analog_custom_library_server_initialized' );
	}

	/**
	 * Register server-specific hooks.
	 *
	 * @return void
	 */
	private function register_hooks() {
		// Initialize REST API.
		add_action( 'rest_api_init', array( $this->api, 'register_routes' ) );

		// Track successful syncs.
		add_action( 'analog_custom_library_server_sync_success', array( $this->tracker, 'log_sync' ), 10, 2 );
	}

	/**
	 * Get API instance.
	 *
	 * @return Server_API
	 */
	public function api() {
		return $this->api;
	}

	/**
	 * Get Auth instance.
	 *
	 * @return Server_Auth
	 */
	public function auth() {
		return $this->auth;
	}

	/**
	 * Get Tracker instance.
	 *
	 * @return Client_Tracker
	 */
	public function tracker() {
		return $this->tracker;
	}

	/**
	 * Check if server mode is active and properly configured.
	 *
	 * @return bool
	 */
	public function is_configured() {
		$connection_key = Connection_Key::get_instance();
		return ! empty( $connection_key->get_api_key() );
	}
}
