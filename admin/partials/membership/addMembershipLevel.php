<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-wine-club-level-form.php';

$wine_club_error = '';
if ( 'POST' === ( isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '' ) && isset( $_POST['wine_club_level_nonce'] ) ) {
	check_admin_referer( 'craete_wineclub_membership', 'wine_club_level_nonce' );
	list( $wine_club_error, $wine_club_saved_id ) = Wine_Club_Level_Form::save( 0 );
	if ( '' === $wine_club_error ) {
		// Headers are already sent inside the admin page, so continue with a script redirect.
		$wine_club_next = admin_url( 'admin.php?page=wine-club-connection&tab=editMembershipLevel&id=' . (int) $wine_club_saved_id . '&wine_club_notice=created' );
		echo '<script>window.location.replace(' . wp_json_encode( $wine_club_next ) . ');</script>';
		echo '<p><a href="' . esc_url( $wine_club_next ) . '">' . esc_html__( 'Membership level created. Continue.', 'wine-club' ) . '</a></p>';
		return;
	}
}
?>
<?php if ( '' !== $wine_club_error ) : ?>
	<div class="notice notice-error"><p><?php echo esc_html( $wine_club_error ); ?></p></div>
<?php endif; ?>

<h2 class="sub-heading"><?php esc_html_e( 'Add membership level', 'wine-club' ); ?></h2>

<form method="post" class="form-content" enctype="multipart/form-data">
	<?php wp_nonce_field( 'craete_wineclub_membership', 'wine_club_level_nonce' ); ?>
	<?php Wine_Club_Level_Form::fields( null ); ?>
	<div class="action_left">
		<?php submit_button( __( 'Add membership level', 'wine-club' ) ); ?>
	</div>
</form>
