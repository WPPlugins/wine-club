<?php
/**
 * Club Setup > Edit a club.
 *
 * @package Wine_Club_Connection
 */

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
$wine_club_created  = isset( $_GET['wine_club_notice'] ) && 'created' === sanitize_key( wp_unslash( $_GET['wine_club_notice'] ) );
$wine_club_products = Wine_Club_Admin::linkedProducts( $membershipLevel->id );
?>
<p class="cc-intro"><a href="<?php echo esc_url( admin_url( 'admin.php?page=wine-club-connection' ) ); ?>"><?php esc_html_e( 'Your clubs', 'wine-club' ); ?></a> › <?php echo esc_html( $membershipLevel->name ); ?></p>

<?php
if ( '' !== $wine_club_error ) {
	Wine_Club_Connection_UI::notice( 'problem', __( 'Your changes weren\'t saved', 'wine-club' ), esc_html( $wine_club_error ) );
} elseif ( $wine_club_created && ! $wine_club_products ) {
	Wine_Club_Connection_UI::notice(
		'done',
		__( 'Club created', 'wine-club' ),
		sprintf(
			/* translators: %s: link to create a product */
			__( 'Next, %s and pick this club under Product data > General. Buying it makes the customer a member.', 'wine-club' ),
			'<a href="' . esc_url( admin_url( 'post-new.php?post_type=product' ) ) . '">' . esc_html__( 'create the product that sells it', 'wine-club' ) . '</a>'
		)
	);
} elseif ( $wine_club_saved || $wine_club_created ) {
	Wine_Club_Connection_UI::notice( 'done', $wine_club_created ? __( 'Club created', 'wine-club' ) : __( 'Saved', 'wine-club' ) );
}
?>

<form method="post" enctype="multipart/form-data">
	<?php wp_nonce_field( 'edit_wineclub_membership_' . (int) $membershipLevel->id, 'wine_club_level_nonce' ); ?>
	<?php Wine_Club_Level_Form::fields( $membershipLevel ); ?>
	<div class="cc-actions">
		<button type="submit" id="submit" class="button button-primary"><?php esc_html_e( 'Save club', 'wine-club' ); ?></button>
		<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=wine-club-connection' ) ); ?>"><?php esc_html_e( 'Back to your clubs', 'wine-club' ); ?></a>
	</div>
</form>
