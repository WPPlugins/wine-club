<?php
/**
 * Club Setup: the clubs list and the add/edit forms.
 *
 * 2.1.0: drawn inside the screen template shared with Club Connection Pro 7.0.
 *
 * @package Wine_Club_Connection
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only screen routing.
$wine_club_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
$wine_club_id  = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
// phpcs:enable
$wine_club_views = array(
	'addmembershiplevel'  => 'addMembershipLevel',
	'editmembershiplevel' => 'editMembershipLevel',
);
$wine_club_tab   = isset( $wine_club_views[ $wine_club_tab ] ) ? $wine_club_views[ $wine_club_tab ] : 'membershipLevels';
$membershipLevel = $wine_club_id ? MembershipLevels::find( $wine_club_id ) : null;
if ( 'editMembershipLevel' === $wine_club_tab && ! $membershipLevel ) {
	$wine_club_tab = 'membershipLevels';
}

$wine_club_clubs   = MembershipLevels::getAll();
$wine_club_members = Wine_Club_Admin::totalMembers();
$wine_club_pill    = null;
if ( 'membershipLevels' === $wine_club_tab ) {
	if ( ! $wine_club_clubs ) {
		$wine_club_pill = array( __( 'No clubs yet', 'wine-club' ), 'needs' );
	} else {
		$wine_club_pill = array(
			sprintf(
				/* translators: 1: number of clubs, 2: number of members */
				__( '%1$s · %2$s', 'wine-club' ),
				/* translators: %d: number of clubs */
				sprintf( _n( '%d club', '%d clubs', count( $wine_club_clubs ), 'wine-club' ), count( $wine_club_clubs ) ),
				/* translators: %d: number of members */
				sprintf( _n( '%d member', '%d members', $wine_club_members, 'wine-club' ), $wine_club_members )
			),
			'done',
		);
	}
}

Wine_Club_Connection_UI::header( __( 'Club Setup', 'wine-club' ), $wine_club_pill );

if ( 'addMembershipLevel' === $wine_club_tab ) {
	include plugin_dir_path( dirname( __FILE__ ) ) . 'partials/membership/addMembershipLevel.php';
} elseif ( 'editMembershipLevel' === $wine_club_tab ) {
	include plugin_dir_path( dirname( __FILE__ ) ) . 'partials/membership/editMembershipLevel.php';
} else {
	include plugin_dir_path( dirname( __FILE__ ) ) . 'partials/membership/membershipLevels.php';
}

Wine_Club_Connection_UI::footer();
