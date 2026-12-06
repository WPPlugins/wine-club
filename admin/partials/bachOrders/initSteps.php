<?php
/**
 * Club Orders (Pro): what Club Connection Pro adds on shipment day.
 *
 * 2.1.0: drawn in the screen template shared with Club Connection Pro 7.0,
 * so it reads as a preview of the screens a store gets when it upgrades.
 *
 * @package Wine_Club_Connection
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$wine_club_url = Wine_Club_Admin::proUrl( 'club-orders-tab' );
$wine_club_n   = Wine_Club_Admin::totalMembers();

$wine_club_features = array(
	array( __( 'Charge the whole club in one run', 'wine-club' ), __( 'Club Orders builds every member\'s shipment with their discount and shipping applied. A dry run previews each order and total first, and nothing is charged until you say so.', 'wine-club' ) ),
	array( __( 'Stripe or Square', 'wine-club' ), __( 'Members\' cards stay on file with the processor you already use. One-off orders cover a special release or the member who wants an extra case.', 'wine-club' ) ),
	array( __( 'Square POS, both directions', 'wine-club' ), __( 'Sign someone up in the tasting room and they become a website member. Their club and discount follow them to the register.', 'wine-club' ) ),
	array( __( 'The Wine Picker', 'wine-club' ), __( 'Members choose their own bottles for each shipment, up to their club\'s bottle count and your cutoff date. Anyone who doesn\'t choose gets your default box.', 'wine-club' ) ),
	array( __( 'Reports for club day', 'wine-club' ), __( 'A shipping manifest, a pickup sign-in sheet and a failed-cards list for every run.', 'wine-club' ) ),
	array( __( 'Members and Mailchimp', 'wine-club' ), __( 'A members screen with pickup, skip-a-shipment and cards on file, and club status kept current in Mailchimp.', 'wine-club' ) ),
);

Wine_Club_Connection_UI::header( __( 'Club Orders', 'wine-club' ), array( __( 'Club Connection Pro', 'wine-club' ), 'optional' ) );
?>
<p class="cc-intro">
	<?php
	if ( $wine_club_n > 0 ) {
		/* translators: %d: number of club members */
		echo esc_html( sprintf( _n( 'You have %d club member. Today, each shipment means entering an order by hand. Club Connection Pro charges the whole club in one run.', 'You have %d club members. Today, each shipment means entering their orders by hand. Club Connection Pro charges the whole club in one run.', $wine_club_n, 'wine-club' ), $wine_club_n ) );
	} else {
		esc_html_e( 'This plugin handles your clubs, member pricing and members-only wines. Club Connection Pro adds everything that happens on shipment day.', 'wine-club' );
	}
	?>
</p>

<section class="cc-card" aria-labelledby="cc-pro-h">
	<div class="cc-card__head">
		<div>
			<h2 id="cc-pro-h"><?php esc_html_e( 'What Club Connection Pro adds', 'wine-club' ); ?></h2>
			<p><?php esc_html_e( 'The same screens you\'re using now, with these added.', 'wine-club' ); ?></p>
		</div>
	</div>
	<ul class="cc-features">
		<?php foreach ( $wine_club_features as $wine_club_feature ) : ?>
			<li>
				<h3><?php echo esc_html( $wine_club_feature[0] ); ?></h3>
				<p><?php echo esc_html( $wine_club_feature[1] ); ?></p>
			</li>
		<?php endforeach; ?>
	</ul>
</section>

<section class="cc-card cc-card--flat cc-card--info" aria-labelledby="cc-carry-h">
	<div>
		<h2 id="cc-carry-h"><?php esc_html_e( 'Your clubs carry straight over', 'wine-club' ); ?></h2>
		<p><?php esc_html_e( 'Pro reads the same clubs, members, discounts and shipping rules, so there is nothing to rebuild.', 'wine-club' ); ?></p>
	</div>
	<a class="button button-primary" target="_blank" rel="noopener" href="<?php echo esc_url( $wine_club_url ); ?>"><?php esc_html_e( 'See Club Connection Pro', 'wine-club' ); ?></a>
</section>
<?php
Wine_Club_Connection_UI::footer();
