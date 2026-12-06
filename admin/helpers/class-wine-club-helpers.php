<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Wine_Club_Helpers {

	/**
	 * The tier's discount categories as a list of term ids.
	 *
	 * @since 2.0.2
	 * @param object $membershipLevel Tier row.
	 * @return int[]
	 */
	public static function discountCategoryIds( $membershipLevel ) {
		if ( ! $membershipLevel || empty( $membershipLevel->discountCategories ) ) {
			return array();
		}
		$ids = is_serialized( $membershipLevel->discountCategories )
			? unserialize( $membershipLevel->discountCategories, array( 'allowed_classes' => false ) ) // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize -- stored by this plugin, objects refused.
			: array();
		return is_array( $ids ) ? array_map( 'intval', $ids ) : array();
	}

	public static function ifProductIsInDiscountCategory( $membershipLevel, $product ) {
		if ( ! $membershipLevel || ! $product ) {
			return false;
		}

		$checkedCategories = self::discountCategoryIds( $membershipLevel );
		if ( ! $checkedCategories ) {
			return false;
		}

		// 2.0.2: variations carry no categories of their own, so check the parent.
		$product_id = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
		$categories = get_the_terms( $product_id, 'product_cat' );

		if ( $categories && ! is_wp_error( $categories ) ) {
			foreach ( $categories as $category ) {
				// If product is in wine club connection discount categories.
				if ( in_array( (int) $category->term_id, $checkedCategories, true ) ) {
					return true;
				}
			}
		}

		return false;
	}
}
