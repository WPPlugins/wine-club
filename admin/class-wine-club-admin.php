<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once plugin_dir_path( dirname( __FILE__ ) ) . 'models/User.php';
require_once plugin_dir_path( dirname( __FILE__ ) ) . 'models/MembershipLevels.php';
require_once plugin_dir_path( __FILE__ ) . 'class-wine-club-connection-ui.php';

/**
 * The admin-specific functionality of the plugin.
 *
 * @link       https://wpclubconnect.com
 * @since      1.0.0
 *
 * @package    Wine_Club_Connection
 * @subpackage Wine_Club_Connection/admin
 */
class Wine_Club_Admin {

	/**
	 * The ID of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $plugin_name    The ID of this plugin.
	 */
	private $plugin_name;

	/**
	 * The version of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $version    The current version of this plugin.
	 */
	private $version;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 * @param      string $plugin_name       The name of this plugin.
	 * @param      string $version    The version of this plugin.
	 */
	public function __construct( $plugin_name, $version ) {

		$this->plugin_name = $plugin_name;
		$this->version     = $version;
	}

	/**
	 * The plugin's admin tabs.
	 *
	 * @since 2.0.2
	 * @return array
	 */
	public static function tabs() {
		return array(
			'wine-club-connection'                   => esc_html__( 'Club Setup', 'wine-club' ),
			'wine-club-connection-shipping-settings' => esc_html__( 'Shipping Settings', 'wine-club' ),
			'wine-club-connection-bach-orders'       => '<span style="color:#555">' . esc_html__( 'Club Orders', 'wine-club' ) . '<b> (Pro)</b></span>',
		);
	}

	/**
	 * Link to Club Connection Pro, tagged so the store can see which screen
	 * a visit came from.
	 *
	 * @since 2.0.2
	 * @param string $placement Where the link sits.
	 * @return string
	 */
	public static function proUrl( $placement ) {
		return add_query_arg(
			array(
				'utm_source'   => 'wine-club-free',
				'utm_medium'   => 'plugin',
				'utm_campaign' => 'upgrade',
				'utm_content'  => sanitize_key( $placement ),
			),
			'https://wpclubconnect.com/wcs-features/'
		);
	}

	/**
	 * Products that sell a club (published, private or draft), up to five.
	 *
	 * @since 2.1.0
	 * @param int $level_id Tier id.
	 * @return int[]
	 */
	public static function linkedProducts( $level_id ) {
		return get_posts(
			array(
				'post_type'      => 'product',
				'post_status'    => array( 'publish', 'private', 'draft' ),
				'posts_per_page' => 5,
				'fields'         => 'ids',
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- small, admin-only lookup.
				'meta_query'     => array(
					array(
						'key'   => 'membershipLevelId',
						'value' => (int) $level_id,
					),
				),
			)
		);
	}

	/**
	 * Everyone currently holding any tier.
	 *
	 * @since 2.0.2
	 * @return int
	 */
	public static function totalMembers() {
		$total = 0;
		foreach ( MembershipLevels::getAll() as $level ) {
			$total += MembershipLevels::memberCount( $level->id );
		}
		return $total;
	}

	/**
	 * Whether the current admin screen is one of this plugin's.
	 *
	 * @return bool
	 */
	private function is_plugin_screen() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only screen check.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		return in_array( $page, array_keys( self::tabs() ), true );
	}

	/**
	 * Register the stylesheets for the admin area.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_styles() {
		wp_enqueue_style( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'css/wine-club-admin.css', array(), $this->version, 'all' );
		// 2.1.0: the screen template shared with Club Connection Pro 7.0.
		if ( $this->is_plugin_screen() ) {
			wp_enqueue_style( $this->plugin_name . '-ui', plugin_dir_url( __FILE__ ) . 'css/club-admin.css', array(), $this->version, 'all' );
		}
	}

	/**
	 * Register the JavaScript for the admin area.
	 *
	 * 2.0.2: the old admin script bundled its own copy of jQuery 3.3.1 (plus
	 * a demo app for a select widget the plugin never used) and assigned it
	 * to window.jQuery. On the Club Setup screens that replaced WordPress's
	 * own jQuery and jQuery Migrate, and anything WooCommerce or other
	 * plugins had attached to them. The plugin now uses WordPress's jQuery.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_scripts() {
		if ( $this->is_plugin_screen() ) {
			wp_enqueue_script( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'js/wine-club-admin.js', array( 'jquery' ), $this->version, true );
			wp_localize_script(
				$this->plugin_name,
				'wineClubAdmin',
				array(
					'confirmDelete' => __( 'Delete this membership level? This cannot be undone.', 'wine-club' ),
				)
			);
		}
	}

	/**
	 * Register the administration menu for this plugin into the WordPress Dashboard menu.
	 *
	 * @since    1.0.0
	 */
	public function add_plugin_admin_menu() {
		add_menu_page( __( 'Wine Club Connection membership levels', 'wine-club' ), __( 'Wine Club Connection', 'wine-club' ), 'manage_woocommerce', $this->plugin_name, array( $this, 'adminDisplay' ), plugin_dir_url( __FILE__ ) . 'images/winelogo.png' );

		add_submenu_page( $this->plugin_name, __( 'Club Setup', 'wine-club' ), __( 'Club Setup', 'wine-club' ), 'manage_woocommerce', $this->plugin_name, array( $this, 'adminDisplay' ) );
	}

	/**
	 * Add settings action link to the plugins page.
	 *
	 * @since    1.0.0
	 * @param array $links Links.
	 * @return array
	 */
	public function add_action_links( $links ) {
		$settings_link = array(
			'<a href="' . esc_url( admin_url( 'admin.php?page=' . $this->plugin_name ) ) . '">' . esc_html__( 'Settings', 'wine-club' ) . '</a>',
			'<a href="' . esc_url( self::proUrl( 'plugins-list' ) ) . '" target="_blank" rel="noopener" style="font-weight:600">' . esc_html__( 'Go Pro', 'wine-club' ) . '</a>',
		);
		return array_merge( $settings_link, $links );
	}

	/**
	 * Render the settings page for this plugin.
	 *
	 * @since    1.0.0
	 */
	public function adminDisplay() {
		include_once 'partials/wine-club-admin.php';
	}

	public function addMembershipLevel() {
		include_once 'partials/membership/addMembershipLevel.php';
	}

	/**
	 * Add membership level to general product data
	 *
	 * @since    1.0.0
	 */
	public function addMembershipLevelToGeneralProductData() {
		global $post;
		$membershipLevels = array( 0 => __( 'Product is not connected to membership level', 'wine-club' ) );

		foreach ( MembershipLevels::getAll() as $membershipLevel ) {
			$membershipLevels[ $membershipLevel->id ] = $membershipLevel->name;
		}

		?>
		<div class="product_custom_field ">
			<div style="padding-left: 12px;"><h4><?php esc_html_e( 'Wine Club Connection Product Settings', 'wine-club' ); ?></h4><?php esc_html_e( 'If this product is a membership, select the associated membership level below. You can also choose to make this product available to members only.', 'wine-club' ); ?></div>
			<div class='options_group' style='max-width:50%'>
			<?php
			woocommerce_wp_select(
				array(
					'id'      => 'membershipLevelId',
					'name'    => 'membershipLevelId',
					'class'   => 'membershipLevelId',
					'label'   => __( 'Membership level:', 'wine-club' ),
					'value'   => get_post_meta( $post->ID, 'membershipLevelId', true ),
					'options' => $membershipLevels,
				)
			);
			?>
			</div>
		</div>
		<div class="product_custom_field ">
			<div class='options_group'>
			<?php $value = get_post_meta( $post->ID, 'membership_check', true ); ?>
			<p class="form-field"><label for="membership_check"><?php esc_html_e( 'This is for members only:', 'wine-club' ); ?></label>
				<input type="checkbox" name="membership_check" id="membership_check" <?php checked( 'on', $value ); ?>><span class="description"><?php esc_html_e( 'Check this box to require a membership to purchase this product', 'wine-club' ); ?></span>
			</p>
			</div>
		</div>
		<hr style="border-top-color:#eee;border-bottom:0px" />
		<?php
	}

	/**
	 * Save the membership level data to product
	 *
	 * WooCommerce verifies its own product-save nonce before this hook runs.
	 *
	 * @since 1.0.0
	 * @param int $post_id Product id.
	 */
	public function saveMembershipLevelData( $post_id ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified by WooCommerce (woocommerce_meta_nonce) before woocommerce_process_product_meta.
		$level_id = isset( $_POST['membershipLevelId'] ) ? absint( $_POST['membershipLevelId'] ) : 0;
		if ( 0 === $level_id ) {
			delete_post_meta( $post_id, 'membershipLevelId' );
		} else {
			update_post_meta( $post_id, 'membershipLevelId', $level_id );
		}
		// 2.0.2: an unchecked box is not posted at all; this used to read the
		// missing field anyway and log a PHP warning on every product save.
		if ( empty( $_POST['membership_check'] ) ) {
			delete_post_meta( $post_id, 'membership_check' );
		} else {
			update_post_meta( $post_id, 'membership_check', 'on' );
		}
		// phpcs:enable
	}

	/**
	 * The nonce-protected delete link for a tier.
	 *
	 * @since 2.0.2
	 * @param int $id Tier id.
	 * @return string
	 */
	public static function deleteUrl( $id ) {
		return wp_nonce_url( admin_url( 'admin.php?page=wine-club-connection&deleteMembership=1&id=' . (int) $id ), 'wine_club_delete_membership_' . (int) $id );
	}

	/**
	 * Delete membership function
	 *
	 * 2.0.2 security fix: this ran on admin_init with no capability or nonce
	 * check, and admin_init also fires for logged-out requests to
	 * admin-ajax.php. Anyone on the internet could delete a store's tiers
	 * with one request per id. It now requires manage_woocommerce, a valid
	 * nonce, and a tier with no members still assigned.
	 *
	 * @since 1.0.0
	 */
	public function deleteMembership() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nonce verified below.
		if ( ! isset( $_GET['deleteMembership'] ) ) {
			return;
		}
		$id   = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$back = admin_url( 'admin.php?page=wine-club-connection&tab=membershipLevels' );

		if ( ! $id || ! current_user_can( 'manage_woocommerce' ) || ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'wine_club_delete_membership_' . $id ) ) {
			wp_safe_redirect( add_query_arg( 'wine_club_notice', 'delete_failed', $back ) );
			exit;
		}

		if ( ! MembershipLevels::find( $id ) ) {
			wp_safe_redirect( $back );
			exit;
		}

		$members = MembershipLevels::memberCount( $id );
		if ( $members > 0 ) {
			wp_safe_redirect(
				add_query_arg(
					array(
						'wine_club_notice' => 'delete_has_members',
						'members'          => $members,
					),
					$back
				)
			);
			exit;
		}

		global $wpdb;
		$wpdb->delete( $wpdb->prefix . 'wineClubMembershipLevels', array( 'id' => $id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		wp_safe_redirect( add_query_arg( 'wine_club_notice', 'deleted', $back ) );
		exit;
	}


	/**
	 *  Adding wine club connection membership to user profile
	 *
	 *  @since 1.0.0
	 *  @param WP_User $user User.
	 */
	public function addWineClubMembershipToUserProfile( $user ) {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$membershipLevels = MembershipLevels::getAll();
		$current          = (int) get_user_meta( $user->ID, 'wineClubMembershipLevel', true );

		User::checkIfUserProcessManullyDateExpired( $user->ID );
		?>
		<h3 class="wineClubHeading"><?php esc_html_e( 'Wine Club Connection User Settings', 'wine-club' ); ?></h3>
		<?php wp_nonce_field( 'wine_club_profile_' . $user->ID, 'wine_club_profile_nonce' ); ?>
		<table class="form-table wineClubTable">
			<tr>
				<th><label for="wineClubMembershipLevel"><?php esc_html_e( 'Wine club connection membership level:', 'wine-club' ); ?></label></th>
				<td>
					<select name="wineClubMembershipLevel" id="wineClubMembershipLevel">
						<option value="0"><?php esc_html_e( 'No membership', 'wine-club' ); ?></option>
						<?php foreach ( $membershipLevels as $membershipLevel ) : ?>
							<option value="<?php echo (int) $membershipLevel->id; ?>" <?php selected( $current, (int) $membershipLevel->id ); ?>><?php echo esc_html( $membershipLevel->name ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th></th>
				<td><p class="description"><?php esc_html_e( 'Local pickup, skip shipment and order notes are used by Batch Order Processing in Club Connection Pro when it builds each shipment.', 'wine-club' ); ?></p></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Local pickup', 'wine-club' ); ?></th>
				<td>
					<fieldset>
						<input name="wineClubLocalPickup" type="hidden" value="0">
						<label for="wineClubLocalPickup">
							<input name="wineClubLocalPickup" type="checkbox" id="wineClubLocalPickup" value="1" <?php checked( (bool) get_user_meta( $user->ID, 'wineClubLocalPickup', true ) ); ?>>
							<?php esc_html_e( 'Local pickup', 'wine-club' ); ?>
						</label>
					</fieldset>
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Skip shipment', 'wine-club' ); ?></th>
				<td>
					<fieldset>
						<input name="wineClubProcesManully" type="hidden" value="0">
						<label for="wineClubProcesManully">
							<input name="wineClubProcesManully" type="checkbox" id="wineClubProcesManully" value="1" <?php checked( (bool) get_user_meta( $user->ID, 'wineClubProcesManully', true ) ); ?>>
							<?php esc_html_e( 'Skip shipment', 'wine-club' ); ?>
						</label>
					</fieldset>
				</td>
			</tr>
			<tr>
				<th><label for="wineClubProcesManullyTillDate"><?php esc_html_e( 'Skip shipment until:', 'wine-club' ); ?></label> <small><?php esc_html_e( '(Leave blank to skip until you turn it off)', 'wine-club' ); ?></small></th>
				<td>
					<input min="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>" name="wineClubProcesManullyTillDate" type="date" id="wineClubProcesManullyTillDate" value="<?php echo esc_attr( get_user_meta( $user->ID, 'wineClubProcesManullyTillDate', true ) ); ?>">
				</td>
			</tr>
			<tr class="user-wineClubProcesManullyNotes-wrap">
				<th><label for="wineClubProcesManullyNotes"><?php esc_html_e( 'Customer order notes:', 'wine-club' ); ?></label></th>
				<td>
					<textarea name="wineClubProcesManullyNotes" id="wineClubProcesManullyNotes" rows="5" cols="30"><?php echo esc_textarea( get_user_meta( $user->ID, 'wineClubProcesManullyNotes', true ) ); ?></textarea>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 *  Update wineClubMembership in user profile meta
	 *
	 *  @since 1.0.0
	 *  @param int $user_id User id.
	 */
	public function updateWineClubMembershipToUserProfile( $user_id ) {

		if ( ! current_user_can( 'edit_user', $user_id ) || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		// WordPress checks its own update-user nonce first; this one confirms the club fields came from this form.
		if ( ! isset( $_POST['wine_club_profile_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wine_club_profile_nonce'] ) ), 'wine_club_profile_' . $user_id ) ) {
			return;
		}

		if ( isset( $_POST['wineClubMembershipLevel'] ) ) {

			// 2026-08-13 QC pass: an invalid tier id is ignored rather than written.
			$requested_level_id = absint( $_POST['wineClubMembershipLevel'] );
			$requested_level    = $requested_level_id ? MembershipLevels::find( $requested_level_id ) : null;
			$current_level_id   = (int) get_user_meta( $user_id, 'wineClubMembershipLevel', true );

			if ( ( ! $requested_level_id || $requested_level ) && $requested_level_id !== $current_level_id ) {
				$membershipOld = $current_level_id ? MembershipLevels::find( $current_level_id ) : null;
				update_user_meta( $user_id, 'wineClubMembershipLevel', $requested_level_id );
				do_action( 'wineClubMembershipUpdated', $user_id, $membershipOld ? $membershipOld->name : '', $requested_level ? $requested_level->name : '' );
			}
		}

		if ( isset( $_POST['wineClubProcesManully'] ) ) {
			update_user_meta( $user_id, 'wineClubProcesManully', absint( $_POST['wineClubProcesManully'] ) ? 1 : 0 );
		}

		if ( isset( $_POST['wineClubLocalPickup'] ) ) {
			update_user_meta( $user_id, 'wineClubLocalPickup', absint( $_POST['wineClubLocalPickup'] ) ? 1 : 0 );
		}

		if ( isset( $_POST['wineClubProcesManullyTillDate'] ) ) {
			$date = sanitize_text_field( wp_unslash( $_POST['wineClubProcesManullyTillDate'] ) );
			if ( '' === $date || false !== DateTime::createFromFormat( 'Y-m-d', $date ) ) {
				update_user_meta( $user_id, 'wineClubProcesManullyTillDate', $date );
			}
		}

		if ( isset( $_POST['wineClubProcesManullyNotes'] ) ) {
			update_user_meta( $user_id, 'wineClubProcesManullyNotes', sanitize_textarea_field( wp_unslash( $_POST['wineClubProcesManullyNotes'] ) ) );
		}
	}

	/**
	 *  Add Membersip Level To Contact Method /wp-admin/users.php
	 *
	 *  @since 1.0.0
	 *  @param array $contactmethods Contact methods.
	 *  @return array
	 */
	public function addMembershipLevelToContactMethod( $contactmethods ) {
		// 2.0.2: no longer adds a free-text "contact method" field. It wrote
		// to a meta key nothing read, beside the real tier dropdown below it.
		return $contactmethods;
	}

	/**
	 *  Add membership level to user table /wp-admin/users.php
	 *
	 *  @since 1.0.0
	 *  @param array $column Columns.
	 *  @return array
	 */
	public function addMembershipLevelToUserTable( $column ) {
		$column['membershipLevel'] = __( 'Club membership', 'wine-club' );
		return $column;
	}

	/**
	 *  Add membership level to user row /wp-admin/users.php
	 *
	 *  @since 1.0.0
	 *  @param string $val         Value.
	 *  @param string $column_name Column.
	 *  @param int    $user_id     User id.
	 *  @return string
	 */
	public function membershipLevelUserRowInUserTable( $val, $column_name, $user_id ) {
		if ( 'membershipLevel' !== $column_name ) {
			return $val;
		}
		$membershipLevelId = (int) get_user_meta( $user_id, 'wineClubMembershipLevel', true );
		if ( ! $membershipLevelId ) {
			return $val;
		}
		$membership = MembershipLevels::find( $membershipLevelId );
		return $membership ? esc_html( $membership->name ) : esc_html__( 'Deleted membership level', 'wine-club' );
	}

	/**
	 *  Add membership level filter /wp-admin/users.php
	 *
	 *  @since 1.0.0
	 *  @param string $which Top or bottom.
	 */
	public function addWineClubMembershipLevelFilter( $which = 'top' ) {
		if ( 'top' !== $which ) {
			return;
		}
		$selected = self::requestedFilterLevel();
		echo ' <label class="screen-reader-text" for="wineClubMembershipLevelFilter">' . esc_html__( 'Filter by club membership', 'wine-club' ) . '</label>';
		echo '<select name="wineClubMembershipLevel[]" id="wineClubMembershipLevelFilter" style="float:none;margin-left:10px;"><option value="">' . esc_html__( 'Membership level', 'wine-club' ) . '</option>';
		foreach ( MembershipLevels::getAll() as $membershipLevel ) {
			echo '<option value="' . (int) $membershipLevel->id . '"' . selected( $selected, (int) $membershipLevel->id, false ) . '>' . esc_html( $membershipLevel->name ) . '</option>';
		}
		// 2.0.2: the select was never closed, so browsers swallowed the Filter button into it.
		echo '</select>';
		echo '<input type="submit" class="button" value="' . esc_attr__( 'Filter', 'wine-club' ) . '">';
	}

	/**
	 * The tier id requested in the users list filter, or 0.
	 *
	 * @return int
	 */
	private static function requestedFilterLevel() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only list filter.
		if ( empty( $_GET['wineClubMembershipLevel'] ) ) {
			return 0;
		}
		$raw = wp_unslash( $_GET['wineClubMembershipLevel'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cast to int below.
		// phpcs:enable
		$raw = is_array( $raw ) ? reset( $raw ) : $raw;
		return absint( $raw );
	}

	/**
	 *  Filter users by membership /wp-admin/users.php
	 *
	 *  @since 1.0.0
	 *  @param WP_User_Query $query Query.
	 */
	public function filterUsersByWineClubMembershipLevel( $query ) {
		global $pagenow;

		if ( is_admin() && 'users.php' === $pagenow ) {
			$section = self::requestedFilterLevel();
			if ( $section ) {
				$query->set(
					'meta_query',
					array(
						array(
							'key'   => 'wineClubMembershipLevel',
							'value' => $section,
						),
					)
				);
			}
		}
	}

	/**
	 * Notices for the Club Setup screen.
	 *
	 * @since 2.0.2
	 */
	public function adminNotices() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- display only.
		if ( ! $this->is_plugin_screen() || empty( $_GET['wine_club_notice'] ) ) {
			return;
		}
		$notice  = sanitize_key( wp_unslash( $_GET['wine_club_notice'] ) );
		$members = isset( $_GET['members'] ) ? absint( $_GET['members'] ) : 0;
		// phpcs:enable
		$messages = array(
			'deleted'            => array( 'success', __( 'Club deleted.', 'wine-club' ) ),
			'delete_failed'      => array( 'error', __( 'That delete link expired. Please try again.', 'wine-club' ) ),
			/* translators: %d: number of members */
			'delete_has_members' => array( 'warning', sprintf( _n( 'This club still has %d member. Move them to another club first, then delete it.', 'This club still has %d members. Move them to another club first, then delete it.', $members, 'wine-club' ), $members ) ),
		);
		if ( isset( $messages[ $notice ] ) ) {
			$tone = array(
				'success' => 'done',
				'error'   => 'problem',
				'warning' => 'needs',
			);
			Wine_Club_Connection_UI::notice( $tone[ $messages[ $notice ][0] ], $messages[ $notice ][1] );
		}
	}
}
