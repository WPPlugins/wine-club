<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$my_plugin_tabs = Wine_Club_Admin::tabs();

?>

<div class='wrap' id="woo_club_main_div">


    <?php echo wine_club_connection_admin_tabs( $my_plugin_tabs ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside wine_club_connection_admin_tabs(). ?>

    <?php if ( $this->saved ) : ?>
        <?php $this->shippingFlashMessage(); ?>
    <?php endif; ?>

    <p class="description" style="max-width:760px"><?php esc_html_e( 'Choose which shipping methods each club tier sees at checkout. A tier you add later follows the non-member row until you save its own.', 'wine-club' ); ?></p>

    <form method='post' action='' id='psroles_settings'>
        <?php wp_nonce_field( 'wine_club_save_shipping', 'wine_club_shipping_nonce' ); ?>
        <div class='shippingrolepanel'>
            <table class='wc_shipping' cellspacing='0'>
                <thead>
                    <tr class="wc-tb-heading">
                        <th>&nbsp;</th>
                        <?php foreach ($shipping_zones as $zone) : ?>
                            <?php if ( count( $zone['shipping_methods'] ) > 0 ) : ?>
                               <th colspan="<?php echo (int) count( $zone['shipping_methods'] ); ?>" class="zone-heading">
                                 <strong><?php echo esc_html( $zone['zone_name'] ); ?></strong>
                                </th>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </tr>
                    <!-- Zone title row -->
                    <tr class="heading-name">
                        <th>&nbsp;</th>
                        <?php foreach ($shipping_zones as $zone) : ?>
                            <?php foreach($zone['shipping_methods'] as $col):?>
                                <th class="zone-title">
                                    <?php echo esc_html( $this->get_shipping_method_title( $col ) ); ?>
                                </th>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($wineClubs as $wineClub): ?>
                        <?php $this->print_shipping_row($wineClub, $shipping_zones, $methodarray); ?>
                    <?php endforeach; ?>

                    <?php $this->print_shipping_row( __( 'Non-members', 'wine-club' ), $shipping_zones, $methodarray ); ?>
                </tbody>
            </table>
        </div>

        <div style='clear:both;'></div>
        <div class="action_left">
			<p class='submit'>
				<input type='submit' name='Submit' class='button-primary' value='<?php esc_attr_e( 'Save Changes', 'wine-club' ); ?>' />
			</p>
		</div>
    </form>
</div>
