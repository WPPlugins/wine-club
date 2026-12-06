<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class User {

	/**
	 * Clear an expired "skip shipment until" date.
	 *
	 * @param int $userID User id.
	 */
	public static function checkIfUserProcessManullyDateExpired( $userID ) {
		$until = get_user_meta( $userID, 'wineClubProcesManullyTillDate', true );
		if ( $until && $until < wp_date( 'Y-m-d' ) ) {
			update_user_meta( $userID, 'wineClubProcesManullyTillDate', '' );
			update_user_meta( $userID, 'wineClubProcesManully', '' );
		}
	}
}
