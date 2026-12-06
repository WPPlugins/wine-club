<?php

/**
 * The public-facing functionality of the plugin.
 *
 * @link       https://wpclubconnect.com
 * @since      1.0.0
 *
 * @package    Wine_Club_Connection
 * @subpackage Wine_Club_Connection/public
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once plugin_dir_path( dirname( __FILE__ ) ) . 'admin/helpers/class-wine-club-helpers.php';
require_once plugin_dir_path( dirname( __FILE__ ) ) . 'models/MembershipLevels.php';

/**
 * The public-facing functionality of the plugin.
 *
 * @package    Wine_Club_Connection
 * @subpackage Wine_Club_Connection/public
 */
class Wine_Club_Public {

	/**
	 * The ID of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $plugin_name    The ID of this plugin.
	 */
	private $plugin_name;

	/**
	 * The version of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $version    The current version of this plugin.
	 */
	private $version;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 * @param      string $plugin_name       The name of the plugin.
	 * @param      string $version    The version of this plugin.
	 */
	public function __construct( $plugin_name, $version ) {

		$this->plugin_name = $plugin_name;
		$this->version     = $version;
	}

	/**
	 * Register the stylesheets for the public-facing side of the site.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_styles() {
		wp_enqueue_style( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'css/wine-club-public.css', array(), $this->version, 'all' );
	}

	/**
	 * The current visitor's membership tier, or null.
	 *
	 * @since 2.0.2
	 * @param int|null $user_id Defaults to the current user.
	 * @return object|null
	 */
	public static function currentTier( $user_id = null ) {
		$user_id = null === $user_id ? get_current_user_id() : (int) $user_id;
		if ( ! $user_id ) {
			return null;
		}
		$level_id = get_user_meta( $user_id, 'wineClubMembershipLevel', true );
		if ( ! $level_id ) {
			return null;
		}
		$level = MembershipLevels::find( $level_id );
		return $level ? $level : null;
	}

	/**
	 * The price a product would carry before the member discount: its sale
	 * price if it has one, otherwise its regular price. Neither getter runs
	 * through this plugin's price filter, so this is always the shelf price.
	 *
	 * @since 2.0.2
	 * @param WC_Product $product Product.
	 * @return float
	 */
	public static function shelfPrice( $product ) {
		$sale = $product->get_sale_price();
		return (float) ( '' !== $sale ? $sale : $product->get_regular_price() );
	}

	/**
	 * Add membership wine club connection level once an order is paid.
	 *
	 * Runs on Processing and on Completed, and does nothing the second time.
	 *
	 * @since    1.0.0
	 * @param int $order_id Order id.
	 */
	public function addMembershipWineClubOnPurchase( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}
		$user_id = (int) $order->get_user_id();
		if ( $user_id <= 0 ) {
			return;
		}

		foreach ( $order->get_items() as $item ) {
			if ( ! is_a( $item, 'WC_Order_Item_Product' ) ) {
				continue;
			}
			$membershipLevelId = (int) get_post_meta( $item->get_product_id(), 'membershipLevelId', true );
			if ( ! $membershipLevelId ) {
				continue;
			}
			$membership = MembershipLevels::find( $membershipLevelId );
			if ( ! $membership ) {
				continue;
			}

			$currentLevelId = (int) get_user_meta( $user_id, 'wineClubMembershipLevel', true );
			if ( $currentLevelId === $membershipLevelId ) {
				// Already a member of this tier (the Completed pass after
				// Processing, or a renewal). Nothing to change or announce.
				return;
			}

			$oldMembership = $currentLevelId ? MembershipLevels::find( $currentLevelId ) : null;
			update_user_meta( $user_id, 'wineClubMembershipLevel', $membershipLevelId );
			$order->add_order_note(
				/* translators: %s: membership tier name */
				sprintf( __( 'Wine club membership started: %s.', 'wine-club' ), $membership->name )
			);

			$this->sendWelcomeEmail( $membership, $order );

			do_action( 'wineClubMembershipUpdated', $user_id, $oldMembership ? $oldMembership->name : '', $membership->name );
			return;
		}
	}

	/**
	 * Send the tier's welcome email, wrapped in the store's own WooCommerce
	 * email design (header image, colors, footer text).
	 *
	 * 2.0.2: the old template hardcoded the plugin's own logo, a stock wine
	 * photo that didn't exist, "Wine Club Connection" as the sender and
	 * signature, a fixed phone number and a 2019 copyright, and it ignored
	 * the tier's own email title and logo. Every store's new members got
	 * an email that looked like it came from someone else.
	 *
	 * @since 2.0.2
	 * @param object   $membership Tier row.
	 * @param WC_Order $order      The order that started the membership.
	 */
	public function sendWelcomeEmail( $membership, $order ) {
		$to = $order->get_billing_email();
		if ( ! $to ) {
			$user = get_userdata( $order->get_user_id() );
			$to   = $user ? $user->user_email : '';
		}
		if ( ! is_email( $to ) ) {
			return;
		}

		$store   = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$heading = '' !== trim( (string) $membership->emailTitle )
			? $membership->emailTitle
			/* translators: %s: membership tier name */
			: sprintf( __( 'Welcome to %s', 'wine-club' ), $membership->name );

		ob_start();
		include plugin_dir_path( __FILE__ ) . 'partials/wineClubWelcomeEmail.php';
		$content = ob_get_clean();

		$mailer  = WC()->mailer();
		$message = $mailer->wrap_message( $heading, $content );
		$email   = new WC_Email();
		$message = $email->style_inline( $message );

		$from_name    = get_option( 'woocommerce_email_from_name', $store );
		$from_address = get_option( 'woocommerce_email_from_address', get_option( 'admin_email' ) );
		$headers      = array( 'Content-Type: text/html; charset=UTF-8' );
		if ( is_email( $from_address ) ) {
			$headers[] = 'From: ' . wp_specialchars_decode( $from_name, ENT_QUOTES ) . ' <' . $from_address . '>';
		}

		$subject = apply_filters( 'wine_club_connection_welcome_email_subject', $heading, $membership, $order );
		wp_mail( $to, $subject, $message, $headers );
	}

	/**
	 * Display discount if user is wine club connection member html
	 *
	 * @since    1.0.0
	 * @param string     $price   Price html.
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public function wineClubPriceHtml( $price, $product ) {

		// Hide discount prices in wp-admin or user not logged in.
		if ( is_admin() || get_current_user_id() === 0 ) {
			return $price;
		}

		$membershipLevel = self::currentTier();
		if ( ! $membershipLevel || $membershipLevel->orderDiscount <= 0 ) {
			return $price;
		}
		if ( ! Wine_Club_Helpers::ifProductIsInDiscountCategory( $membershipLevel, $product ) ) {
			return $price;
		}
		// Variable products carry their own range html; leave it to WooCommerce.
		if ( $product->is_type( 'variable' ) ) {
			return $price;
		}

		$shelf  = self::shelfPrice( $product );
		$member = $shelf * ( 100 - $membershipLevel->orderDiscount ) / 100;

		$price  = wc_format_sale_price( wc_get_price_to_display( $product, array( 'price' => $shelf ) ), wc_get_price_to_display( $product, array( 'price' => $member ) ) );
		$price .= '<br><span class="membershipDiscountLabel">' . esc_html__( 'Member price', 'wine-club' ) . '</span>';

		return $price;
	}

	/**
	 * Display discount if user is wine club connection member
	 *
	 * @since    1.0.0
	 * @param string|float $price   Price.
	 * @param WC_Product   $product Product.
	 * @return string|float
	 */
	public function wineClubPrice( $price, $product ) {

		// Hide discount prices in wp-admin or user not logged in.
		if ( is_admin() || get_current_user_id() === 0 || '' === $price ) {
			return $price;
		}

		$membershipLevel = self::currentTier();
		if ( ! $membershipLevel || $membershipLevel->orderDiscount <= 0 ) {
			return $price;
		}
		if ( ! Wine_Club_Helpers::ifProductIsInDiscountCategory( $membershipLevel, $product ) ) {
			return $price;
		}

		return (float) $price * ( 100 - $membershipLevel->orderDiscount ) / 100;
	}

	/**
	 * What a member saves on the current cart through their tier discount.
	 *
	 * 2.0.2: the old math rounded prices down to whole dollars, used
	 * (regular minus sale) as the base for products on sale, and counted
	 * products outside the tier's discount categories as savings.
	 *
	 * @since 2.0.2
	 * @param object $membershipLevel Tier row.
	 * @return float
	 */
	public function cartMemberSavings( $membershipLevel ) {
		$savings = 0.0;
		if ( ! WC()->cart ) {
			return $savings;
		}
		foreach ( WC()->cart->get_cart() as $values ) {
			$product = $values['data'];
			if ( ! Wine_Club_Helpers::ifProductIsInDiscountCategory( $membershipLevel, $product ) ) {
				continue;
			}
			$savings += self::shelfPrice( $product ) * ( $membershipLevel->orderDiscount / 100 ) * $values['quantity'];
		}
		return round( $savings, wc_get_price_decimals() );
	}

	/**
	 * Display discount in cart review if user is wine club connection member
	 *
	 * @since    1.0.0
	 */
	public function showSavingsInTheCart() {
		$membershipLevel = self::currentTier();
		if ( ! $membershipLevel || $membershipLevel->orderDiscount <= 0 ) {
			return;
		}
		$savings = $this->cartMemberSavings( $membershipLevel );
		if ( $savings <= 0 ) {
			return;
		}
		/* translators: %s: membership tier name */
		$label = sprintf( __( '%s member savings', 'wine-club' ), $membershipLevel->name );
		echo '<tr class="cart-discount wine-club-member-savings"><th>' . esc_html( $label ) . '</th><td data-title="' . esc_attr( $label ) . '">' . wp_kses_post( wc_price( $savings ) ) . '</td></tr>';
	}

	/**
	 * Store the member's savings on the order when it is created, so emails
	 * and the thank you page can show it later without the cart.
	 *
	 * @since 2.0.2
	 * @param WC_Order $order Order.
	 */
	public function recordMemberSavingsOnOrder( $order ) {
		if ( ! is_a( $order, 'WC_Order' ) ) {
			return;
		}
		$membershipLevel = self::currentTier( $order->get_user_id() );
		if ( ! $membershipLevel || $membershipLevel->orderDiscount <= 0 ) {
			return;
		}
		$savings = 0.0;
		foreach ( $order->get_items() as $item ) {
			if ( ! is_a( $item, 'WC_Order_Item_Product' ) ) {
				continue;
			}
			$product = $item->get_product();
			if ( ! $product || ! Wine_Club_Helpers::ifProductIsInDiscountCategory( $membershipLevel, $product ) ) {
				continue;
			}
			$savings += max( 0, self::shelfPrice( $product ) * $item->get_quantity() - (float) $item->get_subtotal() );
		}
		$savings = round( $savings, wc_get_price_decimals() );
		if ( $savings > 0 ) {
			$order->update_meta_data( '_wine_club_member_savings', $savings );
			$order->update_meta_data( '_wine_club_member_tier', $membershipLevel->name );
			$order->save();
		}
	}

	/**
	 * The savings line for an order, or an empty string.
	 *
	 * @since 2.0.2
	 * @param WC_Order $order Order.
	 * @return string Plain text, escape on output.
	 */
	private function orderSavingsText( $order ) {
		if ( ! is_a( $order, 'WC_Order' ) ) {
			return '';
		}
		$savings = (float) $order->get_meta( '_wine_club_member_savings' );
		if ( $savings <= 0 ) {
			return '';
		}
		$tier = (string) $order->get_meta( '_wine_club_member_tier' );
		return sprintf(
			/* translators: 1: amount saved, 2: membership tier name */
			__( 'You saved %1$s on this order as a %2$s member.', 'wine-club' ),
			wp_strip_all_tags( wc_price( $savings, array( 'currency' => $order->get_currency() ) ) ),
			$tier
		);
	}

	/**
	 * Display discount in order email
	 *
	 * 2.0.2: reads the savings stored on the order. The old version read the
	 * cart of whoever happened to be logged in when the email went out, so it
	 * showed nothing (or the wrong amount) when an order was completed from
	 * wp-admin.
	 *
	 * @since    1.0.0
	 * @param WC_Order $order Order.
	 */
	public function showSavingsInOrderEmail( $order ) {
		$text = $this->orderSavingsText( $order );
		if ( '' === $text ) {
			return;
		}
		echo '<p class="wine-club-member-savings" style="margin:0 0 24px;font-weight:bold;">' . esc_html( $text ) . '</p>';
	}

	/**
	 * Display discount on thankyou page
	 *
	 * @since    1.0.0
	 * @param WC_Order $order Order.
	 */
	public function showSavingsOnThankYouPage( $order ) {
		$text = $this->orderSavingsText( $order );
		if ( '' === $text ) {
			return;
		}
		echo '<p class="wine-club-member-savings woocommerce-message">' . esc_html( $text ) . '</p>';
	}
}

/**
 * Methods that add wine club connection membership to my account page
 *
 * @since    1.0.0
 * @param array $items Menu items.
 * @return array
 */
function wine_club_connection_account_menu( $items ) {
	// 2.0.2: sit above "Log out" instead of below it.
	$label  = __( 'Wine club membership', 'wine-club' );
	$logout = isset( $items['customer-logout'] ) ? $items['customer-logout'] : null;
	unset( $items['customer-logout'] );
	$items['wineClubMembership'] = $label;
	if ( null !== $logout ) {
		$items['customer-logout'] = $logout;
	}
	return $items;
}
add_filter( 'woocommerce_account_menu_items', 'wine_club_connection_account_menu', 10, 1 );

/**
 * Register the My Account endpoint.
 */
function wine_club_connection_add_endpoint() {
	add_rewrite_endpoint( 'wineClubMembership', EP_ROOT | EP_PAGES );
}
add_action( 'init', 'wine_club_connection_add_endpoint' );

/**
 * Render the My Account membership page.
 */
function wine_club_connection_account_page() {
	include plugin_dir_path( dirname( __FILE__ ) ) . 'public/partials/wineClubMembershipInMyAccount.php';
}
add_action( 'woocommerce_account_wineClubMembership_endpoint', 'wine_club_connection_account_page' );

/**
 * Handle the My Account cancel form before any output, so the page can
 * redirect after a successful cancellation instead of re-posting on refresh.
 *
 * @since 2.0.2
 */
function wine_club_connection_handle_cancel() {
	if ( ! isset( $_POST['wine_club_cancel_membership'] ) || ! is_user_logged_in() ) {
		return;
	}
	if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'cancelMembership_nonce' ) ) {
		wc_add_notice( __( 'That link expired. Please try again.', 'wine-club' ), 'error' );
		return;
	}
	$user_id  = get_current_user_id();
	$oldLevel = Wine_Club_Public::currentTier( $user_id );
	update_user_meta( $user_id, 'wineClubMembershipLevel', '' );

	$oldName = $oldLevel ? $oldLevel->name : '';
	// Same argument order as every other wineClubMembershipUpdated call:
	// user id, old tier name, new tier name. (2.0.1 and earlier passed the
	// old tier name first here.)
	do_action( 'wineClubMembershipUpdated', $user_id, $oldName, '' );
	do_action( 'wine_club_connection_member_cancelled', $user_id, $oldName );

	wc_add_notice( __( 'Your membership has been cancelled.', 'wine-club' ) );
	wp_safe_redirect( wc_get_account_endpoint_url( 'wineClubMembership' ) );
	exit;
}
add_action( 'template_redirect', 'wine_club_connection_handle_cancel' );
