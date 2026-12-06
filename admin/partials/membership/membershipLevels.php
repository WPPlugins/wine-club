<?php
/**
 * Club Setup > Your clubs.
 *
 * Each club shows whether it can do its job: a product to join through,
 * and categories for the discount to apply to. Those are the two gaps
 * that leave a club silently doing nothing.
 *
 * @package Wine_Club_Connection
 * @since   2.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$wine_club_add_url = admin_url( 'admin.php?page=wine-club-connection&tab=addMembershipLevel' );

$this->adminNotices();

$wine_club_rows   = array();
$wine_club_issues = 0;
foreach ( $wine_club_clubs as $wine_club_club ) {
	$wine_club_products = Wine_Club_Admin::linkedProducts( $wine_club_club->id );
	$wine_club_cats     = Wine_Club_Helpers::discountCategoryIds( $wine_club_club );
	$wine_club_names    = array();
	foreach ( $wine_club_cats as $wine_club_cat_id ) {
		$wine_club_term = get_term( $wine_club_cat_id, 'product_cat' );
		if ( $wine_club_term && ! is_wp_error( $wine_club_term ) ) {
			$wine_club_names[] = $wine_club_term->name;
		}
	}
	$wine_club_needs = array();
	if ( ! $wine_club_products ) {
		$wine_club_needs[] = __( 'No product sells this club yet, so customers can\'t join it.', 'wine-club' );
	}
	if ( $wine_club_club->orderDiscount > 0 && ! $wine_club_names ) {
		$wine_club_needs[] = __( 'No discount categories, so the member discount applies to nothing.', 'wine-club' );
	}
	$wine_club_issues += $wine_club_needs ? 1 : 0;
	$wine_club_rows[]  = array( $wine_club_club, $wine_club_products, $wine_club_names, $wine_club_needs );
}
?>

<p class="cc-intro"><?php esc_html_e( 'Your clubs: what each one costs members less, and how customers join it.', 'wine-club' ); ?></p>

<?php if ( ! $wine_club_clubs ) : ?>

	<section class="cc-card" aria-labelledby="cc-start-h">
		<div class="cc-card__head">
			<div>
				<h2 id="cc-start-h"><?php esc_html_e( 'Set up your first club', 'wine-club' ); ?></h2>
				<p><?php esc_html_e( 'Three steps, about ten minutes.', 'wine-club' ); ?></p>
			</div>
		</div>
		<ul class="cc-steps">
			<?php
			Wine_Club_Connection_UI::step(
				array(
					'tone'    => 'needs',
					'title'   => __( 'Create a club', 'wine-club' ),
					'status'  => __( 'Give it a name, a member discount and the product categories the discount covers.', 'wine-club' ),
					'actions' => '<a class="button button-primary" href="' . esc_url( $wine_club_add_url ) . '">' . esc_html__( 'Add a club', 'wine-club' ) . '</a>',
				)
			);
			Wine_Club_Connection_UI::step(
				array(
					'tone'   => 'optional',
					'label'  => __( 'Next', 'wine-club' ),
					'title'  => __( 'Sell it as a product', 'wine-club' ),
					'status' => __( 'Create a WooCommerce product for the membership and pick this club under Product data > General. Buying it makes the customer a member.', 'wine-club' ),
				)
			);
			Wine_Club_Connection_UI::step(
				array(
					'tone'   => 'optional',
					'title'  => __( 'Choose shipping for each club', 'wine-club' ),
					'status' => __( 'Free shipping for your top club, pickup only for another. Until you choose, every club sees every method.', 'wine-club' ),
				)
			);
			?>
		</ul>
	</section>

<?php else : ?>

	<?php if ( $wine_club_issues ) : ?>
		<?php
		Wine_Club_Connection_UI::notice(
			'needs',
			/* translators: %d: number of clubs */
			sprintf( _n( '%d club needs a step before it can work', '%d clubs need a step before they can work', $wine_club_issues, 'wine-club' ), $wine_club_issues ),
			__( 'Details are next to each club below.', 'wine-club' )
		);
		?>
	<?php endif; ?>

	<section class="cc-card" aria-labelledby="cc-clubs-h">
		<div class="cc-card__head">
			<div>
				<h2 id="cc-clubs-h"><?php esc_html_e( 'Your clubs', 'wine-club' ); ?></h2>
				<p><?php esc_html_e( 'Members see their discount whenever they shop signed in.', 'wine-club' ); ?></p>
			</div>
			<a class="button button-primary" href="<?php echo esc_url( $wine_club_add_url ); ?>"><?php esc_html_e( 'Add a club', 'wine-club' ); ?></a>
		</div>
		<ul class="cc-steps">
			<?php foreach ( $wine_club_rows as $wine_club_row ) : ?>
				<?php
				list( $wine_club_club, $wine_club_products, $wine_club_names, $wine_club_needs ) = $wine_club_row;

				$wine_club_count = MembershipLevels::memberCount( $wine_club_club->id );
				$wine_club_facts = array();
				$wine_club_facts[] = $wine_club_club->orderDiscount > 0
					/* translators: %s: discount percentage */
					? sprintf( __( '%s%% off', 'wine-club' ), wc_format_localized_decimal( $wine_club_club->orderDiscount ) )
					: __( 'No discount', 'wine-club' );
				if ( $wine_club_names ) {
					/* translators: %s: list of product categories */
					$wine_club_facts[] = sprintf( __( 'on %s', 'wine-club' ), implode( ', ', $wine_club_names ) );
				}
				/* translators: %d: number of members */
				$wine_club_members_text = sprintf( _n( '%d member', '%d members', $wine_club_count, 'wine-club' ), $wine_club_count );

				$wine_club_help = array();
				if ( $wine_club_count ) {
					$wine_club_help[] = '<a href="' . esc_url( admin_url( 'users.php?wineClubMembershipLevel[]=' . (int) $wine_club_club->id ) ) . '">' . esc_html( $wine_club_members_text ) . '</a>';
				} else {
					$wine_club_help[] = esc_html( $wine_club_members_text );
				}
				if ( $wine_club_products ) {
					/* translators: %s: product name */
					$wine_club_help[] = sprintf( esc_html__( 'Join through %s', 'wine-club' ), '<a href="' . esc_url( get_edit_post_link( $wine_club_products[0] ) ) . '">' . esc_html( get_the_title( $wine_club_products[0] ) ) . '</a>' );
				}
				foreach ( $wine_club_needs as $wine_club_need ) {
					$wine_club_help[] = '<strong>' . esc_html( $wine_club_need ) . '</strong>';
				}

				$wine_club_actions  = '<a class="button" href="' . esc_url( admin_url( 'admin.php?page=wine-club-connection&tab=editMembershipLevel&id=' . (int) $wine_club_club->id ) ) . '">' . esc_html__( 'Edit', 'wine-club' ) . '</a>';
				if ( ! $wine_club_products ) {
					$wine_club_actions .= '<a class="button" href="' . esc_url( admin_url( 'post-new.php?post_type=product' ) ) . '">' . esc_html__( 'Create its product', 'wine-club' ) . '</a>';
				}
				$wine_club_actions .= '<a class="cc-link-danger button-delete" href="' . esc_url( Wine_Club_Admin::deleteUrl( $wine_club_club->id ) ) . '">' . esc_html__( 'Delete', 'wine-club' ) . '</a>';

				Wine_Club_Connection_UI::step(
					array(
						'tone'    => $wine_club_needs ? 'needs' : 'done',
						'label'   => $wine_club_needs ? __( 'Needs you', 'wine-club' ) : __( 'Ready', 'wine-club' ),
						'title'   => $wine_club_club->name,
						'status'  => implode( ' ', $wine_club_facts ),
						'help'    => implode( ' · ', $wine_club_help ),
						'actions' => $wine_club_actions,
					)
				);
				?>
			<?php endforeach; ?>
		</ul>
	</section>

<?php endif; ?>

<section class="cc-card cc-card--flat cc-card--info" aria-labelledby="cc-pro-h">
	<div>
		<h2 id="cc-pro-h"><?php esc_html_e( 'Shipment day, in one run', 'wine-club' ); ?></h2>
		<p>
			<?php
			if ( $wine_club_members > 0 ) {
				/* translators: %d: number of club members */
				echo esc_html( sprintf( _n( 'Club Connection Pro builds your %d member\'s shipment with their discount and shipping applied, previews it in a dry run, then charges the card on file.', 'Club Connection Pro builds all %d members\' shipments with their discounts and shipping applied, previews them in a dry run, then charges the cards on file.', $wine_club_members, 'wine-club' ), $wine_club_members ) );
			} else {
				esc_html_e( 'Club Connection Pro builds every member\'s shipment with their discount and shipping applied, previews it in a dry run, then charges the cards on file.', 'wine-club' );
			}
			?>
		</p>
	</div>
	<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=wine-club-connection-bach-orders' ) ); ?>"><?php esc_html_e( 'How Club Orders work', 'wine-club' ); ?></a>
</section>
