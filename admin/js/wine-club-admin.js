/**
 * Wine Club Connection admin screens.
 *
 * 2.0.2: uses WordPress's own jQuery. The previous file bundled jQuery 3.3.1
 * and overwrote window.jQuery on these screens. Event handlers use .on()
 * rather than the shorthand methods jQuery Migrate 3.6 flags ahead of jQuery 4.
 */
( function ( $ ) {
	'use strict';

	$( function () {
		var $method = $( '#membershipShippingMethod' );
		var $flat = $( '#shippingFlatRatePrice' );

		$method.on( 'change', function () {
			if ( 'flat_rate' === $method.val() ) {
				$flat.slideDown();
			} else {
				$flat.slideUp();
			}
		} );

		$( document ).on( 'click', '.button-delete', function ( event ) {
			var message = ( window.wineClubAdmin && window.wineClubAdmin.confirmDelete ) || 'Are you sure?';
			if ( ! window.confirm( message ) ) {
				event.preventDefault();
			}
		} );
	} );
}( jQuery ) );
