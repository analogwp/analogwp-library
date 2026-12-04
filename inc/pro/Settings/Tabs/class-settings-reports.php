<?php
/**
 * Reports Settings Tab.
 *
 * Settings for template import tracking and reports.
 *
 * @package AnalogWP\CustomLibrary\Pro
 */

namespace AnalogWP\CustomLibrary\Pro\Settings\Tabs;

use AnalogWP\CustomLibrary\Settings\Settings_Page;
use AnalogWP\CustomLibrary\Options;
use AnalogWP\CustomLibrary\Pro\Remote\Mode_Manager;

defined( 'ABSPATH' ) || exit;

/**
 * Class Reports.
 *
 * Reports settings tab for template import tracking configuration.
 */
class Reports extends Settings_Page {

	/**
	 * Option key for tracking enabled.
	 */
	const OPTION_TRACKING_ENABLED = 'reports_tracking_enabled';

	/**
	 * Option key for auto-delete retention.
	 */
	const OPTION_AUTO_DELETE_AFTER = 'reports_auto_delete_after';

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->id    = 'reports';
		$this->label = __( 'Reports', 'analogwp-library' );

		parent::__construct();

		// Register custom field type for the notice.
		// add_action( 'analog_custom_library_admin_field_reports_notice', array( $this, 'render_notice_field' ) );
	}

	/**
	 * Render the development notice field.
	 *
	 * @param array $value Field value.
	 * @return void
	 */
	public function render_notice_field( $value ) {
		?>
		<tr valign="top">
			<td colspan="2" style="padding-left: 0;">
				<div class="notice notice-info inline" style="margin: 0 0 15px;">
					<p>
						<strong><?php esc_html_e( 'Coming Soon:', 'analogwp-library' ); ?></strong>
						<?php esc_html_e( 'The Reports page is currently under development and will be launched soon. You can configure tracking settings below in the meantime, this data never leaves your site and is used solely for generating reports.', 'analogwp-library' ); ?>
					</p>
				</div>
			</td>
		</tr>
		<?php
	}

	/**
	 * Add this page to settings.
	 *
	 * Hide tab in Client mode since Reports doesn't work there.
	 *
	 * @param array $pages List of existing pages.
	 * @return array
	 */
	public function add_settings_page( $pages ) {
		// Don't show Reports tab in Client mode.
		$mode_manager = Mode_Manager::get_instance();
		if ( $mode_manager->is_client() ) {
			return $pages;
		}

		$pages[ $this->id ] = $this->label;

		return $pages;
	}

	/**
	 * Get settings array.
	 *
	 * @param string $current_section Current section ID.
	 * @return array
	 */
	public function get_settings( $current_section = '' ) {
		$settings = array(
			array(
				'title' => '',
				'desc'  => esc_html__( 'Configure template import tracking and data retention settings. (Reports are not available in Remote Library >> Client mode.)', 'analogwp-library' ),
				'type'  => 'title',
				'id'    => 'analog_custom_library_reports_settings_title',
			),
			array(
				'id'   => 'reports_notice',
				'type' => 'reports_notice',
			),
			array(
				'type' => 'sectionend',
				'id'   => 'analog_custom_library_reports_settings_title',
			),
			array(
				'title' => esc_html__( 'Enable Import Tracking', 'analogwp-library' ),
				'desc'  => esc_html__( 'This data is strictly stored on your site and never leaves your site.', 'analogwp-library' ),
				'type'  => 'title',
				'id'    => 'analog_custom_library_reports_enable',
			),
			array(
				'id'      => self::OPTION_TRACKING_ENABLED,
				'title'   => '',
				'type'    => 'checkbox',
				'default' => true,
				'desc'    => esc_html__( 'Track template imports to generate reports and analytics.', 'analogwp-library' ),
			),
			array(
				'type' => 'sectionend',
				'id'   => 'analog_custom_library_reports_enable',
			),
			array(
				'title' => esc_html__( 'Auto-delete records after', 'analogwp-library' ),
				'desc'  => esc_html__( 'Automatically delete import records older than the selected time period. Default is 1 year.', 'analogwp-library' ),
				'type'  => 'title',
				'id'    => 'analog_custom_library_reports_selfcleanup',
			),
			array(
				'id'      => self::OPTION_AUTO_DELETE_AFTER,
				'title'   => '',
				'type'    => 'select',
				'default' => '1_year',
				'options' => array(
					'1_week'  => esc_html__( '1 Week', 'analogwp-library' ),
					'1_month' => esc_html__( '1 Month', 'analogwp-library' ),
					'3_month' => esc_html__( '3 Months', 'analogwp-library' ),
					'1_year'  => esc_html__( '1 Year', 'analogwp-library' ),
					'never'   => esc_html__( 'Never', 'analogwp-library' ),
				),
			),
			array(
				'type' => 'sectionend',
				'id'   => 'analog_custom_library_reports_selfcleanup',
			),
		);

		return apply_filters( 'analog_custom_library_reports_settings', $settings );
	}

	/**
	 * Check if tracking is enabled.
	 *
	 * @return bool
	 */
	public static function is_tracking_enabled() {
		$options = Options::get_instance();
		if ( ! $options->has( self::OPTION_TRACKING_ENABLED ) ) {
			return true; // Default to enabled.
		}

		return $options->get( self::OPTION_TRACKING_ENABLED );
	}

	/**
	 * Get auto-delete retention period in days.
	 *
	 * @return int|null Number of days, or null for never.
	 */
	public static function get_retention_days() {
		$retention_map = array(
			'1_week'  => 7,
			'1_month' => 30,
			'3_month' => 90,
			'1_year'  => 365,
			'never'   => null,
		);

		$options = Options::get_instance();
		if ( ! $options->has( self::OPTION_AUTO_DELETE_AFTER ) ) {
			return 365; // Default to 1 year.
		}

		$value = $options->get( self::OPTION_AUTO_DELETE_AFTER );
		return $retention_map[ $value ] ?? 365;
	}
}
// Initialize the settings tab.
return new Reports();