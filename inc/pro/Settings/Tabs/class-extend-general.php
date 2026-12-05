<?php
/**
 * Extends Custom Library's General tab at settings.
 *
 * @package AnalogWP\CustomLibrary\Pro\Settings
 * @subpackage AnalogWP\CustomLibrary\Settings
 */

namespace AnalogWP\CustomLibrary\Pro\Settings\Tabs;

use AnalogWP\CustomLibrary\Options;
use function AnalogWP\CustomLibrary\Pro\Settings\get_user_roles;
use function AnalogWP\CustomLibrary\Pro\Settings\get_all_users;
use function AnalogWP\CustomLibrary\Pro\Settings\hide_custom_library_inside_elementor;
use function AnalogWP\CustomLibrary\Pro\Settings\hide_custom_library_settings_dashboard;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( '\AnalogWP\CustomLibrary\Settings\Admin_Settings' ) && ! class_exists( '\AnalogWP\CustomLibrary\Settings\Tabs\General' ) ) {
	return;
}

/**
 * Extend General tab settings.
 */
class Extend_General {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_filter( 'analog_custom_library_get_settings_general', array( $this, 'get_settings' ) );
		add_filter( 'analog_library_visibility_enabled', '__return_true' );
		$this->user_roles_visibility_filter();
		$this->users_visibility_filter();
	}

	/**
	 * Get settings array.
	 *
	 * @param array $settings Settings.
	 * @return array
	 */
	public function get_settings( $settings = array() ) {

		$extended_settings = apply_filters(
			'analog_custom_library_pro_general_settings',
			array(
				array(
					'type'  => 'title',
					'title' => esc_html__( 'Trigger icon', 'analogwp-library' ),
					'id'    => 'analog_custom_library_pro_trigger_icon',
				),
				array(
					'desc'    => __( 'Replace the trigger icon.', 'analogwp-library' ),
					'id'      => 'trigger_icon',
					'default' => AGWP_LIBRARY_PLUGIN_URL . 'assets/img/icon.svg',
					'type'    => 'media-image',
				),
				array(
					'type' => 'sectionend',
					'id'   => 'analog_custom_library_pro_trigger_icon',
				),
				array(
					'type'  => 'title',
					'title' => esc_html__( 'Library Access', 'analogwp-library' ),
					'id'    => 'analog_custom_library_pro_library_access',
				),
				array(
					'id'      => 'library_visibility',
					'type'    => 'radio',
					'default' => 'show_to_all',
					'options' => array(
						'show_to_all'   => esc_html__( 'Show to All', 'analogwp-library' ),
						'show_to_roles' => esc_html__( 'Show only to specific roles', 'analogwp-library' ),
						'show_to_users' => esc_html__( 'Show only to specific users', 'analogwp-library' ),
					),
				),
				array(
					'id'      => 'library_access_roles',
					'title'   => esc_html__( '(Library Access) User Roles', 'analogwp-library' ),
					'type'    => 'multiselect',
					'default' => array( 'administrator' ),
					'options' => get_user_roles(),
					'class'   => 'library-access-roles',
				),
				array(
					'id'      => 'library_access_users',
					'title'   => esc_html__( '(Library Access) Users', 'analogwp-library' ),
					'type'    => 'multiselect',
					'default' => array(),
					'options' => get_all_users(),
					'class'   => 'library-access-users',
				),
				array(
					'type' => 'sectionend',
					'id'   => 'analog_custom_library_pro_library_access',
				),
				array(
					'type'  => 'title',
					'title' => esc_html__( 'Settings Access', 'analogwp-library' ),
					'desc'  => __( 'Please note, by default all administrators have settings access even if it is not explicitly set here to avoid accidental lockouts.', 'analogwp-library' ),
					'id'    => 'analog_custom_library_pro_settings_access',
				),
				array(
					'id'      => 'settings_visibility',
					'type'    => 'radio',
					'default' => 'show_to_all',
					'options' => array(
						'show_to_all'   => esc_html__( 'Show to All', 'analogwp-library' ),
						'show_to_roles' => esc_html__( 'Show only to specific roles', 'analogwp-library' ),
						'show_to_users' => esc_html__( 'Show only to specific users', 'analogwp-library' ),
					),
				),
				array(
					'id'      => 'settings_access_roles',
					'title'   => esc_html__( '(Settings Access) User Roles', 'analogwp-library' ),
					'type'    => 'multiselect',
					'default' => array( 'administrator' ),
					'options' => get_user_roles(),
					'class'   => 'settings-access-roles',
				),
				array(
					'id'      => 'settings_access_users',
					'title'   => esc_html__( '(Settings Access) Users', 'analogwp-library' ),
					'type'    => 'multiselect',
					'default' => array(),
					'options' => get_all_users(),
					'class'   => 'settings-access-users',
				),
				array(
					'type' => 'sectionend',
					'id'   => 'analog_custom_library_pro_settings_access',
				),
			)
		);

		$settings = array_merge( $settings, $extended_settings );

		return $settings;
	}

	/**
	 * User roles filter for Library and Settings Dashboard.
	 *
	 * @return void
	 */
	public function user_roles_visibility_filter() {
		$options            = Options::get_instance();
		$library_visibility = $options->get( 'library_visibility' );

		if ( ! $library_visibility || 'show_to_all' === $library_visibility ) {
			return;
		}

		$roles_options = array(
			'library_access_roles',
			'settings_access_roles',
		);

		foreach ( $roles_options as $roles_option ) :
			$selected_roles = $options->get( $roles_option );
			if ( empty( $selected_roles ) ) {
				continue;
			}

			$allowed_roles      = $selected_roles;
			$current_user       = wp_get_current_user();
			$current_user_roles = $current_user->roles;

			$is_current_user_allowed = false;

			foreach ( $allowed_roles as $allowed_role ) {
				if ( ! empty( $allowed_role ) && in_array( $allowed_role, $current_user_roles, true ) ) {
					$is_current_user_allowed = true;
				}
			}

			if ( ! $is_current_user_allowed ) {
				switch ( $roles_option ) {
					case 'library_access_roles':
						hide_custom_library_inside_elementor();
						break;

					case 'settings_access_roles':
					default:
						hide_custom_library_settings_dashboard( $current_user );
						break;
				}
			}
		endforeach;
	}

	/**
	 * Users filter for Library and Settings Dashboard.
	 *
	 * @return void
	 */
	public function users_visibility_filter() {
		$options            = Options::get_instance();
		$library_visibility = $options->get( 'library_visibility' );

		if ( ! $library_visibility || 'show_to_all' === $library_visibility ) {
			return;
		}

		$users_options = array(
			'library_access_users',
			'settings_access_users',
		);

		foreach ( $users_options as $users_option ) :
			$selected_users = $options->get( $users_option );
			if ( empty( $selected_users ) ) {
				continue;
			}

			$allowed_users   = $selected_users;
			$current_user    = wp_get_current_user();
			$current_user_id = $current_user->ID;

			$is_current_user_allowed = false;

			foreach ( $allowed_users as $allowed_user_id ) {
				$allowed_user_id = absint( $allowed_user_id );
				if ( ! empty( $allowed_user_id ) && $allowed_user_id === $current_user_id ) {
					$is_current_user_allowed = true;
				}
			}

			if ( ! $is_current_user_allowed ) {
				switch ( $users_option ) {
					case 'library_access_users':
						hide_custom_library_inside_elementor();
						break;

					case 'settings_access_users':
					default:
						hide_custom_library_settings_dashboard( $current_user );
						break;
				}
			}

		endforeach;
	}
}

new Extend_General();
