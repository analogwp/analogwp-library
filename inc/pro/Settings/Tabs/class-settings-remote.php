<?php
/**
 * Remote Library Settings Tab.
 *
 * Settings for Server/Client mode configuration.
 *
 * @package AnalogWP\CustomLibrary\Pro
 */

namespace AnalogWP\CustomLibrary\Pro\Settings\Tabs;

use AnalogWP\CustomLibrary\Pro\Remote\Mode_Manager;
use AnalogWP\CustomLibrary\Pro\Remote\Connection_Key;
use AnalogWP\CustomLibrary\Pro\Core\Data\Connections_DB;
use AnalogWP\CustomLibrary\Settings\Settings_Page;

defined( 'ABSPATH' ) || exit;

/**
 * Class Remote.
 *
 * Remote library settings tab for Server/Client mode.
 */
class Remote extends Settings_Page {

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->id    = 'remote';
		$this->label = __( 'Remote Library', 'analogwp-library' );

		parent::__construct();

		// Handle AJAX actions.
		add_action( 'wp_ajax_agwp_regenerate_connection_key', array( $this, 'ajax_regenerate_key' ) );
		add_action( 'wp_ajax_agwp_revoke_client_access', array( $this, 'ajax_revoke_client' ) );
		add_action( 'wp_ajax_agwp_add_server_connection', array( $this, 'ajax_add_connection' ) );
		add_action( 'wp_ajax_agwp_remove_server_connection', array( $this, 'ajax_remove_connection' ) );
		add_action( 'wp_ajax_agwp_sync_server_connection', array( $this, 'ajax_sync_connection' ) );

		// Enqueue assets for remote settings tab.
		add_action( 'analog_custom_library_settings_output', array( $this, 'enqueue_assets' ) );

		// Register custom field types.
		add_action( 'analog_custom_library_admin_field_connection_code', array( $this, 'render_connection_code_field' ) );
		add_action( 'analog_custom_library_admin_field_connected_clients', array( $this, 'render_connected_clients' ) );
		add_action( 'analog_custom_library_admin_field_add_server_connection', array( $this, 'render_add_server_connection' ) );
		add_action( 'analog_custom_library_admin_field_connected_servers', array( $this, 'render_connected_servers' ) );
		add_action( 'analog_custom_library_admin_field_connections_link', array( $this, 'render_connections_link' ) );
	}

	/**
	 * Enqueue assets for remote settings tab.
	 *
	 * @return void
	 */
	public function enqueue_assets() {
		global $current_tab;

		if ( 'remote' !== $current_tab ) {
			return;
		}

		wp_enqueue_style(
			'agwp-remote-settings',
			AGWP_LIBRARY_PLUGIN_URL . 'assets/pro/css/remote-settings.css',
			array(),
			filemtime( AGWP_LIBRARY_PLUGIN_DIR . 'assets/pro/css/remote-settings.css' )
		);

		wp_enqueue_script(
			'agwp-remote-settings',
			AGWP_LIBRARY_PLUGIN_URL . 'assets/pro/js/remote-settings.js',
			array( 'jquery' ),
			filemtime( AGWP_LIBRARY_PLUGIN_DIR . 'assets/pro/js/remote-settings.js' ),
			true
		);

		$mode_manager = Mode_Manager::get_instance();

		wp_localize_script(
			'agwp-remote-settings',
			'agwpRemoteSettings',
			array(
				'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
				'nonce'       => wp_create_nonce( 'agwp-remote-settings' ),
				'currentMode' => $mode_manager->get_mode( true ),
				'i18n'        => array(
					'confirmRegenerate' => __( 'Are you sure you want to regenerate the API key? All existing client connections will need to reconnect.', 'analogwp-library' ),
					'confirmRevoke'     => __( 'Are you sure you want to revoke access for %s?', 'analogwp-library' ),
					'confirmRemove'     => __( 'Are you sure you want to remove the connection to %s?', 'analogwp-library' ),
					'enterCode'         => __( 'Please enter a connection code.', 'analogwp-library' ),
					'syncing'           => __( 'Syncing...', 'analogwp-library' ),
					'syncFailed'        => __( 'Sync failed.', 'analogwp-library' ),
					'justNow'           => __( 'Just now', 'analogwp-library' ),
					'copied'            => __( 'Copied!', 'analogwp-library' ),
					'error'             => __( 'An error occurred. Please try again.', 'analogwp-library' ),
					'modeChangeNotice'  => __( 'Click save to apply and setup the new Mode.', 'analogwp-library' ),
				),
			)
		);
	}

	/**
	 * Get settings array.
	 *
	 * @param string $current_section Current section ID.
	 * @return array
	 */
	public function get_settings( $current_section = '' ) {
		$mode_manager = Mode_Manager::get_instance();
		// Force refresh to get the latest saved mode value.
		$current_mode = $mode_manager->get_mode( true );

		$settings = array(
			array(
				'title' => esc_html__( 'Remote Library Settings', 'analogwp-library' ),
				'desc'  => sprintf(
					'%s <a href="%s" target="_blank">%s</a>',
					esc_html__( 'Configure your library to share templates with other sites (Server mode) or connect to remote libraries (Client mode).', 'analogwp-library' ),
					'https://analogwp.com/cl-docs/remote-library/?utm_source=plugin&utm_medium=link&utm_campaign=cl_pro_remote_settings_learn_more',
					esc_html__( 'Learn more', 'analogwp-library' )
				),
				'type'  => 'title',
				'id'    => 'analog_custom_library_remote_settings',
			),
			array(
				'id'      => 'remote_mode',
				'title'   => esc_html__( 'Operating Mode', 'analogwp-library' ),
				'type'    => 'radio',
				'default' => Mode_Manager::MODE_STANDALONE,
				'options' => array(
					Mode_Manager::MODE_STANDALONE => sprintf(
						'<b>%s</b><p class="option-label">%s</p>',
						esc_html__( 'Standalone', 'analogwp-library' ),
						esc_html__( 'Local library only. Templates are stored and used on this site only.', 'analogwp-library' )
					),
					Mode_Manager::MODE_SERVER     => sprintf(
						'<b>%s</b><p class="option-label">%s</p>',
						esc_html__( 'Server', 'analogwp-library' ),
						esc_html__( 'Share your library with other sites. Generate a connection-code for clients to connect to this remote library server.', 'analogwp-library' )
					),
					Mode_Manager::MODE_CLIENT     => sprintf(
						'<b>%s</b><p class="option-label">%s</p>',
						esc_html__( 'Client', 'analogwp-library' ),
						esc_html__( 'Connect to remote library servers to access templates from another site.', 'analogwp-library' )
					),
				),
			),
			array(
				'type' => 'sectionend',
				'id'   => 'analog_custom_library_remote_settings',
			),
		);

		// Add mode-specific settings.
		if ( Mode_Manager::MODE_SERVER === $current_mode ) {
			$settings = array_merge( $settings, $this->get_server_settings() );
		} elseif ( Mode_Manager::MODE_CLIENT === $current_mode ) {
			$settings = array_merge( $settings, $this->get_client_settings() );
		}

		return apply_filters( 'analog_custom_library_remote_settings', $settings );
	}

	/**
	 * Get server mode specific settings.
	 *
	 * @return array
	 */
	private function get_server_settings() {
		$connection_key = Connection_Key::get_instance();
		$connections_db = new Connections_DB();

		$connection_code = $connection_key->generate_connection_code();
		$active_clients  = $connections_db->get_active_clients();

		return array(
			array(
				'title' => esc_html__( 'Server Settings', 'analogwp-library' ),
				'desc'  => esc_html__( 'Share your template library with other WordPress sites.', 'analogwp-library' ),
				'type'  => 'title',
				'id'    => 'analog_custom_library_server_settings',
			),
			array(
				'id'    => 'server_connection_code',
				'title' => esc_html__( 'Connection Code', 'analogwp-library' ),
				'type'  => 'connection_code',
				'value' => $connection_code,
				'desc'  => esc_html__( 'Share this code with sites that need to access your library.', 'analogwp-library' ),
			),
			array(
				'type' => 'sectionend',
				'id'   => 'analog_custom_library_server_settings',
			),
			array(
				'title' => esc_html__( 'Connected Clients', 'analogwp-library' ),
				'desc'  => sprintf(
					/* translators: %d: number of connected clients */
					esc_html__( '%d site(s) connected to your library.', 'analogwp-library' ),
					count( $active_clients )
				),
				'type'  => 'title',
				'id'    => 'analog_custom_library_connected_clients',
			),
			array(
				'id'    => 'connected_clients_link',
				'type'  => 'connections_link',
				'count' => count( $active_clients ),
				'label' => esc_html__( 'View Connected Clients', 'analogwp-library' ),
			),
			array(
				'type' => 'sectionend',
				'id'   => 'analog_custom_library_connected_clients',
			),
		);
	}

	/**
	 * Get client mode specific settings.
	 *
	 * @return array
	 */
	private function get_client_settings() {
		$connections_db = new Connections_DB();
		$servers        = $connections_db->get_active_servers();

		return array(
			array(
				'title' => esc_html__( 'Client Settings', 'analogwp-library' ),
				'desc'  => esc_html__( 'Connect to remote library servers to access their templates.', 'analogwp-library' ),
				'type'  => 'title',
				'id'    => 'analog_custom_library_client_settings',
			),
			array(
				'id'    => 'add_server_connection',
				'title' => esc_html__( 'Add Server Connection', 'analogwp-library' ),
				'type'  => 'add_server_connection',
				'desc'  => esc_html__( 'Paste a connection code from the server site to connect.', 'analogwp-library' ),
			),
			array(
				'type' => 'sectionend',
				'id'   => 'analog_custom_library_client_settings',
			),
			array(
				'title' => esc_html__( 'Connected Servers', 'analogwp-library' ),
				'desc'  => sprintf(
					/* translators: %d: number of connected servers */
					esc_html__( 'You are connected to %d remote library server(s).', 'analogwp-library' ),
					count( $servers )
				),
				'type'  => 'title',
				'id'    => 'analog_custom_library_connected_servers',
			),
			array(
				'id'    => 'connected_servers_link',
				'type'  => 'connections_link',
				'count' => count( $servers ),
				'label' => esc_html__( 'View Connected Servers', 'analogwp-library' ),
			),
			array(
				'type' => 'sectionend',
				'id'   => 'analog_custom_library_connected_servers',
			),
			array(
				'title' => esc_html__( 'Template Visibility', 'analogwp-library' ),
				'type'  => 'title',
				'id'    => 'analog_custom_library_template_visibility',
			),
			array(
				'id'      => 'template_visibility',
				'type'    => 'radio',
				'default' => 'show_all',
				'options' => array(
					'show_all'         => esc_html__( 'Show All Templates', 'analogwp-library' ),
					'show_only_remote' => esc_html__( 'Show only remote templates', 'analogwp-library' ),
					'show_only_local'  => esc_html__( 'Show only local templates', 'analogwp-library' ),
				),
			),
			array(
				'type' => 'sectionend',
				'id'   => 'analog_custom_library_template_visibility',
			),
		);
	}

	/**
	 * Get mode descriptions as HTML.
	 *
	 * @return string
	 */
	private function get_mode_descriptions_html() {
		$mode_manager = Mode_Manager::get_instance();
		$descriptions = $mode_manager->get_mode_descriptions();
		$html         = '<div class="agwp-mode-descriptions">';

		foreach ( $descriptions as $mode => $desc ) {
			$html .= sprintf(
				'<p class="description agwp-mode-desc" data-mode="%s"><strong>%s:</strong> %s</p>',
				esc_attr( $mode ),
				esc_html( ucfirst( $mode ) ),
				esc_html( $desc )
			);
		}

		$html .= '</div>';
		return $html;
	}

	/**
	 * Output custom fields.
	 *
	 * @param array $value Field configuration.
	 * @return void
	 */
	public function output_field( $value ) {
		switch ( $value['type'] ) {
			case 'connection_code':
				$this->render_connection_code_field( $value );
				break;
			case 'connected_clients':
				$this->render_connected_clients( $value );
				break;
			case 'add_server_connection':
				$this->render_add_server_connection( $value );
				break;
			case 'connected_servers':
				$this->render_connected_servers( $value );
				break;
			case 'connections_link':
				$this->render_connections_link( $value );
				break;
		}
	}

	/**
	 * Render connection code field.
	 *
	 * @param array $value Field configuration.
	 * @return void
	 */
	public function render_connection_code_field( $value ) {
		?>
		<tr valign="top">
			<th scope="row" class="titledesc">
				<label for="<?php echo esc_attr( $value['id'] ); ?>"><?php echo esc_html( $value['title'] ); ?></label>
			</th>
			<td class="forminp">
				<div class="agwp-connection-code-wrapper">
					<input type="text"
						id="<?php echo esc_attr( $value['id'] ); ?>"
						class="regular-text agwp-connection-code"
						value="<?php echo esc_attr( $value['value'] ); ?>"
						readonly
					/>
					<button type="button" class="button agwp-copy-code" data-code="<?php echo esc_attr( $value['value'] ); ?>">
						<?php esc_html_e( 'Copy', 'analogwp-library' ); ?>
					</button>
				</div>
				<p class="description"><?php echo esc_html( $value['desc'] ); ?></p>
				<p>
					<button type="button" class="button button-secondary agwp-regenerate-key">
						<?php esc_html_e( 'Regenerate Key', 'analogwp-library' ); ?>
					</button>
					<span class="agwp-warning" style="color: #d63638; display: none; margin-left: 10px;">
						<?php esc_html_e( 'Warning: Regenerating will disconnect all connected clients.', 'analogwp-library' ); ?>
					</span>
				</p>
			</td>
		</tr>
		<?php
	}

	/**
	 * Render connections link to Connections page.
	 *
	 * @param array $value Field configuration.
	 * @return void
	 */
	public function render_connections_link( $value ) {
		$count           = $value['count'] ?? 0;
		$label           = $value['label'] ?? __( 'View Connections', 'analogwp-library' );
		$connections_url = admin_url( 'admin.php?page=analog-connections#connections' );
		?>
		<tr valign="top">
			<td colspan="2">
				<p>
					<a href="<?php echo esc_url( $connections_url ); ?>" class="button button-secondary">
						<?php echo esc_html( $label ); ?>
						<?php if ( $count > 0 ) : ?>
							(<?php echo esc_html( $count ); ?>)
						<?php endif; ?>
					</a>
				</p>
			</td>
		</tr>
		<?php
	}

	/**
	 * Render connected clients list.
	 *
	 * @param array $value Field configuration.
	 * @return void
	 */
	public function render_connected_clients( $value ) {
		$clients = $value['clients'] ?? array();
		?>
		<tr valign="top">
			<td colspan="2">
				<?php if ( empty( $clients ) ) : ?>
					<p class="description"><?php esc_html_e( 'No clients connected yet.', 'analogwp-library' ); ?></p>
				<?php else : ?>
					<table class="wp-list-table widefat fixed striped agwp-clients-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Site', 'analogwp-library' ); ?></th>
								<th><?php esc_html_e( 'Last Sync', 'analogwp-library' ); ?></th>
								<th><?php esc_html_e( 'Status', 'analogwp-library' ); ?></th>
								<th><?php esc_html_e( 'Actions', 'analogwp-library' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $clients as $client ) : ?>
								<tr data-connection-id="<?php echo esc_attr( $client->id ); ?>">
									<td class="client-name">
										<strong><?php echo esc_html( $client->connection_name ?: $client->client_site_url ); ?></strong>
										<?php if ( $client->client_site_url ) : ?>
											<br><small><?php echo esc_url( $client->client_site_url ); ?></small>
										<?php endif; ?>
									</td>
									<td>
										<?php
										if ( $client->last_sync ) {
											echo esc_html( human_time_diff( strtotime( $client->last_sync ), current_time( 'timestamp' ) ) ) . ' ' . esc_html__( 'ago', 'analogwp-library' );
										} else {
											esc_html_e( 'Never', 'analogwp-library' );
										}
										?>
									</td>
									<td>
										<span class="agwp-status agwp-status--<?php echo esc_attr( $client->status ); ?>">
											<?php echo esc_html( ucfirst( $client->status ) ); ?>
										</span>
									</td>
									<td>
										<button type="button" class="button button-small agwp-revoke-client" data-connection-id="<?php echo esc_attr( $client->id ); ?>">
											<?php esc_html_e( 'Revoke', 'analogwp-library' ); ?>
										</button>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
			</td>
		</tr>
		<?php
	}

	/**
	 * Render add server connection field.
	 *
	 * @param array $value Field configuration.
	 * @return void
	 */
	public function render_add_server_connection( $value ) {
		?>
		<tr valign="top">
			<th scope="row" class="titledesc">
				<label for="server_connection_name"><?php echo esc_html( $value['title'] ); ?></label>
			</th>
			<td class="forminp">
				<div class="agwp-add-connection-form">
					<p>
						<label for="server_connection_name"><?php esc_html_e( 'Connection Name', 'analogwp-library' ); ?></label><br>
						<input type="text" id="server_connection_name" class="regular-text" placeholder="<?php esc_attr_e( 'e.g., Main Design System', 'analogwp-library' ); ?>">
					</p>
					<p>
						<label for="server_connection_code"><?php esc_html_e( 'Connection Code', 'analogwp-library' ); ?></label><br>
						<textarea id="server_connection_code" class="large-text" rows="3" placeholder="<?php esc_attr_e( 'Paste connection code here...', 'analogwp-library' ); ?>"></textarea>
					</p>
					<p>
						<button type="button" class="button button-primary agwp-add-server-connection">
							<?php esc_html_e( 'Connect to Server', 'analogwp-library' ); ?>
						</button>
						<span class="spinner" style="float: none;"></span>
					</p>
					<div class="agwp-connection-result"></div>
				</div>
				<p class="description"><?php echo esc_html( $value['desc'] ); ?></p>
			</td>
		</tr>
		<?php
	}

	/**
	 * Render connected servers list.
	 *
	 * @param array $value Field configuration.
	 * @return void
	 */
	public function render_connected_servers( $value ) {
		$servers = $value['servers'] ?? array();
		?>
		<tr valign="top">
			<td colspan="2">
				<?php if ( empty( $servers ) ) : ?>
					<p class="description"><?php esc_html_e( 'No servers connected yet. Add a connection above to get started.', 'analogwp-library' ); ?></p>
				<?php else : ?>
					<table class="wp-list-table widefat fixed striped agwp-servers-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Name', 'analogwp-library' ); ?></th>
								<th><?php esc_html_e( 'Templates', 'analogwp-library' ); ?></th>
								<th><?php esc_html_e( 'Status', 'analogwp-library' ); ?></th>
								<th><?php esc_html_e( 'Actions', 'analogwp-library' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $servers as $server ) : ?>
								<tr data-connection-id="<?php echo esc_attr( $server->id ); ?>">
									<td class="server-name">
										<strong><?php echo esc_html( $server->connection_name ); ?></strong>
										<br>
										<span class="server-url"><?php echo esc_url( $server->server_url ); ?></span>
									</td>
									<td class="template-count"><?php echo esc_html( $server->template_count ); ?></td>
									<td class="last-sync">
										<span class="agwp-status agwp-status--<?php echo esc_attr( $server->status ); ?> sync-status">
											<?php echo esc_html( ucfirst( $server->status ) ); ?>
										</span>
										<span class="sync-time">
											(
											<?php
											if ( $server->last_sync ) {
												echo esc_html( human_time_diff( strtotime( $server->last_sync ), current_time( 'timestamp' ) ) ) . ' ' . esc_html__( 'ago', 'analogwp-library' );
											} else {
												esc_html_e( 'Never synced', 'analogwp-library' );
											}
											?>
											)
										</span>
									</td>
									<td>
										<button type="button" class="button button-small agwp-sync-connection" data-connection-id="<?php echo esc_attr( $server->id ); ?>" title="<?php esc_attr_e( 'Sync Now', 'analogwp-library' ); ?>">
											⟳
										</button>
										<button type="button" class="button button-small agwp-remove-connection" data-connection-id="<?php echo esc_attr( $server->id ); ?>" title="<?php esc_attr_e( 'Remove', 'analogwp-library' ); ?>">
											×
										</button>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
			</td>
		</tr>
		<?php
	}

	/**
	 * AJAX: Regenerate connection key.
	 *
	 * @return void
	 */
	public function ajax_regenerate_key() {
		check_ajax_referer( 'agwp-remote-settings', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'analogwp-library' ) ) );
		}

		$connection_key = Connection_Key::get_instance();
		$connection_key->revoke_and_regenerate();
		$new_code = $connection_key->generate_connection_code();

		wp_send_json_success(
			array(
				'code'    => $new_code,
				'message' => __( 'Connection key regenerated. All existing clients have been disconnected.', 'analogwp-library' ),
			)
		);
	}

	/**
	 * AJAX: Revoke client access.
	 *
	 * @return void
	 */
	public function ajax_revoke_client() {
		check_ajax_referer( 'agwp-remote-settings', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'analogwp-library' ) ) );
		}

		$connection_id = isset( $_POST['connection_id'] ) ? absint( $_POST['connection_id'] ) : 0;

		if ( ! $connection_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid connection ID.', 'analogwp-library' ) ) );
		}

		$connections_db = new Connections_DB();
		$result         = $connections_db->revoke_connection( $connection_id );

		if ( $result ) {
			wp_send_json_success( array( 'message' => __( 'Client access revoked.', 'analogwp-library' ) ) );
		} else {
			wp_send_json_error( array( 'message' => __( 'Failed to revoke client access.', 'analogwp-library' ) ) );
		}
	}

	/**
	 * AJAX: Add server connection.
	 *
	 * @return void
	 */
	public function ajax_add_connection() {
		check_ajax_referer( 'agwp-remote-settings', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'analogwp-library' ) ) );
		}

		$connection_name = isset( $_POST['connection_name'] ) ? sanitize_text_field( wp_unslash( $_POST['connection_name'] ) ) : '';
		$connection_code = isset( $_POST['connection_code'] ) ? sanitize_text_field( wp_unslash( $_POST['connection_code'] ) ) : '';

		if ( empty( $connection_code ) ) {
			wp_send_json_error( array( 'message' => __( 'Connection code is required.', 'analogwp-library' ) ) );
		}

		$connection_key = Connection_Key::get_instance();
		$result         = $connection_key->validate_connection_code( $connection_code );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		// Check if connection already exists.
		$connections_db = new Connections_DB();
		$existing       = $connections_db->connection_exists( $result['site_id'], 'client', $result['server_url'] );

		if ( $existing ) {
			// If existing connection has error status, update it instead of rejecting.
			if ( 'error' === $existing->status || empty( $existing->api_secret ) ) {
				$connections_db->update_connection(
					$existing->id,
					array(
						'connection_name' => $connection_name ?: $existing->connection_name,
						'api_key'         => $result['api_key'],
						'api_secret'      => $result['signature'],
						'template_count'  => $result['template_count'] ?? 0,
						'last_sync'       => current_time( 'mysql' ),
						'status'          => 'active',
						'error_message'   => null,
					)
				);

				wp_send_json_success(
					array(
						'message'        => __( 'Connection restored successfully!', 'analogwp-library' ),
						'connection_id'  => $existing->id,
						'template_count' => $result['template_count'] ?? 0,
					)
				);
			}

			wp_send_json_error( array( 'message' => __( 'You are already connected to this server.', 'analogwp-library' ) ) );
		}

		// Add the connection.
		$connection_id = $connections_db->add_connection(
			array(
				'mode'            => 'client',
				'connection_name' => $connection_name ?: $result['server_name'] ?? __( 'Remote Library', 'analogwp-library' ),
				'site_id'         => $result['site_id'],
				'server_url'      => $result['server_url'],
				'api_key'         => $result['api_key'],
				'api_secret'      => $result['signature'], // Store connection code signature as shared secret.
				'template_count'  => $result['template_count'] ?? 0,
				'last_sync'       => current_time( 'mysql' ),
				'status'          => 'active',
			)
		);

		if ( $connection_id ) {
			wp_send_json_success(
				array(
					'message'        => __( 'Successfully connected to server!', 'analogwp-library' ),
					'connection_id'  => $connection_id,
					'template_count' => $result['template_count'] ?? 0,
				)
			);
		} else {
			wp_send_json_error( array( 'message' => __( 'Failed to save connection.', 'analogwp-library' ) ) );
		}
	}

	/**
	 * AJAX: Remove server connection.
	 *
	 * @return void
	 */
	public function ajax_remove_connection() {
		check_ajax_referer( 'agwp-remote-settings', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'analogwp-library' ) ) );
		}

		$connection_id = isset( $_POST['connection_id'] ) ? absint( $_POST['connection_id'] ) : 0;

		if ( ! $connection_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid connection ID.', 'analogwp-library' ) ) );
		}

		$connections_db = new Connections_DB();
		$result         = $connections_db->delete_connection( $connection_id );

		if ( $result ) {
			wp_send_json_success( array( 'message' => __( 'Server connection removed.', 'analogwp-library' ) ) );
		} else {
			wp_send_json_error( array( 'message' => __( 'Failed to remove connection.', 'analogwp-library' ) ) );
		}
	}

	/**
	 * AJAX: Sync server connection.
	 *
	 * @return void
	 */
	public function ajax_sync_connection() {
		check_ajax_referer( 'agwp-remote-settings', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'analogwp-library' ) ) );
		}

		$connection_id = isset( $_POST['connection_id'] ) ? absint( $_POST['connection_id'] ) : 0;

		if ( ! $connection_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid connection ID.', 'analogwp-library' ) ) );
		}

		// TODO: Implement actual sync logic in Phase 3.
		$connections_db = new Connections_DB();
		$connections_db->update_last_sync( $connection_id );

		wp_send_json_success( array( 'message' => __( 'Sync completed.', 'analogwp-library' ) ) );
	}
}

// Initialize the settings tab.
return new Remote();
