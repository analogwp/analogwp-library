<?php
/**
 * Settings helpers.
 *
 * @package AnalogWP\CustomLibrary\Pro\Settings
 * @subpackage AnalogWP\CustomLibrary\Settings
 */

namespace AnalogWP\CustomLibrary\Pro\Settings;

use AnalogWP\CustomLibrary\Core\Data\Library_Data;
use AnalogWP\CustomLibrary\Options;
use AnalogWP\CustomLibrary\Pro\Elementor\Importer_Exporter;
use AnalogWP\CustomLibrary\Pro\Remote\Mode_Manager;

/**
 * Get Current User Roles.
 *
 * @return array
 */
function get_user_roles() {
	if ( ! function_exists( 'get_editable_roles' ) ) {
		return array();
	}
	$roles = array();
	foreach ( \get_editable_roles() as $role_slug => $role_data ) {
		$roles[ $role_slug ] = $role_data['name'];
	}
	return $roles;
}

/**
 * Get all users.
 *
 * @return array
 */
function get_all_users() {
	if ( ! function_exists( 'get_users' ) ) {
		return array();
	}
	$users = get_users( array( 'fields' => array( 'ID', 'display_name', 'user_email' ) ) );

	$results = array();
	foreach ( $users as $user ) {
		$results[ $user->ID ] = $user->display_name . ' (' . $user->user_email . ')';
	}

	return $results;
}

/**
 * Enqueue Scripts & Styles at Settings.
 */
function enqueue_scripts() {
	wp_enqueue_style( 'analog_custom_library_pro_settings', AGWP_LIBRARY_PLUGIN_URL . 'assets/pro/css/admin-settings.css', array(), filemtime( AGWP_LIBRARY_PLUGIN_DIR . 'assets/pro/css/admin-settings.css' ) );

	wp_enqueue_script( 'analog_custom_library_pro_settings', AGWP_LIBRARY_PLUGIN_URL . 'assets/pro/js/admin-settings.js', array( 'jquery' ), filemtime( AGWP_LIBRARY_PLUGIN_DIR . 'assets/pro/js/admin-settings.js' ), true );
}
add_action( 'analog_custom_library_settings_output', __NAMESPACE__ . '\enqueue_scripts' );

/**
 * Enqueues settings toggle via inline css.
 *
 * @return void
 */
function get_pro_settings_toggle_css() {
	$options = Options::get_instance();
	$css     = '';

	// Elementor Library CL Trigger icon.
	$trigger_icon     = $options->get( 'trigger_icon' );
	$trigger_icon_url = '';

	if ( $trigger_icon ) {
		$image_id         = $trigger_icon;
		$trigger_icon_url = wp_get_attachment_url( $image_id );
	}

	if ( isset( $trigger_icon_url ) && ! empty( $trigger_icon_url ) ) {
		$css .= '.elementor-add-analog-custom-library-button {
                     background-image: url( "' . esc_url( $trigger_icon_url ) . '" );
             }';
	}

	$show_buttons_on_hover = $options->get( 'show_buttons_on_hover' );

	$show_preview_btn = $show_buttons_on_hover['show_preview'] ?? false;
	$show_edit_btn    = $show_buttons_on_hover['show_edit'] ?? false;

	if ( $options->has( 'show_buttons_on_hover' ) && ! $show_preview_btn ) {
		$css .= '#analog-custom-library .template-preview-button {
                     display: none !important;
          }';
	}

	if ( $options->has( 'show_buttons_on_hover' ) && ! $show_edit_btn ) {
		$css .= '#analog-custom-library .template-edit-button {
                     display: none !important;
          }';
	}

	// Library styles only if custom style is enabled.
	$library_style_mode = $options->get( 'library_style_mode' );

	if ( isset( $library_style_mode ) && 'custom' === $library_style_mode ) {
		// Header colors.
		$header_bg_color = $options->get( 'header_bg_color' );

		if ( isset( $header_bg_color ) && ! empty( $header_bg_color ) ) {
			$css .= '#analog-custom-library, .analog-custom-library-themed {
											--analog-custom-library-top-header-bg: ' . esc_attr( $header_bg_color ) . ';
							}';
		}

		$header_txt_color = $options->get( 'header_txt_color' );

		if ( isset( $header_txt_color ) && ! empty( $header_txt_color ) ) {
			$css .= '#analog-custom-library, .analog-custom-library-themed {
											--analog-custom-library-top-header-text: ' . esc_attr( $header_txt_color ) . ';
							}';
		}

		$header_border_color = $options->get( 'header_border_color' );

		if ( isset( $header_border_color ) && ! empty( $header_border_color ) ) {
			$css .= '#analog-custom-library, .analog-custom-library-themed {
											--analog-custom-library-top-header-border: ' . esc_attr( $header_border_color ) . ';
							}';
		}

		// Categories colors.
		$categories_bg_color = $options->get( 'categories_bg_color' );

		if ( isset( $categories_bg_color ) && ! empty( $categories_bg_color ) ) {
			$css .= '#analog-custom-library, .analog-custom-library-themed {
											--analog-custom-library-categories-bg: ' . esc_attr( $categories_bg_color ) . ';
							}';
		}

		$categories_txt_color = $options->get( 'categories_txt_color' );

		if ( isset( $categories_txt_color ) && ! empty( $categories_txt_color ) ) {
			$css .= '#analog-custom-library, .analog-custom-library-themed {
											--analog-custom-library-categories-text: ' . esc_attr( $categories_txt_color ) . ';
							}';
		}

		$categories_active_txt_color = $options->get( 'categories_active_txt_color' );

		if ( isset( $categories_active_txt_color ) && ! empty( $categories_active_txt_color ) ) {
			$css .= '#analog-custom-library, .analog-custom-library-themed {
											--analog-custom-library-categories-active-text: ' . esc_attr( $categories_active_txt_color ) . ';
							}';
		}

		// Button colors.
		$button_bg_color = $options->get( 'button_bg_color' );

		if ( isset( $button_bg_color ) && ! empty( $button_bg_color ) ) {
			$css .= '#analog-custom-library, .analog-custom-library-themed {
											--analog-custom-library-btn-bg: ' . esc_attr( $button_bg_color ) . ';
							}';
		}

		$button_txt_color = $options->get( 'button_txt_color' );

		if ( isset( $button_txt_color ) && ! empty( $button_txt_color ) ) {
			$css .= '#analog-custom-library, .analog-custom-library-themed {
											--analog-custom-library-btn-text: ' . esc_attr( $button_txt_color ) . ';
							}';
		}

		$button_border_color = $options->get( 'button_border_color' );

		if ( isset( $button_border_color ) && ! empty( $button_border_color ) ) {
			$css .= '#analog-custom-library, .analog-custom-library-themed {
											--analog-custom-library-btn-border: ' . esc_attr( $button_border_color ) . ';
							}';
		}

		// Body colors.
		$body_bg_color = $options->get( 'body_bg_color' );

		if ( isset( $body_bg_color ) && ! empty( $body_bg_color ) ) {
			$css .= '#analog-custom-library, .analog-custom-library-themed {
											--analog-custom-library-bg: ' . esc_attr( $body_bg_color ) . ';
							}';
		}

		$body_txt_color = $options->get( 'body_txt_color' );

		if ( isset( $body_txt_color ) && ! empty( $body_txt_color ) ) {
			$css .= '#analog-custom-library, .analog-custom-library-themed {
											--analog-custom-library-text: ' . esc_attr( $body_txt_color ) . ';
							}';
		}

		$library_favorite_icon_color = $options->get( 'favorite_icon_color' );

		if ( isset( $library_favorite_icon_color ) && ! empty( $library_favorite_icon_color ) ) {
			$css .= '#analog-custom-library, .analog-custom-library-themed {
											--analog-custom-library-favorites-icon: ' . esc_attr( $library_favorite_icon_color ) . ';
							}';
		}

		$library_thumbnail_border = $options->get( 'thumbnail_border_color' );

		if ( isset( $library_thumbnail_border ) && ! empty( $library_thumbnail_border ) ) {
			$css .= '#analog-custom-library, .analog-custom-library-themed {
											--analog-custom-library-thumbnail-border: ' . esc_attr( $library_thumbnail_border ) . ';
							}';
		}

		$library_hover_overlay = $options->get( 'hover_overlay_color' );

		if ( isset( $library_hover_overlay ) && ! empty( $library_hover_overlay ) ) {
			$css .= '#analog-custom-library, .analog-custom-library-themed {
											--analog-custom-library-hover-overlay: ' . esc_attr( $library_hover_overlay ) . ';
							}';
		}

		// Notifications colors.
		$notice_txt_color = $options->get( 'notice_txt_color' );

		if ( isset( $notice_txt_color ) && ! empty( $notice_txt_color ) ) {
			$css .= '#analog-custom-library, .analog-custom-library-themed {
											--analog-custom-library-notice-text: ' . esc_attr( $notice_txt_color ) . ';
							}';
		}

		$notice_bg_color = $options->get( 'notice_bg_color' );

		if ( isset( $notice_bg_color ) && ! empty( $notice_bg_color ) ) {
			$css .= '#analog-custom-library, .analog-custom-library-themed {
											--analog-custom-library-notice-bg: ' . esc_attr( $notice_bg_color ) . ';
							}';
		}

		$notice_border_color = $options->get( 'notice_border_color' );

		if ( isset( $notice_border_color ) && ! empty( $notice_border_color ) ) {
			$css .= '#analog-custom-library, .analog-custom-library-themed {
											--analog-custom-library-notice-border: ' . esc_attr( $notice_border_color ) . ';
							}';
		}
	}

	// Button styles.
	$button_border_radius = $options->get( 'button_border_radius' );

	if ( isset( $button_border_radius ) && ! empty( $button_border_radius ) ) {
		$css .= '#analog-custom-library, .analog-custom-library-themed {
                    --analog-custom-library-btn-radius: ' . esc_attr( $button_border_radius ) . 'px;
             }';
	}

	$button_border_width = $options->get( 'button_border_width' );

	if ( isset( $button_border_width ) && ! empty( $button_border_width ) ) {
		$css .= '#analog-custom-library, .analog-custom-library-themed {
                    --analog-custom-library-btn-border-width: ' . esc_attr( $button_border_width ) . 'px;
             }';
	}

	return $css;
}

/**
 * Enqueue Scripts & Styles in Elementor Editor.
 */
function elementor_enqueue_scripts() {
	wp_add_inline_style(
		'analog-custom-library-pro-elementor-modal',
		get_pro_settings_toggle_css()
	);
}

/**
 * Hides Custom Library inside Elementor Editor.
 *
 * @return void
 */
function hide_custom_library_inside_elementor() {
	add_filter( 'analog_library_visibility_hidden', '__return_true' );
}

/**
 * Hides Custom Library Settings Dashboard.
 *
 * @param object $current_user Current user object.
 *
 * @return void
 */
function hide_custom_library_settings_dashboard( $current_user ) {
	add_action(
		'admin_menu',
		function () use ( $current_user ) {
			remove_submenu_page( 'edit.php?post_type=elementor_library', 'analog-custom-library-settings' );

			global $pagenow;
            if ( ! in_array( 'administrator', $current_user->roles, true ) && isset( $_GET['page'] ) && ( 'edit.php' === $pagenow ) && ( 'analog-custom-library-settings' === $_GET['page'] ) ) { // phpcs:ignore
				wp_safe_redirect( admin_url(), 301 );
				exit;
			}
		},
		99
	);
}

/**
 * Updates script globals available in the app library.
 *
 * @param array $data Existing data array.
 * @return array
 */
function update_library_globals( $data ) {
	$mode_manager = Mode_Manager::get_instance();
	$options      = Options::get_instance();

	// Check if we're in Client mode.
	$is_client_mode = $mode_manager->is_client();

	// Get template visibility setting.
	$template_visibility = $options->get( 'template_visibility' );
	$template_visibility = $template_visibility ? $template_visibility : 'show_all';

	// Show source filter only if in Client mode and visibility is set to show_all.
	$show_source_filter = $is_client_mode && 'show_all' === $template_visibility;

	$data['isClientMode']       = $is_client_mode;
	$data['templateVisibility'] = $template_visibility;

	// Source filter configuration for the React app.
	// The filter dropdown only shows when enabled is true.
	$data['sourceFilter'] = array(
		'enabled' => $show_source_filter,
	);

	return $data;
}
add_filter( 'analog/library/app/strings', __NAMESPACE__ . '\update_library_globals' );

/**
 * Updates script globals available in the settings.
 *
 * @return array
 */
function update_settings_globals( $data ) {
	$data['bulk_export_template_ids'] = Library_Data::get_template_ids();
	$data['bulk_export_action']       = Importer_Exporter::BULK_EXPORT_ACTION;
	$data['bulk_export_url']          = admin_url( 'admin-ajax.php' );
	$data['bulk_export_nonce']        = wp_create_nonce( Importer_Exporter::BULK_EXPORT_ACTION );

	return $data;
}
add_filter( 'analog_custom_library_settings_data', __NAMESPACE__ . '\update_settings_globals' );

/**
 * Update settings sidebar plugin info.
 *
 * @return void
 */
function update_settings_sidebar_plugin_info() {
	?>
	<span class="pro-tag">Pro</span>
	<?php
}
add_action( 'analog_custom_library_sidebar_plugin_info_section', __NAMESPACE__ . '\update_settings_sidebar_plugin_info' );

/**
 * Update plugin public name.
 *
 * @param string $name Plugin public name.
 * @return string
 */
function update_plugin_public_name( $name ) {
	$options      = Options::get_instance();
	$plugin_label = $options->get( 'library_plugin_label' );

	return $options->has( 'library_plugin_label' ) ? $plugin_label : $name;
}
add_filter( 'analog_custom_library_public_name', __NAMESPACE__ . '\update_plugin_public_name' );