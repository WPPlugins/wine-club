<?php
/**
 * Welcome email body. WooCommerce wraps this in the store's own email
 * header, colors and footer (WooCommerce > Settings > Emails), so it
 * carries no branding of its own.
 *
 * Available: $membership (tier row), $order (WC_Order), $store (store name).
 *
 * @package Wine_Club_Connection
 * @since   2.0.2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$wine_club_first_name = $order->get_billing_first_name();
$wine_club_image      = isset( $membership->imageUrl ) ? esc_url( $membership->imageUrl ) : '';
?>
<?php if ( '' !== $wine_club_image ) : ?>
<p style="text-align:center;margin:0 0 24px;"><img src="<?php echo esc_url( $wine_club_image ); ?>" alt="<?php echo esc_attr( $membership->name ); ?>" style="max-width:100%;height:auto;" /></p>
<?php endif; ?>

<?php if ( $wine_club_first_name ) : ?>
<p>
	<?php
	/* translators: %s: customer first name */
	echo esc_html( sprintf( __( 'Hi %s,', 'wine-club' ), $wine_club_first_name ) );
	?>
</p>
<?php endif; ?>

<?php echo wp_kses_post( wpautop( make_clickable( esc_html( (string) $membership->emailText ) ) ) ); ?>

<?php if ( '' !== trim( (string) $membership->description ) ) : ?>
<h2><?php echo esc_html( $membership->name ); ?></h2>
	<?php echo wp_kses_post( wpautop( esc_html( (string) $membership->description ) ) ); ?>
<?php endif; ?>

<p>
	<a href="<?php echo esc_url( wc_get_account_endpoint_url( 'wineClubMembership' ) ); ?>"><?php esc_html_e( 'View your membership', 'wine-club' ); ?></a>
</p>

<p>
	<?php
	/* translators: %s: store name */
	echo esc_html( sprintf( __( 'Cheers, %s', 'wine-club' ), $store ) );
	?>
</p>
