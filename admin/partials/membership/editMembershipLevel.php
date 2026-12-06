<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-wine-club-level-form.php';

// $membershipLevel is loaded by partials/wine-club-admin.php.
$wine_club_error = '';
$wine_club_saved = false;
if ( 'POST' === ( isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '' ) && isset( $_POST['wine_club_level_nonce'] ) ) {
	check_admin_referer( 'edit_wineclub_membership_' . (int) $membershipLevel->id, 'wine_club_level_nonce' );
	list( $wine_club_error ) = Wine_Club_Level_Form::save( (int) $membershipLevel->id );
	if ( '' === $wine_club_error ) {
		$wine_club_saved = true;
		$_POST           = array(); // Show the saved values, not the posted ones.
		$membershipLevel = MembershipLevels::find( $membershipLevel->id );
	}
}
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
$wine_club_created = isset( $_GET['wine_club_notice'] ) && 'created' === sanitize_key( wp_unslash( $_GET['wine_club_notice'] ) );
?>
<?php if ( '' !== $wine_club_error ) : ?>
	<div class="notice notice-error"><p><?php echo esc_html( $wine_club_error ); ?></p></div>
<?php elseif ( $wine_club_saved || $wine_club_created ) : ?>
	<div class="notice notice-success is-dismissible">
		<p>
			<?php echo $wine_club_created ? esc_html__( 'Membership level created.', 'wine-club' ) : esc_html__( 'Membership level saved.', 'wine-club' ); ?>
			<?php if ( $wine_club_created ) : ?>
				<?php esc_html_e( 'Next: link it to a product under Product data > General so customers can join.', 'wine-club' ); ?>
			<?php endif; ?>
		</p>
	</div>
<?php endif; ?>

<h2 class="sub-heading"><?php esc_html_e( 'Edit membership level', 'wine-club' ); ?></h2>

<form method="post" class="form-content" enctype="multipart/form-data">
	<?php wp_nonce_field( 'edit_wineclub_membership_' . (int) $membershipLevel->id, 'wine_club_level_nonce' ); ?>
	<?php Wine_Club_Level_Form::fields( $membershipLevel ); ?>
	<div class="action_left">
		<?php submit_button( __( 'Save settings', 'wine-club' ) ); ?>
	</div>
</form>
