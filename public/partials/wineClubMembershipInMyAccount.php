<?php
/**
 * My Account > Wine club membership.
 *
 * The cancel form is handled in wine_club_connection_handle_cancel()
 * (public/class-wine-club-public.php) before the page renders.
 *
 * @package Wine_Club_Connection
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$wine_club_level = Wine_Club_Public::currentTier();

$wine_club_products = new WP_Query(
	array(
		'post_type'      => 'product',
		'post_status'    => 'publish',
		'posts_per_page' => 20,
		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- small, admin-defined set of tier products.
		'meta_query'     => array(
			array(
				'key'     => 'membershipLevelId',
				'value'   => '0',
				'compare' => '>',
			),
		),
	)
);
?>

<?php if ( $wine_club_level ) : ?>
	<h2>
		<?php
		/* translators: %s: membership tier name */
		echo esc_html( sprintf( __( 'Your membership: %s', 'wine-club' ), $wine_club_level->name ) );
		?>
	</h2>
	<?php if ( '' !== trim( (string) $wine_club_level->description ) ) : ?>
		<?php echo wp_kses_post( wpautop( esc_html( $wine_club_level->description ) ) ); ?>
	<?php endif; ?>
	<?php if ( $wine_club_level->orderDiscount > 0 ) : ?>
		<p>
			<?php
			/* translators: %s: discount percentage */
			echo esc_html( sprintf( __( 'Your member price is %s%% off eligible wines, applied automatically when you shop signed in.', 'wine-club' ), wc_format_localized_decimal( $wine_club_level->orderDiscount ) ) );
			?>
		</p>
	<?php endif; ?>
<?php else : ?>
	<h2><?php esc_html_e( 'Wine club membership', 'wine-club' ); ?></h2>
	<p><?php esc_html_e( 'Join the club for member pricing and member-only wines.', 'wine-club' ); ?></p>
<?php endif; ?>

<?php if ( $wine_club_products->have_posts() ) : ?>
	<h3 style="margin-top:30px">
		<?php $wine_club_level ? esc_html_e( 'Switch membership level', 'wine-club' ) : esc_html_e( 'Join the club', 'wine-club' ); ?>
	</h3>

	<ul class="products joinWineClubList">
		<?php
		while ( $wine_club_products->have_posts() ) :
			$wine_club_products->the_post();
			wc_get_template_part( 'content', 'product' );
		endwhile;
		?>
	</ul>
	<?php wp_reset_postdata(); ?>
<?php endif; ?>

<?php if ( $wine_club_level ) : ?>
	<hr style="margin-top:40px">
	<form method="post" id="membershipLevelCancelForm" onsubmit="return window.confirm('<?php echo esc_js( __( 'Are you sure you want to cancel your membership?', 'wine-club' ) ); ?>');">
		<?php wp_nonce_field( 'cancelMembership_nonce' ); ?>
		<input type="hidden" name="wine_club_cancel_membership" value="1">
		<button type="submit" class="woocommerce-Button button"><?php esc_html_e( 'Cancel membership', 'wine-club' ); ?></button>
	</form>
<?php endif; ?>
