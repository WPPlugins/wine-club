<?php
/**
 * Storefront behavior that sits outside the main public class.
 *
 * 2.0.2: removed this file's replacement of WooCommerce's own
 * woocommerce_template_single_add_to_cart(). Because this plugin loads
 * before WooCommerce, that replacement won on every product page of the
 * site; it read deprecated product properties, checked a hardcoded
 * category id, and threw a PHP warning for every logged-out visitor,
 * while both of its branches did exactly what WooCommerce's version does.
 *
 * @package Wine_Club_Connection
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'woocommerce_after_shop_loop_item', 'wine_club_connection_logged_in_only_loop', 1 );
/**
 * Optional "logged-in shoppers only" storefront (a Pro-era setting that
 * some stores still carry in wineClubSettings).
 */
function wine_club_connection_logged_in_only_loop() {
	$wineClubSettings = get_option( 'wineClubSettings' );
	if ( isset( $wineClubSettings['availablePublicMembers'] ) && 1 === (int) $wineClubSettings['availablePublicMembers'] && ! is_user_logged_in() ) {
		remove_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart' );
	}
}

add_action( 'woocommerce_after_shop_loop_item', 'wine_club_connection_logged_in_only_login' );
/**
 * The login button that stands in for add to cart on that storefront.
 */
function wine_club_connection_logged_in_only_login() {
	$wineClubSettings = get_option( 'wineClubSettings' );
	if ( isset( $wineClubSettings['availablePublicMembers'] ) && 1 === (int) $wineClubSettings['availablePublicMembers'] && ! is_user_logged_in() ) {
		echo '<a href="' . esc_url( wc_get_page_permalink( 'myaccount' ) ) . '" class="button">' . esc_html__( 'Log in to buy', 'wine-club' ) . '</a>';
	}
}

add_action( 'woocommerce_payment_complete', 'wine_club_connection_complete_membership_orders' );
/**
 * Complete paid orders that contain nothing but club memberships.
 *
 * 2.0.2: this used to complete any paid order with "Club" anywhere in a
 * product name, so an order of a membership plus six bottles was marked
 * Completed (and the customer told it had shipped) before anything left
 * the building, while a tier product named without the word "Club" was
 * never completed at all. Now it keys on the product's tier link, and only
 * completes an order when every item in it is a membership. Membership
 * itself no longer waits for Completed; see addMembershipWineClubOnPurchase().
 *
 * @param int $order_id Order id.
 */
function wine_club_connection_complete_membership_orders( $order_id ) {
	$order = wc_get_order( $order_id );
	if ( ! $order || $order->has_status( 'completed' ) ) {
		return;
	}
	$items = $order->get_items();
	if ( ! $items ) {
		return;
	}
	foreach ( $items as $item ) {
		if ( ! is_a( $item, 'WC_Order_Item_Product' ) || ! (int) get_post_meta( $item->get_product_id(), 'membershipLevelId', true ) ) {
			return;
		}
	}
	if ( apply_filters( 'wine_club_connection_autocomplete_membership_orders', true, $order ) ) {
		$order->update_status( 'completed', __( 'Membership-only order completed automatically.', 'wine-club' ) );
	}
}
