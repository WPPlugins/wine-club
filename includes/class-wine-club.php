<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The file that defines the core plugin class
 *
 * A class definition that includes attributes and functions used across both the
 * public-facing side of the site and the admin area.
 *
 * @link       http://www.domagojfranc.com
 * @since      1.0.0
 *
 * @package    Wine_Club_Connection
 * @subpackage Wine_Club_Connection/includes
 */

/**
 * The core plugin class.
 *
 * This is used to define internationalization, admin-specific hooks, and
 * public-facing site hooks.
 *
 * Also maintains the unique identifier of this plugin as well as the current
 * version of the plugin.
 *
 * @since      1.0.0
 * @package    Wine_Club_Connection
 * @subpackage Wine_Club_Connection/includes
 * @author     Daedalushouse <andrea@daedalushouse.com>
 */
class Wine_Club {

	/**
	 * The loader that's responsible for maintaining and registering all hooks that power
	 * the plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      Wine_Club_Loader    $loader    Maintains and registers all hooks for the plugin.
	 */
	protected $loader;

	/**
	 * The unique identifier of this plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      string    $plugin_name    The string used to uniquely identify this plugin.
	 */
	protected $plugin_name;

	/**
	 * The current version of the plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      string    $version    The current version of the plugin.
	 */
	protected $version;

	/**
	 * Define the core functionality of the plugin.
	 *
	 * Set the plugin name and the plugin version that can be used throughout the plugin.
	 * Load the dependencies, define the locale, and set the hooks for the admin area and
	 * the public-facing side of the site.
	 *
	 * @since    1.0.0
	 */		
	public function __construct() {

		$this->plugin_name = 'wine-club-connection';
		$this->version = defined( 'WINE_CLUB_CONNECTION_VERSION' ) ? WINE_CLUB_CONNECTION_VERSION : '2.1.0';
		
		$this->load_dependencies();

		// 2.0.2: WordPress loads translations for directory plugins on its
		// own (since 4.6), so the old load_plugin_textdomain() call and the
		// i18n class that wrapped it are gone.

		$this->define_admin_hooks();
		$this->define_shipping_settings_hooks();
		$this->define_bach_orders_hooks();
		$this->define_upgrade_hooks();

		$this->define_public_hooks();
		$this->define_public_shipping_hooks();
        $this->define_notifications_hooks();
    }

	/**
	 * Load the required dependencies for this plugin.
	 *
	 * Include the following files that make up the plugin:
	 *
	 * - Wine_Club_Loader. Orchestrates the hooks of the plugin.
	 * - Wine_Club_i18n. Defines internationalization functionality.
	 * - Wine_Club_Admin. Defines all hooks for the admin area.
	 * - Wine_Club_Public. Defines all hooks for the public side of the site.
	 *
	 * Create an instance of the loader which will be used to register the hooks
	 * with WordPress.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function load_dependencies() {

		/**
		 * The class responsible for orchestrating the actions and filters of the
		 * core plugin.
		 */
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-wine-club-loader.php';

		/**
		 * The class responsible for defining all actions that occur in the admin area.
		 */
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'admin/class-wine-club-admin.php';

		/**
		 * The class responsible for defining all actions that occur in the bach orders area.
		 */
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'admin/class-wine-club-bach-orders.php';

        /**
         * The class responsible for defining all actions that send notifications to admin
         */
        require_once plugin_dir_path( dirname( __FILE__ ) ) . 'admin/class-wine-club-admin-notifications.php';

       
		/**
		 * The class responsible for defining all actions that occur in the public-facing
		 * side of the site.
		 */
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'public/class-wine-club-public.php';

		/**
         * The class responsible for defining all actions connected to shipping settings
         */
        require_once plugin_dir_path( dirname( __FILE__ ) ) . 'admin/class-wine-club-shipping-settings.php';

        /**
		 * The class responsible for defining all actions that occur in the public-facing shipping
		 * side of the site.
		 */
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'public/class-wine-club-public-shipping.php';


		/**
		* Frontend user role wise and wine category product add to cart condition.
		*/

		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'public/class-wine-club-public-frontend.php';

		$this->loader = new Wine_Club_Loader();

	}

	/**
	 * Run one-time housekeeping after the plugin is updated in place.
	 *
	 * Updates from the plugin directory never fire the activation hook, so
	 * anything activation does (registering the My Account endpoint's
	 * rewrite rule) also has to happen once after an update.
	 *
	 * @since    2.0.2
	 * @access   private
	 */
	private function define_upgrade_hooks() {
		$this->loader->add_action( 'init', $this, 'maybe_upgrade', 20 );
	}

	/**
	 * Flush rewrite rules once per version so the My Account
	 * "Wine club membership" page never 404s after an update.
	 *
	 * @since 2.0.2
	 */
	public function maybe_upgrade() {
		if ( get_option( 'wine_club_connection_version' ) !== $this->version ) {
			flush_rewrite_rules( false );
			update_option( 'wine_club_connection_version', $this->version, false );
		}
	}

	/**
	 * Register all of the hooks related to the admin area functionality
	 * of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function define_admin_hooks() {

		$pluginAdmin = new Wine_Club_Admin( $this->get_plugin_name(), $this->get_version() );

		// Add css and js scripts
		$this->loader->add_action( 'admin_enqueue_scripts', $pluginAdmin, 'enqueue_styles' );
		$this->loader->add_action( 'admin_enqueue_scripts', $pluginAdmin, 'enqueue_scripts' );
        

		// Add menu item to admin panel menu structure
		$this->loader->add_action( 'admin_menu', $pluginAdmin, 'add_plugin_admin_menu');

        // Add Settings link to the plugin
		$plugin_basename = plugin_basename( plugin_dir_path( __DIR__ ) . $this->plugin_name . '.php' );
		$this->loader->add_filter( 'plugin_action_links_' . $plugin_basename, $pluginAdmin, 'add_action_links' );


		// Add membership level to simple product
		$this->loader->add_action( 'woocommerce_product_options_general_product_data', $pluginAdmin, 'addMembershipLevelToGeneralProductData' );
		$this->loader->add_action( 'woocommerce_process_product_meta', $pluginAdmin, 'saveMembershipLevelData' );

		// Adding wine club connection membership level to user profile /wp-admin/users.php
		$this->loader->add_action( 'edit_user_profile', $pluginAdmin, 'addWineClubMembershipToUserProfile' );
		$this->loader->add_action( 'edit_user_profile_update', $pluginAdmin, 'updateWineClubMembershipToUserProfile' );

	

		// Adding wine club connection membership level to user list /wp-admin/users.php
		$this->loader->add_filter( 'manage_users_columns', $pluginAdmin, 'addMembershipLevelToUserTable', 10, 1 );
		$this->loader->add_filter( 'manage_users_custom_column', $pluginAdmin, 'membershipLevelUserRowInUserTable', 10, 3 );

		// Adding wine club connection membership level to filter to user list /wp-admin/users.php
		$this->loader->add_action( 'restrict_manage_users', $pluginAdmin, 'addWineClubMembershipLevelFilter', 10, 1 );
		$this->loader->add_filter( 'pre_get_users', $pluginAdmin, 'filterUsersByWineClubMembershipLevel' );


		// Delete membership hook (2.0.2: capability, nonce and member checks inside).
		$this->loader->add_action( 'admin_init', $pluginAdmin, 'deleteMembership' );
		// 2.1.0: Club Setup notices print inside the screen (adminNotices() is called from the template).
	}

	/**
	 * Register all of the hooks related to the public-facing functionality
	 * of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function define_public_hooks() {

		$pluginPublic = new Wine_Club_Public( $this->get_plugin_name(), $this->get_version() );

		// Add css. (2.0.2: the empty public script that loaded on every
		// page of the site is no longer enqueued.)
		$this->loader->add_action( 'wp_enqueue_scripts', $pluginPublic, 'enqueue_styles' );

		/*
		 * Add the membership when the order is paid.
		 * 2.0.2: membership used to start only when an order reached
		 * Completed, and only orders containing a product with "Club" in its
		 * name were completed automatically. A tier product named anything
		 * else ("Cellar Society") left a paying customer with no membership.
		 * Now any paid order (Processing or Completed) containing a product
		 * linked to a tier starts the membership. The method is idempotent.
		 */
		$this->loader->add_action( 'woocommerce_order_status_processing', $pluginPublic, 'addMembershipWineClubOnPurchase' );
		$this->loader->add_action( 'woocommerce_order_status_completed', $pluginPublic, 'addMembershipWineClubOnPurchase' );

		/* Record what the member saved on the order itself, for emails and the thank you page. */
		$this->loader->add_action( 'woocommerce_checkout_order_created', $pluginPublic, 'recordMemberSavingsOnOrder' );
		$this->loader->add_action( 'woocommerce_store_api_checkout_order_processed', $pluginPublic, 'recordMemberSavingsOnOrder' );

		/* Display discount if user is wine club connection member  */
		$this->loader->add_filter( 'woocommerce_get_price_html', $pluginPublic, 'wineClubPriceHtml', 100, 2 );
		$this->loader->add_filter( 'woocommerce_product_get_price', $pluginPublic, 'wineClubPrice', 10, 2 );
		$this->loader->add_filter( 'woocommerce_product_variation_get_price', $pluginPublic, 'wineClubPrice', 10, 2 );

        /* Display discount in cart review if user is wine club connection member  */
        $this->loader->add_action( 'woocommerce_cart_totals_after_order_total', $pluginPublic, 'showSavingsInTheCart', 99);
		$this->loader->add_action( 'woocommerce_review_order_after_order_total', $pluginPublic, 'showSavingsInTheCart', 99);

        /* Display discount in order confirmation email */
        $this->loader->add_action( 'woocommerce_email_after_order_table', $pluginPublic, 'showSavingsInOrderEmail', 99);

        /*
         * 2.0.2: the extra "Additional notes" block is gone from order emails.
         * WooCommerce already prints the customer's note in every order email,
         * so customers and store owners were seeing it twice.
         */

        /* Display discount on thank you page */
        $this->loader->add_action( 'woocommerce_order_details_after_order_table', $pluginPublic, 'showSavingsOnThankYouPage', 99);
	}

	/**
	 * Define shipping settings hooks
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function define_shipping_settings_hooks() {

		$shippingSettings = new Wine_Club_Shipping_Settings( $this->get_plugin_name(), $this->get_version() );

        // Add settings to wine club connection
        $this->loader->add_action( 'admin_menu', $shippingSettings, 'addShippingSettingsToWineClubMenu' );
        $this->loader->add_action( 'admin_init', $shippingSettings, 'addShippingFlashMessage');
        $this->loader->add_filter( 'sanitize_option_wineClubShippingRoles', $shippingSettings, 'sanitizeWineClubShippingRoles', 10, 2);
	}


	/**
	 * Define public shipping settings hooks
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function define_public_shipping_hooks() {

		$shippingSettings = new Wine_Club_Public_Shipping( $this->get_plugin_name(), $this->get_version() );

		$this->loader->add_filter( 'woocommerce_package_rates', $shippingSettings, 'getAvailableShippingMethods', 200, 2 );


	}


	

    /**
     *  Register all of the hooks related to the bach orders area.
     *
     * @since    1.0.0
     * @access   private
     */
	private function define_bach_orders_hooks() {
	    /*
	     * Batch orders methods
	     */
		$bachOrders = new Wine_Club_Bach_Orders( $this->get_plugin_name(), $this->get_version() );

		$this->loader->add_action( 'admin_menu', $bachOrders, 'addBachOrdersToMenu' );
		// 2026-08-13 QC pass: removed a wp_ajax_runWineClubMember registration
		// pointing at Wine_Club_Bach_Orders::runWineClubMember(), a method
		// that doesn't exist anywhere in this free-tier build -- Batch Order
		// Processing is Pro-only here (see addBachOrdersToMenu() above,
		// which just links to the upsell screen). Leftover from splitting
		// the free/Pro codebases; harmless (would only ever fatal-error the
		// one request that hit that specific admin-ajax action directly),
		// but dead code pointing at a nonexistent method either way.

	}

    /**
     *  Register all of the hooks related to the sending notifications to admin.
     *
     * @since    1.0.0
     * @access   private
     */
	private function define_notifications_hooks() {
        $adminNotifications = new Wine_Club_Admin_Notifications( $this->get_plugin_name(), $this->get_version() );

        // Check for notifications on profile update
        $this->loader->add_action('woocommerce_save_account_details', $adminNotifications, 'userChangedEmailSendNotification', 10, 1 );
        $this->loader->add_action('woocommerce_customer_save_address', $adminNotifications, 'userChangedAddressSendNotification', 10, 1 );

        // Save old data when user open profile
        $this->loader->add_action('woocommerce_edit_account_form', $adminNotifications, 'saveOldUserData');
        $this->loader->add_action('woocommerce_before_edit_address_form_billing', $adminNotifications, 'saveOldUserData');
        $this->loader->add_action('woocommerce_before_edit_address_form_shipping', $adminNotifications, 'saveOldUserData');

        // Delete data when user save profile
        $this->loader->add_action('woocommerce_save_account_details', $adminNotifications, 'cleanUpOldData', 1000, 1 );
        $this->loader->add_action('woocommerce_customer_save_address', $adminNotifications, 'cleanUpOldData', 1000, 1 );

        // 2.0.2: tell the store when a member cancels from My Account.
        $this->loader->add_action( 'wine_club_connection_member_cancelled', $adminNotifications, 'memberCancelledSendNotification', 10, 2 );
    }


	/**
	 * Run the loader to execute all of the hooks with WordPress.
	 *
	 * @since    1.0.0
	 */
	public function run() {
		$this->loader->run();
	}

	/**
	 * The name of the plugin used to uniquely identify it within the context of
	 * WordPress and to define internationalization functionality.
	 *
	 * @since     1.0.0
	 * @return    string    The name of the plugin.
	 */
	public function get_plugin_name() {
		return $this->plugin_name;
	}

	/**
	 * The reference to the class that orchestrates the hooks with the plugin.
	 *
	 * @since     1.0.0
	 * @return    Wine_Club_Loader    Orchestrates the hooks of the plugin.
	 */
	public function get_loader() {
		return $this->loader;
	}

	/**
	 * Retrieve the version number of the plugin.
	 *
	 * @since     1.0.0
	 * @return    string    The version number of the plugin.
	 */
	public function get_version() {
		return $this->version;
	}

}

