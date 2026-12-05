( function ( $, data ) {
	$(
		function () {

			/**
			 * Library Access switchers.
			 */
			function toggleLibraryRoleSelector( show = true ) {
				const libraryRoleSelectorEl = $( "tr.library-access-roles" );

				if ( show ) {
					$( libraryRoleSelectorEl ).show();
				} else {
					$( libraryRoleSelectorEl ).hide();
				}
			}

			function toggleLibraryUserSelector( show = true ) {
				const libraryUserSelectorEl = $( "tr.library-access-users" );

				if ( show ) {
					$( libraryUserSelectorEl ).show();
				} else {
					$( libraryUserSelectorEl ).hide();
				}
			}
			function toggleLibraryVisibilitySelectors( selected ) {
				switch ( selected ) {
					case 'show_to_roles':
						toggleLibraryRoleSelector();
						toggleLibraryUserSelector( false );
						break;
					case 'show_to_users':
						toggleLibraryUserSelector();
						toggleLibraryRoleSelector( false );
						break;
					case 'show_to_all':
					default:
						toggleLibraryUserSelector( false );
						toggleLibraryRoleSelector( false );
						break;
				}
			}

			// First load.
			const libraryVisibilityEl       = $( "input[type='radio'][name='library_visibility']" );
			const selectedLibraryVisibility = $( "input[type='radio'][name='library_visibility']:checked" ).val();

			if ( selectedLibraryVisibility  ) {
				toggleLibraryVisibilitySelectors( selectedLibraryVisibility );
			}

			// On change.
			$( libraryVisibilityEl ).on(
				'change',
				function () {
					let selected = $( this ).val();

					toggleLibraryVisibilitySelectors( selected );
				}
			);

			/**
			 * Settings Access switchers.
			 */
			function toggleSettingsRoleSelector( show = true ) {
				const settingsRoleSelectorEl = $( "tr.settings-access-roles" );

				if ( show ) {
					$( settingsRoleSelectorEl ).show();
				} else {
					$( settingsRoleSelectorEl ).hide();
				}
			}

			function toggleSettingsUserSelector( show = true ) {
				const settingsUserSelectorEl = $( "tr.settings-access-users" );

				if ( show ) {
					$( settingsUserSelectorEl ).show();
				} else {
					$( settingsUserSelectorEl ).hide();
				}
			}
			function toggleSettingsVisibilitySelectors( selected ) {
				switch ( selected ) {
					case 'show_to_roles':
						toggleSettingsRoleSelector();
						toggleSettingsUserSelector( false );
						break;
					case 'show_to_users':
						toggleSettingsUserSelector();
						toggleSettingsRoleSelector( false );
						break;
					case 'show_to_all':
					default:
						toggleSettingsUserSelector( false );
						toggleSettingsRoleSelector( false );
						break;
				}
			}

			// First load.
			const settingsVisibilityEl       = $( "input[type='radio'][name='settings_visibility']" );
			const selectedSettingsVisibility = $( "input[type='radio'][name='settings_visibility']:checked" ).val();

			if ( selectedSettingsVisibility  ) {
				toggleSettingsVisibilitySelectors( selectedSettingsVisibility );
			}

			// On change.
			$( settingsVisibilityEl ).on(
				'change',
				function () {
					let selected = $( this ).val();

					toggleSettingsVisibilitySelectors( selected );
				}
			);

			$( '#analog_custom_library_pro_export_templates' ).on('click', function() {
				const params = {
					action: data.bulk_export_action,
					action2: data.bulk_export_action,
					_wpnonce: data.bulk_export_nonce,
					_wp_http_referer: window.location.href,
					posts: data.bulk_export_template_ids,
				};

				const url = data.bulk_export_url + '/?' + $.param(params);

				window.location = url;
			})

		}
	);
}(jQuery, analog_custom_library_settings_data))