<?php

/**
 * Title: Orbis core admin
 * Description:
 * Copyright: Copyright (c) 2005 - 2011
 * Company: Pronamic
 *
 * @author Remco Tolsma
 * @version 1.0
 */
class Orbis_Core_Admin {
	/**
	 * Settings
	 *
	 * @var Orbis_Core_Settings
	 */
	private $settings;

	//////////////////////////////////////////////////

	/**
	 * Constructs and initialize an Orbis core admin
	 *
	 * @param Orbis_Plugin $plugin
	 */
	public function __construct(
		/**
		 * Plugin
		 */
		private $plugin
	) {
		// Actions
		add_action( 'admin_menu', $this->admin_menu( ... ) );

		add_action( 'admin_enqueue_scripts', $this->admin_enqueue_scripts( ... ) );

		add_filter( 'menu_order', $this->menu_order( ... ) );
		add_filter( 'custom_menu_order', $this->custom_menu_order( ... ) );

		add_action( 'wp_ajax_orbis_install_plugin', $this->orbis_install_plugin( ... ) );
		add_action( 'wp_ajax_orbis_activate_plugin', $this->orbis_activate_plugin( ... ) );

		// Users
		add_action( 'show_user_profile', $this->user_profile( ... ) );
		add_action( 'edit_user_profile', $this->user_profile( ... ) );

		add_action( 'personal_options_update', $this->user_update( ... ) );
		add_action( 'edit_user_profile_update', $this->user_update( ... ) );

		// Settings
		$this->settings = new Orbis_Core_Settings();
	}

	//////////////////////////////////////////////////

	/**
	 * Admin enqueue scripts
	 */
	public function admin_enqueue_scripts() {
		$screen = get_current_screen();

		// Orbis screen
		if ( str_contains( $screen->id, 'orbis' ) ) {
			// Select2
			wp_enqueue_style( 'select2' );

			wp_enqueue_script( 'select2' );
			wp_enqueue_script( 'select2-i18n' );

			// Orbis autocomplete
			wp_enqueue_script( 'orbis-autocomplete' );

			// jQuery datepicker
			$this->plugin->enqueue_jquery_datepicker();

			// General
			wp_enqueue_style(
				'wp-orbis-admin',
				$this->plugin->plugin_url( 'admin/css/orbis.css' )
			);
		}

		// Orbis plugins screen
		if ( 'orbis_page_orbis_plugins' === $screen->id ) {
			wp_enqueue_script(
				'orbis-plugins-script',
				$this->plugin->plugin_url( 'includes/js/orbis-plugins.js' ),
				[ 'jquery', 'thickbox' ]
			);

			wp_localize_script(
				'orbis-plugins-script',
				'orbis_plugins_script_strings',
				[
					'install_button_text'      => __( 'Install', 'orbis' ),
					'activate_button_text'     => __( 'Activate', 'orbis' ),
					'active_button_text'       => __( 'Active', 'orbis' ),
					'error_message_unknown'    => __( 'An unknown error occurred', 'orbis' ),
					'error_message_connection' => __( 'Could not connect to the server', 'orbis' ),
				]
			);

			wp_enqueue_style( 'thickbox' );
		}
	}

	//////////////////////////////////////////////////

	/**
	 * Admin menu
	 */
	public function admin_menu() {
		/*
		 * @see https://github.com/woothemes/woocommerce/blob/v2.0.13/admin/woocommerce-admin-init.php#L62
		 * @see http://codex.wordpress.org/Function_Reference/add_menu_page
		 */
		global $menu;

		$menu['54.1-orbis'] = [ '', 'read', 'separator-orbis', '', 'wp-menu-separator orbis' ]; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$menu['54.3-orbis'] = [ '', 'read', 'separator-orbis-last', '', 'wp-menu-separator orbis' ]; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		add_menu_page(
			__( 'Orbis', 'orbis' ), // page_title
			__( 'Orbis', 'orbis' ), // menu_title
			'manage_orbis', // capability
			'orbis', // menu_slug
			$this->page( ... ), // function
			// @codingStandardsIgnoreStart
			'data:image/svg+xml;base64,' . base64_encode( file_get_contents( plugin_dir_path( $this->plugin->file ) . 'images/orbis-icon-menu.svg' ) ), // icon_url
			// @codingStandardsIgnoreEnd
			// phpcs recommends WP_Filesystem instead of file_get_contents(). This is needlessly complex and not necessary.
			54.2
		);

		// @see wp-admin/menu.php
		add_submenu_page(
			'orbis', // parent_slug
			__( 'Orbis Settings', 'orbis' ), // page_title
			__( 'Settings', 'orbis' ), // menu_title
			'manage_options', // capability
			'orbis_settings', // menu_slug
			$this->page_settings( ... ) // function
		);

		add_submenu_page(
			'orbis', // parent_slug
			__( 'Orbis Plugins', 'orbis' ), // page_title
			__( 'Plugins', 'orbis' ), // menu_title
			'manage_options', // capability
			'orbis_plugins', // menu_slug
			$this->page_plugins( ... ) // function
		);
	}

	/**
	 * Group the menu items of all Orbis plugins between two separators, in a logical order.
	 *
	 * Orbis menu items that are not listed here are added to the end of the group.
	 *
	 * @param string[] $menu_order Menu slugs in their current order.
	 * @return string[]
	 */
	public function menu_order( $menu_order ) {
		$index = array_search( 'separator-orbis', $menu_order, true );

		if ( false === $index ) {
			return $menu_order;
		}

		$orbis_order = [
			'separator-orbis',
			'orbis',
			'orbis-inbox',

			// Relations.
			'edit.php?post_type=orbis_contact',
			'edit.php?post_type=orbis_organization',
			'edit.php?post_type=orbis_person',
			'edit.php?post_type=orbis_contact_group',
			'edit.php?post_type=orbis_mailing',

			// Sales.
			'edit.php?post_type=orbis_deal',
			'edit.php?post_type=orbis_product',
			'edit.php?post_type=orbis_subscription',
			'edit.php?post_type=orbis_credit_case',

			// Work.
			'edit.php?post_type=orbis_project',
			'edit.php?post_type=orbis_task',
			'orbis_timesheets',
			'edit.php?post_type=orbis_team',
			'edit.php?post_type=orbis_checklist_item',
			'edit.php?post_type=orbis_email_example',

			// Hosting and management.
			'edit.php?post_type=orbis_domain_name',
			'edit.php?post_type=orbis_server_host',
			'edit.php?post_type=orbis_sg_account',
			'edit.php?post_type=orbis_wp_install',
			'edit.php?post_type=orbis_monitor',
			'edit.php?post_type=orbis_keychain',
		];

		$is_orbis_item = fn( $item ) => in_array( $item, [ 'separator-orbis', 'separator-orbis-last', 'orbis' ], true ) || str_starts_with( $item, 'orbis-' ) || str_contains( $item, 'orbis_' );
		$is_other_item = fn( $item ) => ! $is_orbis_item( $item );

		$orbis_items = array_diff( array_filter( $menu_order, $is_orbis_item ), [ 'separator-orbis-last' ] );

		return array_merge(
			array_filter( array_slice( $menu_order, 0, $index ), $is_other_item ),
			array_intersect( $orbis_order, $orbis_items ),
			array_diff( $orbis_items, $orbis_order ),
			[ 'separator-orbis-last' ],
			array_filter( array_slice( $menu_order, $index ), $is_other_item )
		);
	}

	/**
	 * Custom menu order
	 *
	 * @return boolean
	 */
	public function custom_menu_order() {
		return true;
	}

	//////////////////////////////////////////////////

	public function page() {
		$this->plugin->plugin_include( 'admin/page-dashboard.php' );
	}

	public function page_settings() {
		$this->plugin->plugin_include( 'admin/page-settings.php' );
	}

	public function page_plugins() {
		$this->plugin->plugin_include( 'admin/page-plugins.php' );
	}

	//////////////////////////////////////////////////

	/**
	 * User update
	 */
	public function user_update( $user_id ) {
		$orbis_user = filter_input( INPUT_POST, 'orbis_user', FILTER_VALIDATE_BOOLEAN );

		update_user_meta( $user_id, '_orbis_user', $orbis_user ? 'true' : 'false' );

		if ( \array_key_exists( 'orbis_email_subscriptions', $_POST ) ) {
			$current = \get_user_meta( $user_id, '_orbis_email_subscriptions', false );

			$subscriptions = \array_map( sanitize_text_field( ... ), wp_unslash( $_POST['orbis_email_subscriptions'] ) );
			$subscriptions = \array_filter( $subscriptions );

			$added   = \array_diff( $subscriptions, $current );
			$removed = \array_diff( $current, $subscriptions );

			foreach ( $added as $subscription ) {
				\add_user_meta( $user_id, '_orbis_email_subscriptions', $subscription );
			}

			foreach ( $removed as $subscription ) {
				\delete_user_meta( $user_id, '_orbis_email_subscriptions', $subscription );
			}
		}
	}

	//////////////////////////////////////////////////

	/**
	 * User profile
	 */
	public function user_profile( $user ) {
		$orbis_user = get_user_meta( $user->ID, '_orbis_user', true );

		$email_subscriptions = get_user_meta( $user->ID, '_orbis_email_subscriptions', false );

		?>
		<h3><?php _e( 'Orbis', 'orbis' ); ?></h3>

		<table class="form-table">
			<tr>
				<th>
					<label for="orbis_user">
						<?php _e( 'Orbis User', 'orbis' ); ?>
					</label>
				</th>
				<td>
					<fieldset>
						<legend class="screen-reader-text"><span><?php _e( 'Orbis User', 'orbis' ); ?></span></legend>

						<label for="orbis_user">
							<input name="orbis_user" type="checkbox" id="orbis_user" value="1" <?php checked( 'true' === $orbis_user ); ?> />

							<?php _e( 'Show user in Orbis.', 'orbis' ); ?>
						</label><br />
					</fieldset>
				</td>
			</tr>
			<tr>
				<th>
					<?php _e( 'Email preferences', 'orbis' ); ?>

					<input name="orbis_email_subscriptions[]" type="hidden" value="" />
				</th>
				<td>
					<fieldset>
						<legend class="screen-reader-text"><span><?php _e( 'Daily update', 'orbis' ); ?></span></legend>

						<label for="orbis_email_subscription_daily_update">
							<input name="orbis_email_subscriptions[]" type="checkbox" id="orbis_email_subscription_daily_update" value="daily_update" <?php checked( in_array( 'daily_update', $email_subscriptions, true ) ); ?> />

							<?php _e( 'Daily update', 'orbis' ); ?>
						</label><br />
					</fieldset>
				</td>
			</tr>
		</table>
		<?php
	}

	//////////////////////////////////////////////////

	/**
	 * Called through the WordPress AJAX hook. Installs a plugin that matches the slug passed through the $_POST variable.
	 */
	public function orbis_install_plugin() {
		$plugin_slug = filter_input( INPUT_POST, 'plugin_slug', FILTER_UNSAFE_RAW );
		$plugin_slug = ( null === $plugin_slug ) ? '' : sanitize_text_field( wp_unslash( $plugin_slug ) );

		if ( ! $plugin_slug ) {
			die(
				wp_json_encode(
					[
						'success' => false,
						'message' => __( 'The plugin could not be found', 'orbis' ),
					]
				)
			);
		}

		check_ajax_referer( 'manage-plugin-' . $plugin_slug, 'nonce' );

		$plugin_installer = new Orbis_Plugin_Manager( $this->plugin );

		$result = $plugin_installer->install_plugin( $plugin_slug );

		if ( is_wp_error( $result ) ) {
			die(
				wp_json_encode(
					[
						'success'    => false,
						'error_code' => $result->get_error_code(),
						'message'    => $result->get_error_message(),
					]
				)
			);
		}

		die(
			wp_json_encode(
				[
					'success' => true,
					'message' => __( 'The plugin was installed and activated successfully', 'orbis' ),
				]
			)
		);
	}

	/**
	 * Called through the WordPress AJAX hook. Activates a plugin that matches the slug passed through the $_POST variable.
	 */
	public function orbis_activate_plugin() {
		$plugin_slug = filter_input( INPUT_POST, 'plugin_slug', FILTER_UNSAFE_RAW );
		$plugin_slug = ( null === $plugin_slug ) ? '' : sanitize_text_field( wp_unslash( $plugin_slug ) );

		if ( ! $plugin_slug ) {
			die(
				wp_json_encode(
					[
						'success' => false,
						'message' => __( 'The plugin could not be found', 'orbis' ),
					]
				)
			);
		}

		check_ajax_referer( 'manage-plugin-' . $plugin_slug, 'nonce' );

		$plugin_installer = new Orbis_Plugin_Manager( $this->plugin );

		$result = $plugin_installer->activate_plugin( $plugin_slug );

		if ( is_wp_error( $result ) ) {
			die(
				wp_json_encode(
					[
						'success'    => false,
						'error_code' => $result->get_error_code(),
						'message'    => $result->get_error_message(),
					]
				)
			);
		}

		die(
			wp_json_encode(
				[
					'success' => true,
					'message' => __( 'The plugin was activated successfully', 'orbis' ),
				]
			)
		);
	}
}
