<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Emails to the store when a club member changes their details or cancels.
 *
 * 2.0.2:
 * - Only club members trigger these emails. Every customer's address change
 *   used to email the store, which buried the member changes that matter.
 * - Customer-entered values are escaped before going into the HTML email.
 * - A missing "before" snapshot no longer throws PHP warnings or sends an
 *   email listing every field as changed.
 * - The subject carries the store's name instead of the plugin's.
 */
class Wine_Club_Admin_Notifications {

	private $plugin_name;
	private $version;
	private $adminEmail;

	/**
	 * Fields compared for each address type.
	 *
	 * @var string[]
	 */
	private $fields = array( 'first_name', 'last_name', 'company', 'email', 'phone', 'address_1', 'address_2', 'city', 'state', 'postcode', 'country' );

	public function __construct( $plugin_name, $version ) {
		$this->plugin_name = $plugin_name;
		$this->version     = $version;
		$this->adminEmail  = get_option( 'admin_email' );
	}

	/**
	 * Whether a user currently holds a valid tier.
	 *
	 * @param int $userId User id.
	 * @return bool
	 */
	private function isMember( $userId ) {
		$level = get_user_meta( $userId, 'wineClubMembershipLevel', true );
		return $level && MembershipLevels::find( $level );
	}

	/**
	 * The "before" snapshot taken when the member opened the form, or null.
	 *
	 * @param int $userId User id.
	 * @return object|null
	 */
	private function oldData( $userId ) {
		$old = get_transient( 'wc_old_user_data' . $userId );
		return is_object( $old ) ? $old : null;
	}

	/**
	 * Send email if user change his email
	 *
	 * @since 1.0.0
	 * @param int $userId User id.
	 */
	public function userChangedEmailSendNotification( $userId ) {
		$oldUserData = $this->oldData( $userId );
		$user        = get_userdata( $userId );
		if ( ! $oldUserData || ! $user || ! $this->isMember( $userId ) ) {
			return;
		}

		if ( (string) $oldUserData->user_email !== (string) $user->user_email ) {
			$lines = array(
				__( 'A club member updated their email address.', 'wine-club' ),
				/* translators: 1: first name, 2: last name */
				sprintf( __( 'Member: %1$s %2$s', 'wine-club' ), $user->first_name, $user->last_name ),
				/* translators: %s: email address */
				sprintf( __( 'New email: %s', 'wine-club' ), $user->user_email ),
				/* translators: %s: email address */
				sprintf( __( 'Old email: %s', 'wine-club' ), $oldUserData->user_email ),
			);
			$this->send( $lines );
		}
	}

	/**
	 * Send email if address changes
	 *
	 * @since 1.0.0
	 * @param int $userId User id.
	 */
	public function userChangedAddressSendNotification( $userId ) {
		$oldUserData = $this->oldData( $userId );
		$user        = get_userdata( $userId );
		if ( ! $oldUserData || ! $user || ! $this->isMember( $userId ) ) {
			return;
		}

		foreach ( array( 'billing', 'shipping' ) as $type ) {
			$changes = $this->changes( $type, $oldUserData, $user );
			if ( ! $changes ) {
				continue;
			}
			$lines = array(
				/* translators: %s: billing or shipping */
				sprintf( __( 'A club member updated their %s details.', 'wine-club' ), 'billing' === $type ? __( 'billing', 'wine-club' ) : __( 'shipping', 'wine-club' ) ),
				/* translators: 1: first name, 2: last name, 3: email */
				sprintf( __( 'Member: %1$s %2$s (%3$s)', 'wine-club' ), $user->first_name, $user->last_name, $user->user_email ),
				'',
			);
			foreach ( $changes as $field => $pair ) {
				/* translators: 1: field name, 2: new value, 3: old value */
				$lines[] = sprintf( __( '%1$s: %2$s (was: %3$s)', 'wine-club' ), $field, $pair[1], $pair[0] );
			}
			$this->send( $lines );
		}
	}

	/**
	 * Tell the store a member cancelled from My Account.
	 *
	 * @since 2.0.2
	 * @param int    $userId  User id.
	 * @param string $oldTier Tier name they left.
	 */
	public function memberCancelledSendNotification( $userId, $oldTier ) {
		$user = get_userdata( $userId );
		if ( ! $user ) {
			return;
		}
		$lines = array(
			/* translators: %s: tier name */
			sprintf( __( 'A member cancelled their %s membership from their account page.', 'wine-club' ), $oldTier ? $oldTier : __( 'club', 'wine-club' ) ),
			/* translators: 1: first name, 2: last name, 3: email */
			sprintf( __( 'Member: %1$s %2$s (%3$s)', 'wine-club' ), $user->first_name, $user->last_name, $user->user_email ),
			'',
			__( 'A quick personal note often brings members back.', 'wine-club' ),
		);
		/* translators: %s: store name */
		$this->send( $lines, __( '[%s] A club member cancelled', 'wine-club' ) );
	}

	/**
	 * Save old user data and meta for later comparison for non-standard fields (phone, address etc.)
	 *
	 * @since 1.0.0
	 */
	public function saveOldUserData() {
		$userId = get_current_user_id();
		if ( ! $userId ) {
			return;
		}
		$user = get_userdata( $userId );
		if ( ! $user ) {
			return;
		}
		$snapshot             = new stdClass();
		$snapshot->user_email = $user->user_email;
		foreach ( array( 'billing', 'shipping' ) as $type ) {
			foreach ( $this->fields as $field ) {
				$key              = $type . '_' . $field;
				$snapshot->{$key} = (string) get_user_meta( $userId, $key, true );
			}
		}
		// 1 hour should be sufficient.
		set_transient( 'wc_old_user_data' . $userId, $snapshot, HOUR_IN_SECONDS );
	}

	/**
	 * Cleanup when done
	 *
	 * @since 1.0.0
	 * @param int $userId User id.
	 */
	public function cleanUpOldData( $userId ) {
		delete_transient( 'wc_old_user_data' . $userId );
	}

	/**
	 * Fields that changed, as label => array( old, new ).
	 *
	 * @param string  $type        billing|shipping.
	 * @param object  $oldUserData Snapshot.
	 * @param WP_User $user        User.
	 * @return array
	 */
	private function changes( $type, $oldUserData, $user ) {
		$labels  = array(
			'first_name' => __( 'First name', 'wine-club' ),
			'last_name'  => __( 'Last name', 'wine-club' ),
			'company'    => __( 'Company', 'wine-club' ),
			'email'      => __( 'Email', 'wine-club' ),
			'phone'      => __( 'Phone', 'wine-club' ),
			'address_1'  => __( 'Address line 1', 'wine-club' ),
			'address_2'  => __( 'Address line 2', 'wine-club' ),
			'city'       => __( 'City', 'wine-club' ),
			'state'      => __( 'State', 'wine-club' ),
			'postcode'   => __( 'Postcode', 'wine-club' ),
			'country'    => __( 'Country', 'wine-club' ),
		);
		$changes = array();
		foreach ( $this->fields as $field ) {
			$key = $type . '_' . $field;
			if ( ! property_exists( $oldUserData, $key ) ) {
				continue;
			}
			$old = (string) $oldUserData->{$key};
			$new = (string) get_user_meta( $user->ID, $key, true );
			if ( $old !== $new ) {
				$changes[ $labels[ $field ] ] = array( $old, $new );
			}
		}
		return $changes;
	}

	/**
	 * Send a plain, escaped notice to the store.
	 *
	 * @param string[] $lines   Plain text lines.
	 * @param string   $subject Subject format with %s for the store name.
	 */
	private function send( $lines, $subject = '' ) {
		$store   = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		/* translators: %s: store name */
		$subject = sprintf( $subject ? $subject : __( '[%s] Club member profile update', 'wine-club' ), $store );
		$html    = implode( '<br>', array_map( 'esc_html', $lines ) );
		wp_mail( $this->adminEmail, $subject, $html, array( 'Content-Type: text/html; charset=UTF-8' ) );
	}
}
