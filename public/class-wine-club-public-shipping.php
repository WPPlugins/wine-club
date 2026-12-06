<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Wine_Club_Public_Shipping {

	private $plugin_name;
	private $version;

	public function __construct( $plugin_name, $version ) {
		$this->plugin_name = $plugin_name;
		$this->version     = $version;
	}

	/**
	 * Filter the shipping rates WooCommerce offers at checkout by tier.
	 *
	 * 2.0.2: rates keep the order the store set in its shipping zones (they
	 * used to come out reversed).
	 *
	 * @param WC_Shipping_Rate[] $rates   Rates.
	 * @param array              $package Package.
	 * @return WC_Shipping_Rate[]
	 */
	public function getAvailableShippingMethods( $rates, $package ) {

		$membershipLevel    = Wine_Club_Public::currentTier();
		$wineClubMembership = $membershipLevel ? (string) $membershipLevel->id : 'nonWineClubMember';

		$availableRates = array();

		foreach ( $rates as $key => $rate ) {
			$rate_id = $rate->id;

			if ( isset( $rate->instance_id ) && $rate->instance_id && false === strpos( $rate->id, 'wf_shipping_ups' ) ) {
				$rate_id = $rate->method_id . ':' . $rate->instance_id;
			}

			if ( $this->checkIfUserHasRate( $wineClubMembership, $rate_id ) ) {
				$availableRates[ $key ] = $rate;
			}
		}

		return $availableRates;
	}

	/**
	 * Whether a tier may use a shipping rate.
	 *
	 * 2.0.2: two gaps closed.
	 * - A tier created after the shipping rules were last saved had no row
	 *   at all, so its members were offered no shipping and could not check
	 *   out. A tier with no saved row now follows the non-member row.
	 * - A shipping method added to WooCommerce after the rules were saved
	 *   was hidden from everyone until the owner found it here. Methods the
	 *   rules screen has never shown are now allowed until they are saved.
	 *
	 * @param string $wineClubMembership Tier id or 'nonWineClubMember'.
	 * @param string $rate_id            Rate id.
	 * @return bool
	 */
	public function checkIfUserHasRate( $wineClubMembership, $rate_id ) {
		$shippingOptions = get_option( 'wineClubShippingRoles' );
		if ( ! $shippingOptions || ! is_array( $shippingOptions ) ) {
			return true;
		}

		$rate_id_temp = (string) $rate_id;
		if ( false !== strpos( $rate_id_temp, 'wf_shipping_ups' ) ) {
			$rate_id_temp = 'wf_shipping_ups';
		}

		$known = get_option( 'wineClubShippingKnownRates' );
		if ( is_array( $known ) && ! in_array( $rate_id_temp, $known, true ) ) {
			return true;
		}

		$row = 'nonWineClubMember';
		if ( 'nonWineClubMember' !== $wineClubMembership ) {
			$tierHasRow = isset( $shippingOptions[ $wineClubMembership ] );
			if ( ! $tierHasRow && is_array( $known ) ) {
				// Known-rates list exists, so rules were saved by 2.0.2+. An
				// unchecked tier row is simply absent from the post, so look
				// at the saved list of tiers too.
				$knownTiers = get_option( 'wineClubShippingKnownTiers' );
				$tierHasRow = is_array( $knownTiers ) && in_array( (string) $wineClubMembership, $knownTiers, true );
			}
			$row = $tierHasRow ? $wineClubMembership : 'nonWineClubMember';
		}

		return isset( $shippingOptions[ $row ][ $rate_id_temp ] ) && 'on' === $shippingOptions[ $row ][ $rate_id_temp ];
	}
}
