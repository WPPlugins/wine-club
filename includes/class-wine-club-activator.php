<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fired during plugin activation
 *
 * @link       http://www.domagojfranc.com
 * @since      1.0.0
 *
 * @package    Wine_Club_Connection
 * @subpackage Wine_Club_Connection/includes
 */

/**
 * Fired during plugin activation.
 *
 * This class defines all code necessary to run during the plugin's activation.
 *
 * @since      1.0.0
 * @package    Wine_Club_Connection
 * @subpackage Wine_Club_Connection/includes
 * @author     Daedalushouse <andrea@daedalushouse.com>
 */
class Wine_Club_Activator {

	/**
	 * Short Description. (use period)
	 *
	 * Long Description.
	 *
	 * @since    1.0.0
	 */
	public static function activate() {
		static::createMembershipLevel();

		// 2.0.2: register the My Account "Wine club membership" endpoint and
		// rebuild permalinks now, so that page works right away instead of
		// returning 404 until someone re-saves Settings > Permalinks.
		add_rewrite_endpoint( 'wineClubMembership', EP_ROOT | EP_PAGES );
		flush_rewrite_rules( false );
		update_option( 'wine_club_connection_version', defined( 'WINE_CLUB_CONNECTION_VERSION' ) ? WINE_CLUB_CONNECTION_VERSION : '', false );
	}

	public static function createMembershipLevel() {
	   	global $wpdb;
		$charset_collate = $wpdb->get_charset_collate();
		$wineCluBMembershipTable = $wpdb->prefix . 'wineClubMembershipLevels';

		$sql = "CREATE TABLE $wineCluBMembershipTable (
		  id mediumint(9) NOT NULL AUTO_INCREMENT,
		  name tinytext NOT NULL,
		  orderDiscount float NULL,
		  shippingMethod varchar(255),
		  shippingFlatRatePrice varchar(255) NULL,
		  description text NULL,
		  emailTitle text,
		  imageUrl text,
		  emailText text,
		  discountCategories text,
		  lastRun datetime NULL,
		  PRIMARY KEY  (id)
		) $charset_collate;";

		require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
		dbDelta( $sql );
	}


}
