<?php
/**
 * The plugin bootstrap file
 *
 * This file is read by WordPress to generate the plugin information in the plugin
 * admin area. This file also includes all of the dependencies used by the plugin,
 * registers the activation and deactivation functions, and defines a function
 * that starts the plugin.
 *
 * @link              https://wpclubconnect.com
 * @since             1.0.0
 * @package           Wine_Club_Connection
 *
 * @wordpress-plugin
 * Plugin Name:       Wine Club Connection
 * Plugin URI:        https://wpclubconnect.com/wcs-features/
 * Description:       Wine club memberships for WooCommerce: membership tiers, member pricing by category, member-only products, and shipping rules per tier.
 * Version:           2.0.2
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Godardcreative
 * Author URI:        https://wpclubconnect.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wine-club
 * Domain Path:       /languages
 * WC requires at least: 8.0
 * WC tested up to:   11.3
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

if ( ! in_array( 'woocommerce/woocommerce.php', apply_filters( 'active_plugins', get_option( 'active_plugins' ) ), true )
	&& ! ( is_multisite() && array_key_exists( 'woocommerce/woocommerce.php', (array) get_site_option( 'active_sitewide_plugins', array() ) ) ) ) {
	return;
}

define( 'WINE_CLUB_CONNECTION_VERSION', '2.0.2' );
define( 'WINE_CLUB_CONNECTION_FILE', __FILE__ );

/**
 * The code that runs during plugin activation.
 * This action is documented in includes/class-wine-club-activator.php
 */
function wine_club_connection_activate() {
	require_once plugin_dir_path( __FILE__ ) . 'includes/class-wine-club-activator.php';
	Wine_Club_Activator::activate();
}

/**
 * The code that runs during plugin deactivation.
 * This action is documented in includes/class-wine-club-deactivator.php
 */
function wine_club_connection_deactivate() {
	require_once plugin_dir_path( __FILE__ ) . 'includes/class-wine-club-deactivator.php';
	Wine_Club_Deactivator::deactivate();
}

register_activation_hook( __FILE__, 'wine_club_connection_activate' );
register_deactivation_hook( __FILE__, 'wine_club_connection_deactivate' );

/**
 * 2.0.2: declare compatibility with WooCommerce's order storage (HPOS).
 * The plugin reads and writes orders only through WooCommerce's own order
 * API, never the posts table, so it works under both storage modes. Without
 * this declaration WooCommerce flags the plugin as incompatible on stores
 * that have HPOS switched on.
 */
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);

/**
 * The core plugin class that is used to define internationalization,
 * admin-specific hooks, and public-facing site hooks.
 */
require plugin_dir_path( __FILE__ ) . 'includes/class-wine-club.php';

/**
 * Whether a product is marked "members only" and the current visitor is not
 * a member, so they should see a login prompt instead of buying it.
 *
 * @param WC_Product|false|null $product Product to check.
 * @return bool
 */
function wine_club_connection_is_locked_for_visitor( $product ) {
	// Store staff can always see and sell members-only products.
	if ( current_user_can( 'manage_woocommerce' ) ) {
		return false;
	}
	return $product
		&& is_a( $product, 'WC_Product' )
		&& 'on' === $product->get_meta( 'membership_check' )
		&& MembershipLevels::ifIsNotWineClubMember();
}

/**
 * 2.0.2: members-only products are now enforced through WooCommerce's own
 * purchasable check. The older approach only removed the add-to-cart button
 * from classic theme templates, so on block themes (and through a plain
 * ?add-to-cart= link) anyone could still buy a members-only product.
 *
 * @param bool       $purchasable Whether WooCommerce considers it purchasable.
 * @param WC_Product $product     The product.
 * @return bool
 */
function wine_club_connection_members_only_purchasable( $purchasable, $product ) {
	if ( $purchasable && wine_club_connection_is_locked_for_visitor( $product ) ) {
		return false;
	}
	return $purchasable;
}
add_filter( 'woocommerce_is_purchasable', 'wine_club_connection_members_only_purchasable', 10, 2 );

/**
 * Variations inherit the members-only flag from their parent product.
 *
 * @param bool                 $purchasable Whether WooCommerce considers it purchasable.
 * @param WC_Product_Variation $variation   The variation.
 * @return bool
 */
function wine_club_connection_members_only_variation_purchasable( $purchasable, $variation ) {
	if ( $purchasable && $variation->get_parent_id() ) {
		$parent = wc_get_product( $variation->get_parent_id() );
		if ( wine_club_connection_is_locked_for_visitor( $parent ) ) {
			return false;
		}
	}
	return $purchasable;
}
add_filter( 'woocommerce_variation_is_purchasable', 'wine_club_connection_members_only_variation_purchasable', 10, 2 );

/**
 * Where a visitor goes to sign in or join.
 *
 * @return string
 */
function wine_club_connection_login_url() {
	$url = wc_get_page_permalink( 'myaccount' );
	return $url ? $url : wp_login_url();
}

/* Replace the loop add to cart button with a login link on members-only products. */
add_action( 'woocommerce_before_shop_loop_item', 'wine_club_connection_loop_button' );
/**
 * Swap the loop add-to-cart button for a login link on members-only products.
 */
function wine_club_connection_loop_button() {
	global $product;
	// 2026-08-23 QC pass: checks both that the product is marked members-only
	// AND that the current visitor doesn't hold a valid membership tier.
	if ( wine_club_connection_is_locked_for_visitor( $product ) ) {
		remove_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 10 );
	} elseif ( ! has_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart' ) ) {
		add_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 10 );
	}
}

add_action( 'woocommerce_after_shop_loop_item', 'wine_club_connection_loop_login' );
/**
 * Print the login link in the shop loop for members-only products.
 */
function wine_club_connection_loop_login() {
	global $product;
	if ( wine_club_connection_is_locked_for_visitor( $product ) ) {
		echo '<a href="' . esc_url( wine_club_connection_login_url() ) . '" class="button wine-club-members-login">' . esc_html__( 'Members only: log in', 'wine-club' ) . '</a>';
	}
}

add_action( 'woocommerce_single_product_summary', 'wine_club_connection_single_login', 30 );
/**
 * Print the login prompt on a members-only single product page.
 */
function wine_club_connection_single_login( $the_product = null ) {
	global $product;
	static $printed = array();
	$the_product = $the_product ? $the_product : $product;
	if ( wine_club_connection_is_locked_for_visitor( $the_product ) && empty( $printed[ $the_product->get_id() ] ) ) {
		$printed[ $the_product->get_id() ] = true;
		echo '<p class="wine-club-members-only-notice">' . esc_html__( 'This wine is reserved for club members.', 'wine-club' ) . '</p>';
		echo '<a class="button alt wine-club-members-login" href="' . esc_url( wine_club_connection_login_url() ) . '">' . esc_html__( 'Log in to buy', 'wine-club' ) . '</a>';
	}
}

/**
 * Block themes build the product page from blocks, so the classic summary
 * hook above never runs there. Add the same prompt after the add-to-cart
 * block (which renders nothing for a product the visitor can't buy).
 *
 * @since 2.0.2
 * @param string $content Block html.
 * @param array  $block   Block.
 * @return string
 */
function wine_club_connection_block_login( $content, $block ) {
	$names = array( 'woocommerce/add-to-cart-form', 'woocommerce/add-to-cart-with-options' );
	if ( empty( $block['blockName'] ) || ! in_array( $block['blockName'], $names, true ) || ! is_product() ) {
		return $content;
	}
	$product = wc_get_product( get_the_ID() );
	if ( ! wine_club_connection_is_locked_for_visitor( $product ) ) {
		return $content;
	}
	ob_start();
	wine_club_connection_single_login( $product );
	return $content . ob_get_clean();
}
add_filter( 'render_block', 'wine_club_connection_block_login', 10, 2 );

/**
 * Create the plugin's admin tab bar.
 *
 * @param array       $tabs    Page slug => label (labels may carry simple markup).
 * @param string|null $current Current page slug.
 * @return string
 */
function wine_club_connection_admin_tabs( $tabs, $current = null ) {

	if ( is_null( $current ) ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only tab highlight.
		$current = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	}
	$content  = '';
	$content .= '<div id="woo-club-header-logo"><img src="' . esc_url( plugin_dir_url( __FILE__ ) . 'admin/images/wineclubconnection.png' ) . '" alt="' . esc_attr__( 'Wine Club Connection', 'wine-club' ) . '"></div>';
	$content .= '<h2 class="nav-tab-wrapper">';
	foreach ( $tabs as $location => $tabname ) {
		$class    = ( $current === $location ) ? ' nav-tab-active' : '';
		$content .= '<a class="nav-tab' . esc_attr( $class ) . '" href="' . esc_url( admin_url( 'admin.php?page=' . $location ) ) . '">' . wp_kses( $tabname, array( 'span' => array( 'style' => array() ), 'b' => array() ) ) . '</a>';
	}
	$content .= '</h2>';
	return $content;
}


/**
 * Begins execution of the plugin.
 *
 * Since everything within the plugin is registered via hooks,
 * then kicking off the plugin from this point in the file does
 * not affect the page life cycle.
 *
 * @since    1.0.0
 */
function wine_club_connection_run() {

	$plugin = new Wine_Club();
	$plugin->run();
}
wine_club_connection_run();
