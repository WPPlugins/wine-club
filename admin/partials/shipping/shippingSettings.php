<?php
/**
 * Shipping Settings: which methods each club sees at checkout.
 *
 * 2.1.0: drawn in the screen template shared with Club Connection Pro 7.0,
 * using the same club-by-method matrix as Pro's Settings > Shipping.
 *
 * @package Wine_Club_Connection
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$wine_club_has_methods = false;
foreach ( $shipping_zones as $zone ) {
	if ( count( $zone['shipping_methods'] ) > 0 ) {
		$wine_club_has_methods = true;
		break;
	}
}

Wine_Club_Connection_UI::header( __( 'Shipping Settings', 'wine-club' ) );
?>
<p class="cc-intro"><?php esc_html_e( 'Which of your WooCommerce shipping methods each club sees at checkout. Free shipping for your top club, pickup only for another. Rates themselves are set in WooCommerce.', 'wine-club' ); ?></p>

<?php
if ( $this->saved ) {
	Wine_Club_Connection_UI::notice( 'done', __( 'Saved', 'wine-club' ) );
}
?>

<section class="cc-card" aria-labelledby="cc-ship-h">
	<div class="cc-card__head">
		<div>
			<h2 id="cc-ship-h"><?php esc_html_e( 'Methods each club can use', 'wine-club' ); ?></h2>
			<p><?php esc_html_e( 'One column per method in each shipping zone. A club you add later follows the bottom row until you save its own.', 'wine-club' ); ?></p>
		</div>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=shipping' ) ); ?>"><?php esc_html_e( 'Shipping zones in WooCommerce', 'wine-club' ); ?></a>
	</div>
	<?php if ( ! $wine_club_has_methods ) : ?>
		<div class="cc-card__body">
			<p><?php esc_html_e( 'Your store has no shipping methods yet. Add them to a shipping zone in WooCommerce, then come back to choose them for each club.', 'wine-club' ); ?></p>
		</div>
	<?php else : ?>
	<form method="post" action="" id="psroles_settings" class="cc-card__body">
		<?php wp_nonce_field( 'wine_club_save_shipping', 'wine_club_shipping_nonce' ); ?>
		<div class="cc-matrix-wrap">
			<table class="cc-matrix">
				<thead>
					<tr>
						<td class="cc-matrix__corner"></td>
						<?php foreach ( $shipping_zones as $zone ) : ?>
							<?php if ( count( $zone['shipping_methods'] ) > 0 ) : ?>
								<th scope="colgroup" colspan="<?php echo (int) count( $zone['shipping_methods'] ); ?>" class="cc-matrix__zone"><?php echo esc_html( $zone['zone_name'] ); ?></th>
							<?php endif; ?>
						<?php endforeach; ?>
					</tr>
					<tr>
						<th scope="col" class="cc-matrix__rowhead"><?php esc_html_e( 'Club', 'wine-club' ); ?></th>
						<?php foreach ( $shipping_zones as $zone ) : ?>
							<?php $cc_first = true; ?>
							<?php foreach ( $zone['shipping_methods'] as $col ) : ?>
								<th scope="col" class="cc-matrix__method<?php echo $cc_first ? ' cc-matrix__first' : ''; ?>"><?php echo esc_html( $this->get_shipping_method_title( $col ) ); ?></th>
								<?php $cc_first = false; ?>
							<?php endforeach; ?>
						<?php endforeach; ?>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $wineClubs as $wineClub ) : ?>
						<?php $this->print_shipping_row( $wineClub, $shipping_zones, $methodarray ); ?>
					<?php endforeach; ?>
					<?php $this->print_shipping_row( 'nonWineClubMember', $shipping_zones, $methodarray ); ?>
				</tbody>
			</table>
		</div>
		<div class="cc-actions cc-actions--spaced">
			<input type="submit" name="Submit" class="button button-primary" value="<?php esc_attr_e( 'Save shipping methods', 'wine-club' ); ?>" />
		</div>
	</form>
	<?php endif; ?>
</section>
<?php
Wine_Club_Connection_UI::footer();
