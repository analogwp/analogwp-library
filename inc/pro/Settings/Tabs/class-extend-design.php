<?php
/**
 * Extends Custom Library's Design tab at settings.
 *
 * @package AnalogWP\CustomLibrary\Pro\Settings
 * @subpackage AnalogWP\CustomLibrary\Settings
 */

namespace AnalogWP\CustomLibrary\Pro\Settings\Tabs;

use AnalogWP\CustomLibrary\Options;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( '\AnalogWP\CustomLibrary\Settings\Admin_Settings' ) && ! class_exists( '\AnalogWP\CustomLibrary\Settings\Tabs\Design' ) ) {
	return;
}

/**
 * Extend Design tab settings.
 */
class Extend_Design {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_filter( 'analog_custom_library_get_settings_design', array( $this, 'get_settings' ) );
	}

	/**
	 * Get settings array.
	 *
	 * @param array $settings Settings.
	 * @return array
	 */
	public function get_settings( $settings = array() ) {

		$extended_settings = apply_filters(
			'analog_custom_library_pro_design_settings',
			array(
				array(
					'title'              => __( 'Header colors', 'analogwp-library' ),
					'type'               => 'title',
					'id'                 => 'analog_custom_library_header_colors',
					'custom_style_group' => true,
				),
				array(
					'title'              => __( 'Header Background', 'analogwp-library' ),
					'id'                 => 'header_bg_color',
					'default'            => '#4D45BD',
					'type'               => 'color',
					'alpha'              => true,
					'custom_style_group' => true,
				),
				array(
					'title'              => __( 'Header Text', 'analogwp-library' ),
					'id'                 => 'header_txt_color',
					'default'            => '#ffffff',
					'type'               => 'color',
					'alpha'              => true,
					'custom_style_group' => true,
				),
				array(
					'title'              => __( 'Header Border Bottom', 'analogwp-library' ),
					'id'                 => 'header_border_color',
					'default'            => '#DFDFDF',
					'type'               => 'color',
					'alpha'              => true,
					'custom_style_group' => true,
				),
				array(
					'type' => 'sectionend',
					'id'   => 'analog_custom_library_header_colors',
				),
				array(
					'title'              => __( 'Categories colors', 'analogwp-library' ),
					'type'               => 'title',
					'id'                 => 'analog_custom_library_categories_colors',
					'custom_style_group' => true,
				),
				array(
					'title'              => __( 'Categories Background', 'analogwp-library' ),
					'id'                 => 'categories_bg_color',
					'default'            => '#FFFFFF',
					'type'               => 'color',
					'alpha'              => true,
					'custom_style_group' => true,
				),
				array(
					'title'              => __( 'Categories Text', 'analogwp-library' ),
					'id'                 => 'categories_txt_color',
					'default'            => '#252525',
					'type'               => 'color',
					'alpha'              => true,
					'custom_style_group' => true,
				),
				array(
					'title'              => __( 'Active Category Text', 'analogwp-library' ),
					'id'                 => 'categories_active_txt_color',
					'default'            => '#4D45BD',
					'type'               => 'color',
					'alpha'              => true,
					'custom_style_group' => true,
				),
				array(
					'type' => 'sectionend',
					'id'   => 'analog_custom_library_categories_colors',
				),
				array(
					'title'              => __( 'Button colors', 'analogwp-library' ),
					'type'               => 'title',
					'id'                 => 'analog_custom_library_button_colors',
					'custom_style_group' => true,
				),
				array(
					'title'              => __( 'Button Background Color', 'analogwp-library' ),
					'id'                 => 'button_bg_color',
					'default'            => '#4D45BD',
					'type'               => 'color',
					'alpha'              => true,
					'custom_style_group' => true,
				),
				array(
					'title'              => __( 'Button Text Color', 'analogwp-library' ),
					'id'                 => 'button_txt_color',
					'default'            => '#ffffff',
					'type'               => 'color',
					'alpha'              => true,
					'custom_style_group' => true,
				),
				array(
					'title'              => __( 'Button Border Color', 'analogwp-library' ),
					'id'                 => 'button_border_color',
					'default'            => '#4D45BD',
					'type'               => 'color',
					'alpha'              => true,
					'custom_style_group' => true,
				),
				array(
					'type' => 'sectionend',
					'id'   => 'analog_custom_library_button_colors',
				),
				array(
					'title'              => __( 'Body colors', 'analogwp-library' ),
					'type'               => 'title',
					'id'                 => 'analog_custom_library_body_colors',
					'custom_style_group' => true,
				),
				array(
					'title'              => __( 'Library Background', 'analogwp-library' ),
					'id'                 => 'body_bg_color',
					'default'            => '#EEEEEE',
					'type'               => 'color',
					'alpha'              => true,
					'custom_style_group' => true,
				),
				array(
					'title'              => __( 'Library Text', 'analogwp-library' ),
					'id'                 => 'body_txt_color',
					'default'            => '#252525',
					'type'               => 'color',
					'alpha'              => true,
					'custom_style_group' => true,
				),
				array(
					'title'              => __( 'Favorite Icon', 'analogwp-library' ),
					'id'                 => 'favorite_icon_color',
					'default'            => '#F3C119',
					'type'               => 'color',
					'alpha'              => true,
					'custom_style_group' => true,
				),
				array(
					'title'              => __( 'Hover Overlay', 'analogwp-library' ),
					'id'                 => 'hover_overlay_color',
					'default'            => 'rgba(255, 255, 255, 0.7)',
					'type'               => 'color',
					'alpha'              => true,
					'custom_style_group' => true,
				),
				array(
					'title'              => __( 'Thumbnail border', 'analogwp-library' ),
					'id'                 => 'thumbnail_border_color',
					'default'            => '#E0E0E0',
					'type'               => 'color',
					'alpha'              => true,
					'custom_style_group' => true,
				),
				array(
					'type' => 'sectionend',
					'id'   => 'analog_custom_library_body_colors',
				),
				array(
					'title'              => __( 'Notifications colors', 'analogwp-library' ),
					'type'               => 'title',
					'id'                 => 'analog_custom_library_notifications_colors',
					'custom_style_group' => true,
				),
				array(
					'title'              => __( 'Notice text', 'analogwp-library' ),
					'id'                 => 'notice_txt_color',
					'default'            => '#0073AA',
					'type'               => 'color',
					'alpha'              => true,
					'custom_style_group' => true,
				),
				array(
					'title'              => __( 'Notice background', 'analogwp-library' ),
					'id'                 => 'notice_bg_color',
					'default'            => '#CCEEFF',
					'type'               => 'color',
					'alpha'              => true,
					'custom_style_group' => true,
				),
				array(
					'title'              => __( 'Notice border', 'analogwp-library' ),
					'id'                 => 'notice_border_color',
					'default'            => '#0073AA',
					'type'               => 'color',
					'alpha'              => true,
					'custom_style_group' => true,
				),
				array(
					'type' => 'sectionend',
					'id'   => 'analog_custom_library_notifications_colors',
				),
				array(
					'title' => __( 'Plugin/menu label', 'analogwp-library' ),
					'type'  => 'title',
					'id'    => 'analog_custom_library_plugin_label',
				),
				array(
					'title'   => '',
					'id'      => 'library_plugin_label',
					'default' => __( 'Custom Library', 'analogwp-library' ),
					'type'    => 'text',
				),
				array(
					'type' => 'sectionend',
					'id'   => 'analog_custom_library_plugin_label',
				),
				array(
					'title' => __( 'Library title', 'analogwp-library' ),
					'type'  => 'title',
					'id'    => 'analog_custom_library_title_text',
				),
				array(
					'title'   => '',
					'id'      => 'library_title_text',
					'default' => __( 'Library', 'analogwp-library' ),
					'type'    => 'text',
				),
				array(
					'type' => 'sectionend',
					'id'   => 'analog_custom_library_title_text',
				),
				array(
					'title' => __( 'Show Buttons on hover', 'analogwp-library' ),
					'type'  => 'title',
					'id'    => 'analog_custom_library_show_buttons',
				),
				array(
					'title'   => '',
					'id'      => 'show_buttons_on_hover',
					'default' => array(
						'show_preview' => true,
						'show_edit'    => true,
					),
					'type'    => 'multi-checkbox',
					'options' => array(
						'show_preview' => __( 'Show Preview Button', 'analogwp-library' ),
						'show_edit'    => __( 'Show Edit Button', 'analogwp-library' ),
					),
				),
				array(
					'type' => 'sectionend',
					'id'   => 'analog_custom_library_show_buttons',
				),
				array(
					'title'              => __( 'Button styles', 'analogwp-library' ),
					'type'               => 'title',
					'id'                 => 'analog_custom_library_button_styles',
					'custom_style_group' => true,
				),
				array(
					'title'              => __( 'Button Border Radius', 'analogwp-library' ),
					'id'                 => 'button_border_radius',
					'default'            => 5,
					'type'               => 'number',
					'custom_style_group' => true,
				),
				array(
					'title'              => __( 'Button Border Width', 'analogwp-library' ),
					'id'                 => 'button_border_width',
					'default'            => 1,
					'type'               => 'number',
					'custom_style_group' => true,
				),
				array(
					'type' => 'sectionend',
					'id'   => 'analog_custom_library_button_styles',
				),
			)
		);

		$settings = array_merge( $settings, $extended_settings );

		return $settings;
	}
}

new Extend_Design();
