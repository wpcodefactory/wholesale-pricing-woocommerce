<?php
/**
 * Product Price by Quantity for WooCommerce - Admin Class
 *
 * @version 4.1.0
 * @since   2.6.2
 *
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Wholesale_Pricing_Admin' ) ) :

class Alg_WC_Wholesale_Pricing_Admin {

	/**
	 * kept_items.
	 *
	 * Names of the order items that were not changed.
	 *
	 * @version 4.2.0
	 * @since   4.2.0
	 */
	public $kept_items = array();

	/**
	 * Constructor.
	 *
	 * @version 2.6.2
	 * @since   2.6.2
	 *
	 * @todo    (dev) move more admin stuff to this class
	 */
	function __construct() {
		// Order "Recalculate" meta box
		if ( 'yes' === get_option( 'alg_wc_wholesale_pricing_admin_recalculate_order', 'yes' ) ) {
			add_action( 'add_meta_boxes', array( $this, 'add_order_meta_box' ), 10, 2 );
			add_action( 'admin_init', array( $this, 'recalculate_order_action' ) );
			add_action( 'admin_notices', array( $this, 'order_recalculated_notice' ) );
		}
	}

	/**
	 * recalculate_order_action.
	 *
	 * @version 4.0.0
	 * @since   2.6.2
	 *
	 * @todo    (dev) better notices (i.e., errors)
	 */
	function recalculate_order_action() {
		if ( ! empty( $_GET['alg_wc_wholesale_pricing_recalculate_order_id'] ) ) {
			if (
				! isset( $_REQUEST['_wpnonce_alg_wc_wholesale_pricing'] ) ||
				! wp_verify_nonce(
					sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce_alg_wc_wholesale_pricing'] ) ),
					'recalculate'
				)
			) {
				wp_die( esc_html__( 'Nonce verification failed. Please try again.', 'wholesale-pricing-woocommerce' ) );
			}
			if (
				current_user_can( 'manage_woocommerce' ) &&
				( $order_id = intval( $_GET['alg_wc_wholesale_pricing_recalculate_order_id'] ) ) &&
				( $order = wc_get_order( $order_id ) )
			) {
				$this->recalculate_order( $order );
			}
			wp_safe_redirect( remove_query_arg(
				array( 'alg_wc_wholesale_pricing_recalculate_order_id', '_wpnonce_alg_wc_wholesale_pricing' ),
				add_query_arg( 'alg_wc_wholesale_pricing_order_recalculated', true )
			) );
			exit;
		}
	}

	/**
	 * order_recalculated_notice.
	 *
	 * @version 4.0.0
	 * @since   2.6.2
	 */
	function order_recalculated_notice() {
		if ( isset( $_REQUEST['alg_wc_wholesale_pricing_order_recalculated'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			echo '<div class="notice notice-success is-dismissible"><p>' .
				esc_html__( 'Order recalculated.', 'wholesale-pricing-woocommerce' ) .
			'</p></div>';
		}
	}

	/**
	 * add_order_meta_box.
	 *
	 * @version 4.0.3
	 * @since   2.6.2
	 */
	function add_order_meta_box( $post_type, $post_or_order ) {
		add_meta_box(
			'alg-wc-wholesale_pricing-meta-box',
			__( 'Product Price by Quantity', 'wholesale-pricing-woocommerce' ),
			array( $this, 'create_order_meta_box' ),
			wc_get_page_screen_id( 'shop-order' ),
			'side',
			'default'
		);
	}

	/**
	 * create_order_meta_box.
	 *
	 * @version 4.1.0
	 * @since   2.6.2
	 *
	 * @todo    (desc) better desc?
	 */
	function create_order_meta_box( $post_or_order ) {

		if (
			! function_exists( 'get_current_screen' ) ||
			! ( $current_screen = get_current_screen() ) ||
			empty( $current_screen->id )
		) {
			return;
		}

		if (
			(
				'shop_order' === $current_screen->id &&
				! empty( $current_screen->action ) &&
				'add' === $current_screen->action
			) ||
			(
				'woocommerce_page_wc-orders' === $current_screen->id &&
				! empty( $_GET['action'] ) && // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				'new' === sanitize_text_field( wp_unslash( $_GET['action'] ) ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			)
		) {

			// New order (button disabled)
			?>
			<p>
				<button
					type="button"
					class="button"
					title="<?php esc_attr_e( 'Create the order first.', 'wholesale-pricing-woocommerce' ); ?>"
					disabled
				>
					<?php esc_html_e( 'Recalculate', 'wholesale-pricing-woocommerce' ); ?>
				</button>
			</p>
			<?php

		} else {

			// Edit order
			if ( ! ( $order = wc_get_order( $post_or_order ) ) ) {
				return;
			}

			$do_require_confirmation = ( 'yes' === get_option( 'alg_wc_wholesale_pricing_admin_recalculate_order_confirm', 'yes' ) );
			if ( $do_require_confirmation ) {
				$confirmation = __( 'Set the current price by quantity on all lines of this order? Coupons are kept, and so are prices typed by hand. There is no undo.', 'wholesale-pricing-woocommerce' );
			}

			$url = add_query_arg( array(
				'alg_wc_wholesale_pricing_recalculate_order_id' => $order->get_id(),
				'_wpnonce_alg_wc_wholesale_pricing'             => wp_create_nonce( 'recalculate' ),
			) );

			?>
			<p>
				<a
					href="<?php echo esc_url( $url ); ?>"
					class="button"
					<?php if ( $do_require_confirmation ) { ?>
						onclick="return confirm('<?php echo esc_js( $confirmation ); ?>');"
					<?php } ?>
				>
					<?php esc_html_e( 'Recalculate', 'wholesale-pricing-woocommerce' ); ?>
				</a>
			</p>
			<?php

		}

	}

	/**
	 * get_order_cart.
	 *
	 * Order items in the form of a cart, so that all "Quantity calculation" options work in the same way.
	 *
	 * @version 4.2.0
	 * @since   4.2.0
	 */
	function get_order_cart( $order ) {
		require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-wholesale-pricing-order-cart.php';
		return new Alg_WC_Wholesale_Pricing_Order_Cart( $order );
	}

	/**
	 * recalculate_order_item.
	 *
	 * Lines without levels, and lines with a price typed by hand, are not changed.
	 *
	 * @version 4.2.0
	 * @since   4.2.0
	 */
	function recalculate_order_item( $cart_item, $order_cart, $has_coupons ) {
		$core       = alg_wc_wholesale_pricing()->core;
		$item       = $cart_item['order_item'];
		$product    = wc_get_product( $cart_item['variation_id'] ? $cart_item['variation_id'] : $cart_item['product_id'] );
		$product_id = $core->get_item_product_id( $cart_item );
		$quantity   = (float) $cart_item['quantity'];
		if (
			! $product || $quantity <= 0 ||
			! $core->is_enabled( $product_id ) ||
			! $core->is_applicable( $product ) ||
			( $item->get_meta( '_bundled_by' ) && 'yes' === get_option( 'alg_wc_wholesale_pricing_wpb', 'no' ) )
		) {
			return;
		}

		// Prices the plugin or the product itself can give
		$price       = $product->get_price();
		$prices      = array( $price );
		foreach ( $core->get_levels_data( $product_id ) as $level_data ) {
			$level_price = $core->get_wholesale_price( $price, $level_data['quantity'], $product_id );
			$prices[]    = $level_price;
			$prices[]    = $core->get_rounded_price( $level_price, $price );
		}

		// Is it one of them?
		$tolerance   = max( 0.01, pow( 10, -wc_get_price_decimals() ) ) * max( 1, $quantity ) / 2 + 0.0001;
		$is_known    = function ( $line_total ) use ( $prices, $product, $quantity, $tolerance ) {
			foreach ( $prices as $_price ) {
				if ( abs( wc_get_price_excluding_tax( $product, array( 'price' => $_price, 'qty' => $quantity ) ) - $line_total ) <= $tolerance ) {
					return true;
				}
			}
			return false;
		};
		$subtotal    = (float) $item->get_subtotal();
		$total       = (float) $item->get_total();
		if ( ! $is_known( $subtotal ) || ( ! $has_coupons && $total != $subtotal && ! $is_known( $total ) ) ) {
			$this->kept_items[] = $item->get_name();
			return;
		}

		// New price
		$new_price   = (
			$has_coupons && 'yes' === get_option( 'alg_wc_wholesale_pricing_apply_only_if_no_other_discounts', 'no' ) ?
			$price :
			$core->get_rounded_price(
				$core->get_wholesale_price( $price, $core->get_total_quantity( $order_cart, $cart_item ), $product_id ),
				$price
			)
		);
		$total_price = wc_get_price_excluding_tax( $product, array( 'price' => $new_price, 'qty' => $quantity ) );
		$item->set_subtotal( $total_price );
		$item->set_total( $total_price );
		$item->calculate_taxes();
		$item->save();
	}

	/**
	 * recalculate_order.
	 *
	 * @version 4.2.0
	 * @since   2.6.2
	 *
	 * @todo    (feature) calculate the wholesale price on item insert at once (i.e., instead of going through all items with a button)
	 * @todo    (dev) better order note?
	 * @todo    (feature) bulk recalculate?
	 */
	function recalculate_order( $order ) {

		// Switch user role
		if ( isset( alg_wc_wholesale_pricing()->core->current_user_role ) ) {
			$_current_user_role = alg_wc_wholesale_pricing()->core->current_user_role;
		}
		unset( alg_wc_wholesale_pricing()->core->current_user_role );
		$user = new WP_User( $order->get_user_id() );
		alg_wc_wholesale_pricing()->core->get_current_user_role( $user );

		// Recalculate items
		$this->kept_items = array();
		$order_cart       = $this->get_order_cart( $order );
		$has_coupons      = ( count( $order->get_coupon_codes() ) > 0 );
		foreach ( $order_cart->get_cart() as $cart_item ) {
			$this->recalculate_order_item( $cart_item, $order_cart, $has_coupons );
		}

		// Switch back user role
		unset( alg_wc_wholesale_pricing()->core->current_user_role );
		if ( isset( $_current_user_role ) ) {
			alg_wc_wholesale_pricing()->core->current_user_role = $_current_user_role;
		}

		// Coupons, on top of the new prices
		if ( $has_coupons ) {
			$order->recalculate_coupons();
		}

		// "Add order discount" option
		alg_wc_wholesale_pricing()->core->hooks->set_order_item_subtotals( $order->get_id(), array(), $order );

		// Calculate totals and save order
		$order->calculate_totals();
		if ( 'yes' === get_option( 'alg_wc_wholesale_pricing_admin_recalculate_order_note', 'yes' ) ) {
			$note = __( 'Product Price by Quantity', 'wholesale-pricing-woocommerce' ) . ': ' .
				__( 'Order recalculated.', 'wholesale-pricing-woocommerce' );
			if ( ! empty( $this->kept_items ) ) {
				$note .= ' ' . sprintf(
					/* Translators: %s: Product names. */
					__( 'Not changed, because the price was typed by hand or the product price is different now: %s.', 'wholesale-pricing-woocommerce' ),
					implode( ', ', $this->kept_items )
				);
			}
			$order->add_order_note( esc_html( $note ) );
		}
		$order->save();

		// Return recalculated order
		return $order;

	}

}

endif;

return new Alg_WC_Wholesale_Pricing_Admin();
