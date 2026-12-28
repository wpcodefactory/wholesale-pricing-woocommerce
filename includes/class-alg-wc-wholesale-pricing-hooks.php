<?php
/**
 * Product Price by Quantity for WooCommerce - Hooks Class
 *
 * @version 4.0.6
 * @since   2.0.0
 *
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Wholesale_Pricing_Hooks' ) ) :

class Alg_WC_Wholesale_Pricing_Hooks {

	/**
	 * core.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	public $core;

	/**
	 * Constructor.
	 *
	 * @version 3.0.0
	 * @since   2.0.0
	 */
	function __construct() {
		add_action(
			'woocommerce_cart_loaded_from_session',
			array( $this, 'cart_loaded_from_session' ),
			PHP_INT_MAX
		);
		add_action(
			'woocommerce_before_calculate_totals',
			array( $this, 'calculate_totals' ),
			PHP_INT_MAX
		);
		add_filter(
			'woocommerce_product_get_price',
			array( $this, 'wholesale_price' ),
			PHP_INT_MAX,
			2
		);
		add_filter(
			'woocommerce_product_variation_get_price',
			array( $this, 'wholesale_price' ),
			PHP_INT_MAX,
			2
		);
		add_action(
			'woocommerce_checkout_order_processed',
			array( $this, 'set_order_item_subtotals' ),
			PHP_INT_MAX,
			3
		);
		add_action(
			'woocommerce_store_api_checkout_order_processed',
			array( $this, 'set_order_item_subtotals_blocks' ),
			PHP_INT_MAX
		);
	}

	/**
	 * set_order_item_subtotals_blocks.
	 *
	 * Checkout block.
	 *
	 * @version 4.2.0
	 * @since   4.2.0
	 */
	function set_order_item_subtotals_blocks( $order ) {
		$this->set_order_item_subtotals( $order->get_id(), array(), $order );
	}

	/**
	 * set_order_item_subtotals.
	 *
	 * @version 4.0.5
	 * @since   3.0.0
	 *
	 * @todo    (dev) use `$product->get_price()` instead of `wc_get_price_excluding_tax()`?
	 * @todo    (dev) make this enabled by default?
	 */
	function set_order_item_subtotals( $order_id, $posted_data, $order ) {
		if ( 'yes' === get_option( 'alg_wc_wholesale_pricing_add_order_discount', 'no' ) ) {

			// Set item subtotals
			foreach ( $order->get_items() as $item ) {

				// Product Bundles for WooCommerce compatibility
				if (
					isset( $item['bundled_by'] ) &&
					'yes' === get_option( 'alg_wc_wholesale_pricing_wpb', 'no' )
				) {
					continue;
				}

				if (
					(
						is_callable( array( $item, 'set_subtotal' ) ) &&
						is_callable( array( $item, 'get_total' ) )
					) &&
					(
						$product = wc_get_product(
							(
								! empty( $item['variation_id'] ) ?
								$item['variation_id'] :
								$item['product_id']
							)
						)
					) &&
					(
						(
							$original_total = wc_get_price_excluding_tax(
								$product,
								array( 'qty' => $item['quantity'] )
							)
						) != $item->get_total()
					)
				) {
					$item->set_subtotal( $original_total );
					$item->save();
				}
			}

			// Calculate totals and save order
			$order->calculate_totals();
			$order->save();
		}
	}

	/**
	 * get_core.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	function get_core() {
		if ( ! isset( $this->core ) ) {
			$this->core = alg_wc_wholesale_pricing()->core;
		}
		return $this->core;
	}

	/**
	 * cart_loaded_from_session.
	 *
	 * @version 4.0.6
	 * @since   1.0.0
	 */
	function cart_loaded_from_session( $cart ) {
		foreach ( $cart->cart_contents as $item_key => $item ) {
			if ( array_key_exists( 'alg_wc_wholesale_pricing', $item ) ) {
				$item['data']->update_meta_data( 'alg_wc_wholesale_pricing', $item['alg_wc_wholesale_pricing'] );
			}
		}
	}

	/**
	 * calculate_totals.
	 *
	 * @version 4.0.6
	 * @since   1.0.0
	 */
	function calculate_totals( $cart ) {
		foreach ( $cart->cart_contents as $item_key => $item ) {

			// Maybe reset previous values
			$product_data = $cart->cart_contents[ $item_key ]['data'];
			$product_data->delete_meta_data( 'alg_wc_wholesale_pricing' );

			if ( isset( $cart->cart_contents[ $item_key ]['alg_wc_wholesale_pricing'] ) ) {
				unset( $cart->cart_contents[ $item_key ]['alg_wc_wholesale_pricing'] );
			}
			if ( isset( $cart->cart_contents[ $item_key ]['alg_wc_wholesale_pricing_old'] ) ) {
				unset( $cart->cart_contents[ $item_key ]['alg_wc_wholesale_pricing_old'] );
			}
			if ( isset( $cart->cart_contents[ $item_key ]['alg_wc_wholesale_pricing_base'] ) ) {
				unset( $cart->cart_contents[ $item_key ]['alg_wc_wholesale_pricing_base'] );
			}

			// If other discount was applied in cart...
			if ( $this->get_core()->is_blocked_by_other_discounts( $cart ) ) {
				continue;
			}

			// Product Bundles for WooCommerce compatibility
			if (
				isset( $item['bundled_by'] ) &&
				'yes' === get_option( 'alg_wc_wholesale_pricing_wpb', 'no' )
			) {
				continue;
			}

			$product_id = $this->get_core()->get_item_product_id( $item );
			if ( $product_id && $this->get_core()->is_enabled( $product_id ) ) {

				// Prices
				$_product_id = ( 0 != ( $variation_id = $cart->cart_contents[ $item_key ]['variation_id'] ) ?
					$variation_id :
					$product_id
				);
				$_product_id = apply_filters(
					'alg_wc_wholesale_pricing_calculate_totals_product_id',
					$_product_id,
					$cart->cart_contents[ $item_key ]
				);
				$product     = wc_get_product( $_product_id );
				if ( ! $product || ! $this->get_core()->is_applicable( $product ) ) {
					continue;
				}
				$price       = $product->get_price();
				$price_extra = 0; // Added in the cart by another plugin
				if ( $this->get_core()->do_keep_cart_prices() ) {
					$cart_price = $product_data->get_price();
					if ( is_numeric( $cart_price ) && is_numeric( $price ) && $cart_price != $price ) {
						$price_extra = $cart_price - $price;
						$price       = $cart_price;
					}
				}
				$price_old   = wc_get_price_to_display( $product, array( 'price' => $price ) ); // used for display only

				// Maybe set wholesale price
				if ( ( $quantity = $this->get_core()->get_total_quantity( $cart, $item ) ) > 0 ) {
					$wholesale_price = $this->get_core()->get_wholesale_price( $price, $quantity, $product_id );
					if (
						0 != $price_extra &&
						$wholesale_price != $price &&
						'price_directly' === $this->get_core()->get_discount_type( $product_id, $quantity )
					) {
						$wholesale_price = max( 0, $wholesale_price + $price_extra );
					}
					if ( $wholesale_price != $price ) {

						// Setting wholesale price
						$alg_wc_wholesale_pricing = $this->get_core()->get_rounded_price( $wholesale_price, $price );
						$alg_wc_wholesale_pricing = apply_filters(
							'alg_wc_product_wholesale_pricing',
							$alg_wc_wholesale_pricing,
							$cart->cart_contents[ $item_key ],
							$price,
							$quantity,
							$product_id
						);
						$cart->cart_contents[ $item_key ]['data']->update_meta_data(
							'alg_wc_wholesale_pricing',
							$alg_wc_wholesale_pricing
						);
						$cart->cart_contents[ $item_key ]['alg_wc_wholesale_pricing']       = $alg_wc_wholesale_pricing;
						$cart->cart_contents[ $item_key ]['alg_wc_wholesale_pricing_old']   = $price_old;
						$cart->cart_contents[ $item_key ]['alg_wc_wholesale_pricing_base']  = $price; // same tax basis as the new price

					}
				}
			}
		}
	}

	/**
	 * wholesale_price.
	 *
	 * @version 4.0.6
	 * @since   1.0.0
	 */
	function wholesale_price( $price, $_product ) {
		$stored = $_product->get_meta( 'alg_wc_wholesale_pricing' );

		return (
			'' !== $stored &&
			( $product_id = $this->get_core()->get_product_id( $_product ) ) &&
			$this->get_core()->is_enabled( $product_id )
		) ? $stored : $price;
	}

}

endif;

return new Alg_WC_Wholesale_Pricing_Hooks();
