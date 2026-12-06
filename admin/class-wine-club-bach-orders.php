<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Wine_Club_Bach_Orders {
	private $plugin_name;
	private $version;

	public function __construct( $plugin_name, $version ) {
		$this->plugin_name = $plugin_name;
		$this->version     = $version;
	}

	public function addBachOrdersToMenu() {
		add_submenu_page(
			$this->plugin_name,
			__( 'Club Orders (Pro)', 'wine-club' ),
			esc_html__( 'Club Orders (Pro)', 'wine-club' ),
			'manage_woocommerce',
			$this->plugin_name . '-bach-orders',
			array( $this, 'initSteps' )
		);
	}

	public function initSteps() {
		include_once 'partials/bachOrders/initSteps.php';
	}
}
