<?php
/**
 * Reports Admin Page.
 *
 * Registers the Reports admin page and enqueues the React app.
 *
 * @package AnalogWP\CustomLibrary\Pro
 */

namespace AnalogWP\CustomLibrary\Pro\Analytics;

defined( 'ABSPATH' ) || exit;

use AnalogWP\CustomLibrary\Plugin;
use AnalogWP\CustomLibrary\Pro\Remote\Mode_Manager;

/**
 * Reports Page class.
 */
class Reports_Page {

	/**
	 * Page slug.
	 */
	const PAGE_SLUG = 'analog-reports';

	/**
	 * Parent menu slug.
	 */
	const PARENT_SLUG = 'agwp-custom-library';

	/**
	 * Singleton instance.
	 *
	 * @var Reports_Page
	 */
	private static $instance = null;

	/**
	 * Get singleton instance.
	 *
	 * @return Reports_Page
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
		$this->register_hooks();
	}

	/**
	 * Register WordPress hooks.
	 *
	 * @return void
	 */
	private function register_hooks() {
		add_action( 'admin_menu', array( $this, 'register_menu' ), 99 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
	}

	/**
	 * Register the Reports submenu page.
	 *
	 * @return void
	 */
	public function register_menu() {
		// Hide Reports in Client mode (clients don't have their own import data).
		$mode_manager = Mode_Manager::get_instance();
		if ( $mode_manager->is_client() ) {
			return;
		}

		add_submenu_page(
			self::PARENT_SLUG,
			__( 'Reports', 'analogwp-library' ),
			__( 'Reports', 'analogwp-library' ),
			'edit_posts',
			self::PAGE_SLUG,
			array( $this, 'render_page' )
		);
	}

	/**
	 * Render the admin page.
	 *
	 * @return void
	 */
	public function render_page() {
		?>
		<div class="wrap">
			<div id="agwp-pro-admin-app"></div>
		</div>
		<?php
	}

	/**
	 * Enqueue scripts and styles for the admin app.
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 * @return void
	 */
	public function enqueue_scripts( $hook_suffix ) {
		// Only load on our page. Use strpos for the page slug since the hook prefix
		// changes dynamically based on the parent menu title (Plugin public name).
		if ( false === strpos( $hook_suffix, '_page_' . self::PAGE_SLUG ) ) {
			return;
		}

		$asset_file = AGWP_LIBRARY_PLUGIN_DIR . 'assets/pro/js/admin-app/index.asset.php';

		if ( ! file_exists( $asset_file ) ) {
			// Development mode - show message.
			add_action(
				'admin_notices',
				function () {
					?>
					<div class="notice notice-warning">
						<p><?php esc_html_e( 'Please run npm run build-app or npm run dev-app to build the admin app assets.', 'analogwp-library' ); ?></p>
					</div>
					<?php
				}
			);
			return;
		}

		$asset = include $asset_file;

		// Enqueue the app script.
		wp_enqueue_script(
			'agwp-pro-admin-app',
			AGWP_LIBRARY_PLUGIN_URL . 'assets/pro/js/admin-app/index.js',
			$asset['dependencies'],
			$asset['version'],
			true
		);

		// Enqueue the app styles.
		wp_enqueue_style(
			'agwp-pro-admin-app',
			AGWP_LIBRARY_PLUGIN_URL . 'assets/pro/js/admin-app/index.css',
			array( 'wp-components' ),
			$asset['version']
		);

		// Localize script data.
		$mode_manager = Mode_Manager::get_instance();

		wp_localize_script(
			'agwp-pro-admin-app',
			'agwpProAdmin',
			array(
				'apiUrl'            => rest_url( 'agwp-library-pro/v1' ),
				'nonce'             => wp_create_nonce( 'wp_rest' ),
				'adminUrl'          => admin_url(),
				'pluginUrl'         => AGWP_LIBRARY_PLUGIN_URL,
				'currentUser'       => array(
					'id'      => get_current_user_id(),
					'name'    => wp_get_current_user()->display_name,
					'isAdmin' => current_user_can( 'manage_options' ),
				),
				'mode'              => $mode_manager->get_mode(),
				'isServer'          => $mode_manager->is_server(),
				'isClient'          => $mode_manager->is_client(),
				'remoteSettingsUrl' => admin_url( 'admin.php?page=agwp-custom-library&tab=remote' ),
				'initialRoute'      => 'reports',
				'pluginPublicName'  => Plugin::get_plugin_public_name(),
			)
		);

		// Set script translations.
		wp_set_script_translations(
			'agwp-pro-admin-app',
			'analogwp-library',
			AGWP_LIBRARY_PLUGIN_DIR . 'languages'
		);
	}

	/**
	 * Get the page URL.
	 *
	 * @param string $hash Optional hash to append.
	 * @return string
	 */
	public static function get_url( $hash = '' ) {
		$url = admin_url( 'admin.php?page=' . self::PAGE_SLUG );
		if ( $hash ) {
			$url .= '#' . ltrim( $hash, '#' );
		}
		return $url;
	}
}
