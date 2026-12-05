<?php
/**
 * Retires the separate Custom Library Pro plugin, whose features now ship in Custom Library.
 *
 * Loaded from the main plugin file, before `plugins_loaded`, so it can stop
 * Pro from booting in the same request.
 *
 * @package AnalogWP\CustomLibrary\Pro
 * @since 2.6.0
 */

namespace AnalogWP\CustomLibrary\Pro;

defined( 'ABSPATH' ) || exit;

/**
 * Stops and deactivates old Custom Library Pro, then tells the admin once.
 */
final class Legacy_Pro {
	/**
	 * Option (site option on multisite network deactivation) that queues the notice.
	 */
	const NOTICE_OPTION = 'analog_custom_library_pro_merged_notice';

	/**
	 * Whether Pro was stopped in this request because the built-in features replace it.
	 *
	 * @var bool
	 */
	private static $retiring = false;

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function register() {
		add_action( 'plugins_loaded', array( __CLASS__, 'stop' ), 1 );
		add_action( 'admin_init', array( __CLASS__, 'deactivate' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
		add_action( 'network_admin_notices', array( __CLASS__, 'notice' ) );
	}

	/**
	 * Whether any Custom Library Pro version was loaded in this request.
	 *
	 * Every Pro release defines AGWP_CL_PRO_PLUGIN_BASE in its main file.
	 *
	 * @return bool
	 */
	private static function pro_loaded() {
		return defined( 'AGWP_CL_PRO_PLUGIN_BASE' );
	}

	/**
	 * Keep Pro from booting. Every Pro release loads itself through
	 * `agwp_cl_pro_load_plugin` on `plugins_loaded` (priority 20).
	 *
	 * Only when this plugin can run here: if its WordPress, PHP or Elementor
	 * requirements aren't met, Pro keeps working as before.
	 *
	 * @return void
	 */
	public static function stop() {
		if ( ! self::pro_loaded() || ! agwp_custom_library_requirements_met() ) {
			return;
		}

		self::$retiring = true;

		remove_action( 'plugins_loaded', 'agwp_cl_pro_load_plugin', 20 );
		remove_action( 'admin_notices', 'agwp_cl_pro_fail_load' );
	}

	/**
	 * Deactivate Pro silently (no deactivation hooks), network-wide if it is network active.
	 *
	 * Runs again if someone reactivates Pro.
	 *
	 * @return void
	 */
	public static function deactivate() {
		if ( ! self::pro_loaded() || ! self::$retiring || ! class_exists( Features::class, false ) || ! Features::is_loaded() ) {
			return;
		}

		require_once ABSPATH . 'wp-admin/includes/plugin.php';

		$plugin  = AGWP_CL_PRO_PLUGIN_BASE;
		$network = is_multisite() && is_plugin_active_for_network( $plugin );

		if ( ! $network && ! is_plugin_active( $plugin ) ) {
			return;
		}

		deactivate_plugins( $plugin, true, $network );

		// Pro's Freemius adds links (e.g. "Activate License") later in this admin_init; drop them after it runs.
		add_action( 'admin_init', array( __CLASS__, 'remove_action_links' ), PHP_INT_MAX );

		if ( $network ) {
			update_site_option( self::NOTICE_OPTION, 1 );
		} else {
			update_option( self::NOTICE_OPTION, 1, false );
		}
	}

	/**
	 * Keep only WordPress's own links (Activate, Delete) on the Pro row for the
	 * request that deactivated it, since Pro's code already loaded in that request.
	 *
	 * @return void
	 */
	public static function remove_action_links() {
		remove_all_filters( 'plugin_action_links_' . AGWP_CL_PRO_PLUGIN_BASE );
		remove_all_filters( 'network_admin_plugin_action_links_' . AGWP_CL_PRO_PLUGIN_BASE );
	}

	/**
	 * One-time notice on the Plugins screen.
	 *
	 * @return void
	 */
	public static function notice() {
		$screen = get_current_screen();

		if ( ! $screen || ! in_array( $screen->id, array( 'plugins', 'plugins-network' ), true ) || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		$site    = (bool) get_option( self::NOTICE_OPTION );
		$network = is_multisite() && (bool) get_site_option( self::NOTICE_OPTION );

		if ( ! $site && ! $network ) {
			return;
		}

		if ( $site ) {
			delete_option( self::NOTICE_OPTION );
		}

		if ( $network ) {
			delete_site_option( self::NOTICE_OPTION );
		}

		printf(
			'<div class="notice notice-info is-dismissible"><p><strong>%1$s</strong> %2$s</p></div>',
			esc_html__( 'Custom Library Pro has been deactivated.', 'analogwp-library' ),
			esc_html__( 'All of its features are now part of Custom Library, and your settings are kept, so you can safely delete the Pro plugin.', 'analogwp-library' )
		);
	}
}
