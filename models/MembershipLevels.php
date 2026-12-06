<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MembershipLevels {

	protected $table = 'wineClubMembershipLevels';

	/**
	 * Every tier, in the order they were created.
	 *
	 * @return object[]
	 */
	public static function getAll() {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- plugin-owned table, no user input.
		$rows = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}wineClubMembershipLevels ORDER BY id ASC" );
		return $rows ? $rows : array();
	}

	/**
	 * One tier by id, or null.
	 *
	 * @param int|string $id Tier id.
	 * @return object|null
	 */
	public static function find( $id ) {
		$id = (int) $id;
		if ( $id <= 0 ) {
			return null;
		}
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- plugin-owned table, value prepared.
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}wineClubMembershipLevels WHERE id = %d", $id ) );
	}

	/**
	 * How many users currently hold a tier.
	 *
	 * @since 2.0.2
	 * @param int $id Tier id.
	 * @return int
	 */
	public static function memberCount( $id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->usermeta} WHERE meta_key = 'wineClubMembershipLevel' AND meta_value = %s", (string) (int) $id ) );
	}

	public static function ifIsNotWineClubMember() {
		$userId = get_current_user_id();

		if ( 0 === $userId ) {
			return true;
		}

		$membershipLevelId = get_user_meta( $userId, 'wineClubMembershipLevel', true );
		if ( ! $membershipLevelId ) {
			return true;
		}

		return static::find( $membershipLevelId ) ? false : true;
	}
}
