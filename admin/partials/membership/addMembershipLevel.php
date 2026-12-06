<?php
/**
 * Club Setup > Add a club.
 *
 * @package Wine_Club_Connection
 */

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
		echo '<p><a href="' . esc_url( $wine_club_next ) . '">' . esc_html__( 'Club created. Continue.', 'wine-club' ) . '</a></p>';
		return;
	}
}
?>
<p class="cc-intro"><a href="<?php echo esc_url( admin_url( 'admin.php?page=wine-club-connection' ) ); ?>"><?php esc_html_e( 'Your clubs', 'wine-club' ); ?></a> › <?php esc_html_e( 'Add a club', 'wine-club' ); ?></p>

<?php
if ( '' !== $wine_club_error ) {
	Wine_Club_Connection_UI::notice( 'problem', __( 'The club wasn\'t saved', 'wine-club' ), esc_html( $wine_club_error ) );
}
?>

<form method="post" enctype="multipart/form-data">
	<?php wp_nonce_field( 'craete_wineclub_membership', 'wine_club_level_nonce' ); ?>
	<?php Wine_Club_Level_Form::fields( null ); ?>
	<div class="cc-actions">
		<button type="submit" id="submit" class="button button-primary"><?php esc_html_e( 'Add club', 'wine-club' ); ?></button>
		<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=wine-club-connection' ) ); ?>"><?php esc_html_e( 'Cancel', 'wine-club' ); ?></a>
	</div>
</form>
