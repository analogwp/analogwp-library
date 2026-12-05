<?php
/**
 * Extends Custom Library's Tools tab at settings.
 *
 * @package AnalogWP\CustomLibrary\Pro\Settings
 * @subpackage AnalogWP\CustomLibrary\Settings
 */

namespace AnalogWP\CustomLibrary\Pro\Settings\Tabs;

use AnalogWP\CustomLibrary\Plugin;
use AnalogWP\CustomLibrary\Settings\Admin_Settings;
use AnalogWP\CustomLibrary\Pro\Elementor\Importer_Exporter;
use Elementor\Utils;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( '\AnalogWP\CustomLibrary\Settings\Admin_Settings' ) && ! class_exists( '\AnalogWP\CustomLibrary\Settings\Tabs\Tools' ) ) {
	return;
}

/**
 * Extend Tools tab settings.
 */
class Extend_Tools {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_filter( 'analog_custom_library_get_settings_tools', array( $this, 'get_settings' ) );

		// Hook into settings page save_action for catching and handling templates import.
		add_action( 'analog_custom_library_settings_pages', array( $this, 'handle_templates_import' ) );

		// Hook at export ajax action.
		add_action( 'wp_ajax_' . Importer_Exporter::BULK_EXPORT_ACTION, array( $this, 'export_multiple_templates' ) );
	}

	/**
	 * Get settings array.
	 *
	 * @param array $settings Settings.
	 * @return array
	 */
	public function get_settings( $settings = array() ) {

		$extended_settings = apply_filters(
			'analog_custom_library_pro_tools_settings',
			array(
				array(
					'type'  => 'title',
					'title' => esc_html__( 'Templates Importer', 'analogwp-library' ),
					'id'    => 'analog_custom_library_pro_import_templates_title',
				),
				array(
					'type' => 'import-templates',
					'desc' => esc_html__( 'Imports .json or .zip files exported only via the Custom Library Pro templates exporter.', 'analogwp-library' ),
					'id'   => 'analog_custom_library_pro_import_templates',
				),
				array(
					'type' => 'sectionend',
					'id'   => 'analog_custom_library_pro_import_templates_title',
				),
				array(
					'type'  => 'title',
					'title' => esc_html__( 'Templates Exporter', 'analogwp-library' ),
					'id'    => 'analog_custom_library_pro_export_templates_title',
				),
				array(
					'type' => 'export-templates',
					'desc' => esc_html__( 'Exports all the templates published and available in the Custom Library.', 'analogwp-library' ),
					'id'   => 'analog_custom_library_pro_export_templates',
				),
				array(
					'type' => 'sectionend',
					'id'   => 'analog_custom_library_pro_export_templates_title',
				),
			)
		);

		$settings = array_merge( $settings, $extended_settings );

		return $settings;
	}

	/**
	 * Handle templates import.
	 *
	 * @param array $settings An array of settings tabs.
	 *
	 * @return void
	 */
	public function handle_templates_import() {
		if ( ! empty( $_POST ) && isset( $_POST['action'] ) && 'analog_custom_library_templates_import' === sanitize_key( wp_unslash( $_POST['action'] ) ) ) {

			check_admin_referer( 'analog_custom_library_templates_import', '_nonce' );

			$local_library = Plugin::elementor()->templates_manager->get_source( 'local' );

			$file = Utils::get_super_global_value( $_FILES, 'file' );

			// Custom importer.
			$importer_exporter = Importer_Exporter::get_instance();
			$imported_items    = $importer_exporter->import_template( $file['name'], $file['tmp_name'], $local_library );

			if ( is_wp_error( $imported_items ) ) {
				Admin_Settings::add_error( 'Failed to import!' );
			}

			Admin_Settings::add_message( 'Templates imported!' );
		}
	}

	/**
	 * Handles the custom library bulk export action.
	 *
	 * @since 1.0.0
	 * @access public
	 */
	public function export_multiple_templates() {
		check_ajax_referer( Importer_Exporter::BULK_EXPORT_ACTION, '_wp_nonce' );

		$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : '';

		if ( Importer_Exporter::BULK_EXPORT_ACTION === $action ) {
			$post_ids          = isset( $_REQUEST['posts'] ) && is_array( $_REQUEST['posts'] ) ? filter_var( wp_unslash( $_REQUEST['posts'] ), FILTER_SANITIZE_NUMBER_INT, FILTER_REQUIRE_ARRAY ) : array();
			$importer_exporter = Importer_Exporter::get_instance();
			$result            = $importer_exporter->export_multiple_templates( $post_ids );

			// If you reach this line, the export failed
			// PHPCS - Not user input.
			wp_die( $result->get_error_message() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}
}

new Extend_Tools();
