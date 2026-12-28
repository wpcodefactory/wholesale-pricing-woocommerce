/**
 * Product Price by Quantity for WooCommerce - Admin Levels JS
 *
 * @version 4.2.0
 * @since   4.2.0
 *
 * @author  WPFactory
 */

jQuery( function ( $ ) {

	var data = window.alg_wc_wholesale_pricing_levels;

	/**
	 * Price in the format of the store.
	 */
	function formatPrice( price ) {
		var parts = Math.abs( price ).toFixed( data.decimals ).split( '.' );
		parts[0]  = parts[0].replace( /\B(?=(\d{3})+(?!\d))/g, data.thousand_sep );
		return data.format.replace( '%1$s', data.symbol ).replace( '%2$s', parts.join( data.decimal_sep ) );
	}

	/**
	 * Price of one piece with the level.
	 */
	function getPrice( type, base, quantity, discount ) {
		if ( '' === discount || isNaN( discount ) || isNaN( quantity ) ) {
			return '-';
		}
		discount  = parseFloat( discount );
		var price = ( 'price_directly' === type ? discount : ( 'percent' === type ? base * ( 1 - discount / 100 ) : base - discount ) );
		return formatPrice( Math.max( 0, price ) );
	}

	$( '.alg-wc-wh-pr-levels' ).each( function () {
		var box    = $( this );
		var body   = box.find( 'tbody' );
		var number = $( document.getElementById( box.data( 'number' ) ) );
		var type   = $( document.getElementById( box.data( 'type-field' ) ) );

		function showPrices() {
			var current = ( type.length ? type.val() : box.data( 'type' ) );
			box.find( '.alg-wc-wh-pr-levels-label' ).text(
				'price_directly' === current ? data.label_direct : ( 'percent' === current ? data.label_percent : data.label_fixed )
			);
			body.children().each( function () {
				var row = $( this );
				row.find( 'output' ).text( getPrice(
					current,
					parseFloat( box.data( 'price' ) ),
					row.find( '[data-field="quantity"]' ).val(),
					row.find( '[data-field="discount"]' ).val()
				) );
			} );
		}

		function update() {
			var rows = body.children();
			rows.each( function ( index ) {
				$( this ).find( '[data-name]' ).each( function () {
					var name = this.getAttribute( 'data-name' ).replace( '{i}', index + 1 );
					this.id   = name;
					this.name = name;
				} );
			} );
			box.toggleClass( 'is-empty', ! rows.length );
			box.find( '.alg-wc-wh-pr-levels-add' ).prop( 'disabled', rows.length >= data.max_levels );
			if ( number.length && parseInt( number.val(), 10 ) !== rows.length ) {
				number.val( rows.length );
				number[0].dispatchEvent( new Event( 'change', { bubbles: true } ) );
			}
			showPrices();
		}

		// The table sets the number of levels.
		number.closest( 'tr' ).hide();

		box.on( 'click', '.alg-wc-wh-pr-levels-add', function () {
			var row = $( box.find( 'template' )[0].content.cloneNode( true ) ).children();
			body.append( row );
			update();
			body.children().last().find( 'input' ).first().trigger( 'focus' );
		} );

		box.on( 'click', '.alg-wc-wh-pr-levels-remove', function () {
			$( this ).closest( 'tr' ).remove();
			update();
			box.find( '.alg-wc-wh-pr-levels-add' ).trigger( 'focus' );
		} );

		box.on( 'input change', 'input', showPrices );
		type.on( 'change', showPrices );

		update();
	} );

} );
