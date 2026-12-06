<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Wine_Club_Shipping_Settings
{
    private $plugin_name;
    private $version;

    public function __construct($plugin_name, $version)
    {
        $this->plugin_name = $plugin_name;
        $this->version = $version;
    }

    /**
     *  Add settings to wine club connection menu
     *
     * @since    1.0.0
     * @access   private
     */
    public function addShippingSettingsToWineClubMenu()
    {
        add_submenu_page( $this->plugin_name, __( 'Shipping Settings', 'wine-club' ), __( 'Shipping Settings', 'wine-club' ), 'manage_woocommerce', $this->plugin_name . '-shipping-settings', array( $this, 'showSettings' ) );
    }

    /**
     *  Show settings html template
     *
     * @since    1.0.0
     * @access   private
     */
    public function showSettings() {
        global $woocommerce;
        global $wp_roles;

        // Check the user capabilities
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'wine-club' ) );
        }

        $shipping_zones = $this->get_shipping_zones();

        // A legacy UPS plugin registers one global method rather than zone
        // instances; show it as its own column when it is installed.
        // 2.0.2: only when it exists. It used to add an empty column (and a
        // checkbox that saved under a blank key) on every store without it.
        $shippingMethods = WC()->shipping()->get_shipping_methods();
        if ( isset( $shippingMethods['wf_shipping_ups'] ) && isset( $shipping_zones[0] ) ) {
            $shipping_zones[0]['shipping_methods'][] = $shippingMethods['wf_shipping_ups'];
        }

        // 2.0.2: the save now requires a nonce (it was open to a forged
        // request from another site while an admin was signed in).
        $this->saved = false;
        if ( isset( $_POST['wine_club_shipping_nonce'] ) ) {
            check_admin_referer( 'wine_club_save_shipping', 'wine_club_shipping_nonce' );
            $posted  = isset( $_POST['shipping_is_enabled'] ) ? $this->clean_multidimensional_array( wp_unslash( $_POST['shipping_is_enabled'] ) ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned recursively with wc_clean().
            $options = array();
            foreach ( $posted as $tier => $methods ) {
                $tier = (string) $tier;
                if ( ! is_array( $methods ) ) {
                    continue;
                }
                foreach ( $methods as $method => $value ) {
                    if ( '' !== (string) $method && 'on' === $value ) {
                        $options[ $tier ][ (string) $method ] = 'on';
                    }
                }
            }
            update_option( 'wineClubShippingRoles', $options );

            $known = array();
            foreach ( $shipping_zones as $zone ) {
                foreach ( $zone['shipping_methods'] as $method ) {
                    $known[] = $this->rate_key( $method );
                }
            }
            update_option( 'wineClubShippingKnownRates', array_values( array_filter( array_unique( $known ) ) ) );
            $tiers = array( 'nonWineClubMember' );
            foreach ( $this->getWineClubs() as $club ) {
                $tiers[] = (string) $club->id;
            }
            update_option( 'wineClubShippingKnownTiers', $tiers );

            $this->clear_shipping_transients();
            $this->saved = true;
        }

        $methodarray = get_option('wineClubShippingRoles');

        $wineClubs = $this->getWineClubs();

        include_once( 'partials/shipping/shippingSettings.php' );
    }


    public function get_shipping_zones() {
        $zones = array();
        if (class_exists('WC_Shipping_Zone')) {

            // Rest of the World zone
            $zone                                                     = new WC_Shipping_Zone(0);
            $zones[ $zone->get_id() ]                            = $zone->get_data();
            $zones[ $zone->get_id() ]['formatted_zone_location'] = $zone->get_formatted_location();
            $zones[ $zone->get_id() ]['shipping_methods']        = $zone->get_shipping_methods();

            // Add user configured zones
            $zones = array_merge( $zones, WC_Shipping_Zones::get_zones() );
        }

        return $zones;
    }

    /**
     * Whether the last request saved the rules.
     *
     * @var bool
     */
    public $saved = false;

    /**
     * The key a shipping method is stored under in the rules.
     *
     * @param object $method Shipping method.
     * @return string
     */
    public function rate_key( $method ) {
        if ( empty( $method->id ) ) {
            return '';
        }
        return 'wf_shipping_ups' === $method->id ? $method->id : $method->id . ':' . $method->instance_id;
    }

    function getWineClubs() {
        global $wpdb;
        return $wpdb->get_results( "SELECT * FROM ".$wpdb->prefix."wineClubMembershipLevels");
    }

    /**
     * Print single Shipping row with all methods, for a specific wine club connection.
     *
     * @param string $wineClub row to print.
     * @param array $shipping_methods
     * @param array $methodarray stored settings for the role based methods plugin
     */

    function print_shipping_row( $wineClub, $shipping_zones, $methodarray ) {
        $is_everyone = is_string( $wineClub );
        $wineClubId  = $is_everyone ? 'nonWineClubMember' : $wineClub->id;
        $label       = $is_everyone ? __( 'Shoppers not in a club', 'wine-club' ) : $wineClub->name;

        echo '<tr' . ( $is_everyone ? ' class="cc-matrix__others"' : '' ) . '>';
        echo '<th scope="row" class="cc-matrix__rowhead">' . esc_html( $label );
        if ( $is_everyone ) {
            echo '<span class="cc-matrix__note">' . esc_html__( 'Regular checkout, and new clubs until saved', 'wine-club' ) . '</span>';
        }
        echo '</th>';

        foreach ( $shipping_zones as $shipping_zone ) {
            $first = true;
            foreach ( $shipping_zone['shipping_methods'] as $s ) {
                $id = $this->rate_key( $s );

                $checked = ( isset( $methodarray[ $wineClubId ][ $id ] ) && 'on' === $methodarray[ $wineClubId ][ $id ] ) || ! $methodarray;
                // 2.0.2: a club added after the rules were saved inherits the non-member row on screen, matching checkout.
                if ( ! $checked && is_array( $methodarray ) && ! isset( $methodarray[ $wineClubId ] ) && 'nonWineClubMember' !== $wineClubId ) {
                    $knownTiers = get_option( 'wineClubShippingKnownTiers' );
                    if ( ! is_array( $knownTiers ) || ! in_array( (string) $wineClubId, $knownTiers, true ) ) {
                        $checked = isset( $methodarray['nonWineClubMember'][ $id ] );
                    }
                }

                /* translators: 1: club name, 2: shipping method, 3: shipping zone. */
                $aria = sprintf( __( '%1$s: %2$s in %3$s', 'wine-club' ), $label, $this->get_shipping_method_title( $s ), $shipping_zone['zone_name'] );

                echo '<td class="cc-matrix__cell' . ( $first ? ' cc-matrix__first' : '' ) . '"><input type="checkbox" name="' . esc_attr( 'shipping_is_enabled[' . $wineClubId . '][' . $id . ']' ) . '" aria-label="' . esc_attr( $aria ) . '" ' . checked( $checked, true, false ) . ' /></td>';
                $first = false;
            }
        }

        echo '</tr>';
    }

    /**
     * Get the title for the method. Title is a user supplied version, method_title is used as a fallback
     *
     * @param obj $method Method
     */

    function get_shipping_method_title($method) {
		
		if (!empty($method->title)) {
			if($method->title) {
				return $method->title;
			} elseif($method->method_title) {
				return $method->method_title;
			} else {
				return "";
			}
		}
    }

    private function clean_multidimensional_array ($data = array()) {
        if (!is_array($data) || !count($data)) {
            return array();
        }
        foreach ($data as $k => $v) {
            if (!is_array($v) && !is_object($v)) {
                $data[$k] = wc_clean($v);
            }
            if (is_array($v)) {
                $data[$k] = $this->clean_multidimensional_array($v);
            }
        }
        return $data;
    }

    private function clear_shipping_transients() {
        wc_delete_product_transients();
        wc_delete_shop_order_transients();
        WC_Cache_Helper::get_transient_version( 'shipping', true );
    }


    public function addShippingFlashMessage() {
        // 2.0.2: the notice is printed by the settings screen itself, after the save has actually run.
    }


    public function sanitizeWineClubShippingRoles($updated_value, $option_name) {
       $validation_passed = true;

        if(!isset($updated_value) || !is_array($updated_value)) {
            $validation_passed = false;
        }

        //Now loop through the array to make sure everything is valid.

        foreach($updated_value as $role => $role_settings) {

            // Validate the key (payment method) first.
            if(!is_string($role) && !is_int($role)) {
                $validation_passed = false;
            }

            //Next, validate the value,

            if(is_array($role_settings)) {
                foreach($role_settings as $method => $setting) {
                    if(!is_scalar($method)) {
                        $validation_passed = false;
                    }

                    if($setting != 'on') {
                        $validation_passed = false;
                    }
                }
            } else {
                $validation_passed = false;
            }
        }

        //If everything checks out, return the new value.
        if($validation_passed) {
            return $updated_value;
        } else {
            $original_option_value = get_option( $option_name );
            return $original_option_value;
        }
    }

}