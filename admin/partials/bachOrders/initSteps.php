<?php

$my_plugin_tabs = array(
    'wine-club-connection' => 'Club Setup',
    'wine-club-connection-shipping-settings' => 'Shipping Settings',
    'wine-club-connection-bach-orders' => '<span style="color:#555">Batch Order Processing<b> (Pro!)</b></span>'
);

?>

<div class="wrap" id="woo_club_main_div">

	<!-- Tab Menu -->
	<?php echo admin_tabs($my_plugin_tabs); ?>

	<div class="wcc-pro-upsell">

		<div class="wcc-pro-upsell__intro">
			<h2 class="wp-heading"><?php _e('Ready to automate your club?'); ?></h2>
			<p class="sub-heading"><?php _e('Everything below is live and working in Wine Club Connection Pro today — no manual order entry required.'); ?></p>
		</div>

		<ul class="wcc-pro-upsell__list">
			<li>
				<span class="dashicons dashicons-clock" aria-hidden="true"></span>
				<div>
					<strong><?php _e('Batch & automated billing'); ?></strong>
					<p><?php _e('Charge your whole club in one run, with a dry-run preview mode so nothing is ever charged by accident. A One-off Order screen handles ad-hoc single or multi-member charges too.'); ?></p>
				</div>
			</li>
			<li>
				<span class="dashicons dashicons-money-alt" aria-hidden="true"></span>
				<div>
					<strong><?php _e('Stripe & Square, your choice'); ?></strong>
					<p><?php _e('Real payment processing through either Stripe or Square — pick the processor that already fits your business.'); ?></p>
				</div>
			</li>
			<li>
				<span class="dashicons dashicons-update" aria-hidden="true"></span>
				<div>
					<strong><?php _e('Square POS 2-way sync'); ?></strong>
					<p><?php _e('Membership tier and status push to Square automatically, and tasting-room staff can update a member right in Square and have it flow back to WordPress.'); ?></p>
				</div>
			</li>
			<li>
				<span class="dashicons dashicons-email-alt" aria-hidden="true"></span>
				<div>
					<strong><?php _e('Mailchimp sync'); ?></strong>
					<p><?php _e('Tier, status, and preferences stay in sync the moment something changes — no manual exports or imports.'); ?></p>
				</div>
			</li>
			<li>
				<span class="dashicons dashicons-editor-ul" aria-hidden="true"></span>
				<div>
					<strong><?php _e('The Wine Picker'); ?></strong>
					<p><?php _e('Members choose their own wines for each shipment, within their tier\'s bottle count and your cutoff date — instead of everyone getting the same box.'); ?></p>
				</div>
			</li>
			<li>
				<span class="dashicons dashicons-car" aria-hidden="true"></span>
				<div>
					<strong><?php _e('Per-tier shipping'); ?></strong>
					<p><?php _e('Real live rates from WooCommerce\'s own shipping engine, with a default shipping method you can set for each membership tier.'); ?></p>
				</div>
			</li>
			<li>
				<span class="dashicons dashicons-lock" aria-hidden="true"></span>
				<div>
					<strong><?php _e('Members-only products'); ?></strong>
					<p><?php _e('Mark any product members-only and restrict purchase to active or paused club members, enforced at every checkout.'); ?></p>
				</div>
			</li>
		</ul>

		<div class="wcc-pro-upsell__cta">
			<a class="button button-primary" target="_blank" href="https://wpclubconnect.com/wcs-features/"><?php _e('See Full Feature List &amp; Pricing'); ?></a>
		</div>

	</div>

</div>

<style>
.wcc-pro-upsell {
	max-width: 760px;
	margin-top: 20px;
	background: #fff;
	border: 1px solid #e2d5e2;
	border-top: 4px solid #512451;
	border-radius: 4px;
	padding: 30px 35px 35px;
	box-shadow: 0 1px 2px rgba(0,0,0,0.04);
}
.wcc-pro-upsell__intro .wp-heading {
	margin: 0 0 8px;
}
.wcc-pro-upsell__intro .sub-heading {
	margin: 0 0 25px;
}
.wcc-pro-upsell__list {
	list-style: none;
	margin: 0;
	padding: 0;
}
.wcc-pro-upsell__list li {
	display: flex;
	align-items: flex-start;
	gap: 14px;
	padding: 14px 0;
	border-top: 1px solid #f0e8f0;
}
.wcc-pro-upsell__list li:first-child {
	border-top: none;
	padding-top: 0;
}
.wcc-pro-upsell__list .dashicons {
	color: #512451;
	font-size: 24px;
	width: 24px;
	height: 24px;
	flex: 0 0 24px;
	margin-top: 2px;
}
.wcc-pro-upsell__list strong {
	display: block;
	color: #2b0f2b;
	font-size: 14px;
	margin-bottom: 3px;
}
.wcc-pro-upsell__list p {
	margin: 0;
	color: #555;
	font-size: 13px;
	line-height: 1.5;
}
.wcc-pro-upsell__cta {
	margin-top: 28px;
	text-align: center;
}
.wcc-pro-upsell__cta .button-primary {
	background: #512451;
	border-color: #512451;
	text-transform: uppercase;
	padding: 6px 26px;
	height: auto;
	font-size: 13px;
	letter-spacing: 0.03em;
}
.wcc-pro-upsell__cta .button-primary:hover {
	background: #3d1b3d;
	border-color: #3d1b3d;
}
</style>
