<?php
/**
 * Features that used to ship in Custom Library Pro.
 *
 * Ported from Custom Library Pro 2.1.0. Option keys, database tables, REST
 * routes and script handles are unchanged, so existing settings, remote
 * connections and import reports keep working.
 *
 * @package AnalogWP\CustomLibrary\Pro
 * @since 2.6.0
 */

namespace AnalogWP\CustomLibrary\Pro;

use function AnalogWP\CustomLibrary\Pro\Settings\elementor_enqueue_scripts;

defined( 'ABSPATH' ) || exit;

/**
 * Loads the former Pro features.
 */
final class Features {
	/**
	 * Whether the features were loaded in this request.
	 *
	 * @var bool
	 */
	private static $loaded = false;

	/**
	 * Whether the features were loaded in this request.
	 *
	 * @return bool
	 */
	public static function is_loaded() {
		return self::$loaded;
	}

	/**
	 * Boot the features.
	 *
	 * @return void
	 */
	public static function load() {
		if ( self::$loaded ) {
			return;
		}

		// Old Custom Library Pro is still set to boot (or already booted) in this request;
		// let it run alone so the two copies never both register their hooks.
		if ( has_action( 'plugins_loaded', 'agwp_cl_pro_load_plugin' ) || class_exists( '\AnalogWP\CustomLibraryPro\Plugin', false ) ) {
			return;
		}

		self::$loaded = true;

		$dir = AGWP_LIBRARY_PLUGIN_DIR . 'inc/pro/';

		require_once $dir . 'Settings/settings-helpers.php';
		require_once $dir . 'class-database-upgrader.php';

		add_action( 'admin_init', array( new Database_Upgrader(), 'init' ) );

		self::init_remote_library();
		self::init_analytics();

		add_action( 'init', array( __CLASS__, 'admin_includes' ) );
		add_action( 'elementor/editor/before_enqueue_scripts', array( __CLASS__, 'enqueue_editor_scripts' ) );
		add_action( 'elementor/preview/enqueue_styles', array( __CLASS__, 'enqueue_editor_scripts' ) );
	}

	/**
	 * Remote Library (Server/Client mode).
	 *
	 * @return void
	 */
	private static function init_remote_library() {
		$dir = AGWP_LIBRARY_PLUGIN_DIR . 'inc/pro/';

		require_once $dir . 'Remote/class-mode-manager.php';
		require_once $dir . 'Remote/class-connection-key.php';
		require_once $dir . 'Core/Data/class-connections-db.php';

		require_once $dir . 'Remote/Server/class-server-manager.php';
		require_once $dir . 'Remote/Server/class-server-api.php';
		require_once $dir . 'Remote/Server/class-server-auth.php';
		require_once $dir . 'Remote/Server/class-client-tracker.php';

		require_once $dir . 'Remote/Client/class-client-manager.php';
		require_once $dir . 'Remote/Client/class-remote-library.php';
		require_once $dir . 'Remote/Client/class-template-cache.php';

		require_once $dir . 'Remote/class-connections-page.php';
		require_once $dir . 'Remote/class-connections-api.php';

		$mode_manager = Remote\Mode_Manager::get_instance();

		// Connections page (only shown in Server/Client mode).
		Remote\Connections_Page::get_instance();

		add_action( 'rest_api_init', array( __CLASS__, 'register_connections_routes' ) );

		if ( $mode_manager->is_server() ) {
			Remote\Server\Server_Manager::get_instance()->init();
		} elseif ( $mode_manager->is_client() ) {
			Remote\Client\Client_Manager::get_instance()->init();
		}
	}

	/**
	 * Import reports. Only in Standalone and Server modes; in Client mode
	 * imports are tracked on the server.
	 *
	 * @return void
	 */
	private static function init_analytics() {
		if ( Remote\Mode_Manager::get_instance()->is_client() ) {
			return;
		}

		$dir = AGWP_LIBRARY_PLUGIN_DIR . 'inc/pro/';

		require_once $dir . 'Analytics/class-import-tracker-db.php';
		require_once $dir . 'Analytics/class-import-tracker.php';
		require_once $dir . 'Analytics/class-analytics-api.php';
		require_once $dir . 'Analytics/class-reports-page.php';

		Analytics\Import_Tracker::get_instance();
		Analytics\Reports_Page::get_instance();

		add_action( 'rest_api_init', array( __CLASS__, 'register_analytics_routes' ) );
	}

	/**
	 * Register the Connections REST routes.
	 *
	 * @return void
	 */
	public static function register_connections_routes() {
		( new Remote\Connections_API() )->register_routes();
	}

	/**
	 * Register the Reports REST routes.
	 *
	 * @return void
	 */
	public static function register_analytics_routes() {
		( new Analytics\Analytics_API() )->register_routes();
	}

	/**
	 * Admin-only settings screens.
	 *
	 * @return void
	 */
	public static function admin_includes() {
		if ( ! is_admin() ) {
			return;
		}

		$dir = AGWP_LIBRARY_PLUGIN_DIR . 'inc/pro/';

		require_once $dir . 'Elementor/class-importer-exporter.php';

		// Extensions of the existing settings tabs.
		require_once $dir . 'Settings/Tabs/class-extend-general.php';
		require_once $dir . 'Settings/Tabs/class-extend-design.php';
		require_once $dir . 'Settings/Tabs/class-extend-tools.php';

		// Remote Library and Reports tabs.
		include $dir . 'Settings/Tabs/class-settings-remote.php';
		include $dir . 'Settings/Tabs/class-settings-reports.php';
	}

	/**
	 * Editor and preview styles (carries the library styling options inline).
	 *
	 * @return void
	 */
	public static function enqueue_editor_scripts() {
		wp_enqueue_style( 'analog-custom-library-pro-elementor-modal', AGWP_LIBRARY_PLUGIN_URL . 'assets/pro/css/elementor-modal.css', array( 'dashicons' ), filemtime( AGWP_LIBRARY_PLUGIN_DIR . 'assets/pro/css/elementor-modal.css' ) );

		elementor_enqueue_scripts();
	}
}
