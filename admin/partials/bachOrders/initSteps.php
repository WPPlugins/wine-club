<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$my_plugin_tabs = Wine_Club_Admin::tabs();
$wine_club_url  = Wine_Club_Admin::proUrl( 'batch-orders-tab' );
$wine_club_n    = Wine_Club_Admin::totalMembers();

$wine_club_features = array(
	array( 'dashicons-clock', __( 'Charge the whole club in one run', 'wine-club' ), __( 'Batch Order Processing builds and charges every member\'s shipment at once, with their tier discount and shipping already applied. A dry run previews every order and total first, and nothing is charged until you say so.', 'wine-club' ) ),
	array( 'dashicons-money-alt', __( 'Stripe or Square', 'wine-club' ), __( 'Members\' cards stay on file with the processor you already use. One-off orders cover the special release or the member who wants an extra case.', 'wine-club' ) ),
	array( 'dashicons-update', __( 'Square POS, both directions', 'wine-club' ), __( 'Sign someone up in the tasting room and they become a website member. Tier and discount follow them to the register.', 'wine-club' ) ),
	array( 'dashicons-editor-ul', __( 'The Wine Picker', 'wine-club' ), __( 'Members choose their own bottles for each shipment, up to their tier\'s bottle count and your cutoff date. Anyone who doesn\'t choose gets your default box.', 'wine-club' ) ),
	array( 'dashicons-email-alt', __( 'Mailchimp sync', 'wine-club' ), __( 'Tier and status reach your list the moment they change, so club emails go to the right people without an export.', 'wine-club' ) ),
	array( 'dashicons-car', __( 'Shipping that runs itself', 'wine-club' ), __( 'A default method per tier, live rates from your WooCommerce zones, and local pickup or skip-this-shipment per member.', 'wine-club' ) ),
);
?>

<div class="wrap" id="woo_club_main_div">

	<?php echo wine_club_connection_admin_tabs( $my_plugin_tabs ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside wine_club_connection_admin_tabs(). ?>

	<div class="wcc-pro-upsell">

		<div class="wcc-pro-upsell__intro">
			<h2 class="wp-heading"><?php esc_html_e( 'Club day, without the spreadsheet', 'wine-club' ); ?></h2>
			<p class="wcc-pro-upsell__lede">
				<?php
				if ( $wine_club_n > 0 ) {
					/* translators: %d: number of club members */
					echo esc_html( sprintf( _n( 'You have %d club member. Today, each shipment means entering an order by hand. Club Connection Pro charges the whole club in one run.', 'You have %d club members. Today, each shipment means entering their orders by hand. Club Connection Pro charges the whole club in one run.', $wine_club_n, 'wine-club' ), $wine_club_n ) );
				} else {
					esc_html_e( 'This free plugin handles tiers, member pricing and member-only wines. Club Connection Pro adds everything that happens on shipment day.', 'wine-club' );
				}
				?>
			</p>
		</div>

		<ul class="wcc-pro-upsell__list">
			<?php foreach ( $wine_club_features as $wine_club_feature ) : ?>
				<li>
					<span class="dashicons <?php echo esc_attr( $wine_club_feature[0] ); ?>" aria-hidden="true"></span>
					<div>
						<strong><?php echo esc_html( $wine_club_feature[1] ); ?></strong>
						<p><?php echo esc_html( $wine_club_feature[2] ); ?></p>
					</div>
				</li>
			<?php endforeach; ?>
		</ul>

		<p class="wcc-pro-upsell__keep"><?php esc_html_e( 'Your tiers, members, discounts and shipping rules carry straight over. Pro reads the same data, so there is nothing to rebuild.', 'wine-club' ); ?></p>

		<div class="wcc-pro-upsell__cta">
			<a class="button button-primary" target="_blank" rel="noopener" href="<?php echo esc_url( $wine_club_url ); ?>"><?php esc_html_e( 'See Club Connection Pro', 'wine-club' ); ?></a>
		</div>

	</div>

</div>
