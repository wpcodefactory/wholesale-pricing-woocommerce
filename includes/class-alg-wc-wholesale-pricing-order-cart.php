<?php
/**
 * Product Price by Quantity for WooCommerce - Order Cart Class
 *
 * Shows the items of an order in the same form as a cart. Nothing is saved.
 *
 * @version 4.2.0
 * @since   4.2.0
 *
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Wholesale_Pricing_Order_Cart' ) ) :

class Alg_WC_Wholesale_Pricing_Order_Cart {

	/**
	 * cart_contents.
	 *
	 * @version 4.2.0
	 * @since   4.2.0
	 */
	public $cart_contents = array();

	/**
	 * cart_contents_count.
	 *
	 * @version 4.2.0
	 * @since   4.2.0
	 */
	public $cart_contents_count = 0;

	/**
	 * Constructor.
	 *
	 * @version 4.2.0
	 * @since   4.2.0
	 */
	function __construct( $order ) {
		foreach ( $order->get_items() as $item_id => $item ) {
			if ( ! is_a( $item, 'WC_Order_Item_Product' ) ) {
				continue;
			}
			$this->cart_contents[ $item_id ] = array(
				'product_id'   => $item->get_product_id(),
				'variation_id' => $item->get_variation_id(),
				'quantity'     => $item->get_quantity(),
				'order_item'   => $item,
			);
			$this->cart_contents_count += $item->get_quantity();
		}
	}

	/**
	 * get_cart.
	 *
	 * @version 4.2.0
	 * @since   4.2.0
	 */
	function get_cart() {
		return $this->cart_contents;
	}

	/**
	 * get_cart_contents_count.
	 *
	 * @version 4.2.0
	 * @since   4.2.0
	 */
	function get_cart_contents_count() {
		return $this->cart_contents_count;
	}

}

endif;
