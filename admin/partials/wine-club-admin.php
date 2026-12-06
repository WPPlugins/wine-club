<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$my_plugin_tabs = Wine_Club_Admin::tabs();

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only screen routing.
$wine_club_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'membershipLevels';
$wine_club_id  = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
// phpcs:enable
$wine_club_tab = in_array( $wine_club_tab, array( 'membershiplevels', 'addmembershiplevel', 'editmembershiplevel' ), true )
	? array(
		'membershiplevels'    => 'membershipLevels',
		'addmembershiplevel'  => 'addMembershipLevel',
		'editmembershiplevel' => 'editMembershipLevel',
	)[ $wine_club_tab ]
	: 'membershipLevels';
$membershipLevel = $wine_club_id ? MembershipLevels::find( $wine_club_id ) : null;
if ( 'editMembershipLevel' === $wine_club_tab && ! $membershipLevel ) {
	$wine_club_tab = 'membershipLevels';
}
?>

<div class="wrap" id="woo_club_main_div">

	<!-- Tab Menu -->
	<?php echo wine_club_connection_admin_tabs( $my_plugin_tabs ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside wine_club_connection_admin_tabs(). ?>

	<?php if ( 'editMembershipLevel' === $wine_club_tab ) : ?>
		<h2 class="wp-heading"><a href="<?php echo esc_url( admin_url( 'admin.php?page=wine-club-connection' ) ); ?>"><?php esc_html_e( 'Club Membership Levels', 'wine-club' ); ?></a> &gt; <?php echo esc_html( $membershipLevel->name ); ?> <span><?php esc_html_e( 'Edit membership level', 'wine-club' ); ?></span></h2>
	<?php else : ?>
		<h2 class="wp-heading"><?php esc_html_e( 'Club Membership Levels', 'wine-club' ); ?><span><?php esc_html_e( 'Create or edit membership levels', 'wine-club' ); ?></span></h2>
	<?php endif; ?>
	<hr>

	<div class="wine-club-content">
		<?php
		if ( 'addMembershipLevel' === $wine_club_tab ) {
			include plugin_dir_path( dirname( __FILE__ ) ) . 'partials/membership/addMembershipLevel.php';
		} elseif ( 'editMembershipLevel' === $wine_club_tab ) {
			include plugin_dir_path( dirname( __FILE__ ) ) . 'partials/membership/editMembershipLevel.php';
		} else {
			include plugin_dir_path( dirname( __FILE__ ) ) . 'partials/membership/membershipLevels.php';
		}
		?>
	</div>

</div>
