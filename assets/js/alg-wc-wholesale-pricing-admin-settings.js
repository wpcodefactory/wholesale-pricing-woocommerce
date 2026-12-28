/**
 * Product Price by Quantity for WooCommerce - Admin Settings JS
 *
 * @version 4.2.0
 * @since   4.2.0
 *
 * @author  WPFactory
 */

jQuery( function ( $ ) {

	var data = window.alg_wc_wholesale_pricing_settings;

	// Phones: show the open tab
	$( '.alg-wc-wh-pr-header nav' ).each( function () {
		var current = this.querySelector( '.current' );
		if ( current && this.scrollWidth > this.clientWidth ) {
			var a = this.getBoundingClientRect(), b = current.getBoundingClientRect();
			this.scrollLeft += b.left + b.width / 2 - a.left - a.width / 2;
		}
	} );

	// Ask before something is deleted or reset
	$( '#mainform' ).on( 'click', '.woocommerce-save-button, button[name="save"]', function ( event ) {
		var remove = '#alg_wc_wholesale_pricing_tool_delete_product_meta, #alg_wc_wholesale_pricing_tool_delete_term_meta, #alg_wc_wholesale_pricing_tool_remove_role';
		if (
			( $( remove ).filter( ':checked' ).length && ! window.confirm( data.confirm_delete ) ) ||
			( $( 'input[id^="alg_wc_wholesale_pricing_"][id$="_reset"]:checked' ).length && ! window.confirm( data.confirm_reset ) )
		) {
			event.preventDefault();
			event.stopImmediatePropagation();
		}
	} );

} );
