<?php
/**
 * Product Price by Quantity for WooCommerce - Frontend Class
 *
 * @version 4.1.0
 * @since   2.0.0
 *
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Wholesale_Pricing_Frontend' ) ) :

class Alg_WC_Wholesale_Pricing_Frontend {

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
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	function __construct() {

		// Cart items: Item price
		if ( 'yes' === get_option( 'alg_wc_wholesale_pricing_show_info_on_cart', 'no' ) ) {
			add_filter(
				'woocommerce_cart_item_price',
				array( $this, 'add_discount_info_to_cart_page_item_price' ),
				PHP_INT_MAX,
				3
			);
		}

		// Cart and Checkout blocks: Item price
		add_filter(
			'woocommerce_get_item_data',
			array( $this, 'add_discount_info_to_blocks' ),
			PHP_INT_MAX,
			2
		);

		// Cart items: Next level
		if ( 'yes' === get_option( 'alg_wc_wholesale_pricing_cart_next_level_enabled', 'no' ) ) {
			add_filter(
				'woocommerce_get_item_data',
				array( $this, 'add_next_level_to_cart' ),
				PHP_INT_MAX,
				2
			);
		}

		// Price display by quantity
		if ( 'yes' === get_option( 'alg_wc_wholesale_pricing_price_by_qty_display_enabled', 'no' ) ) {
			// AJAX
			add_action(
				'wp_ajax_'        . 'alg_wc_wholesale_pricing_price_by_qty_display',
				array( $this, 'ajax_price_display_by_qty' )
			);
			add_action(
				'wp_ajax_nopriv_' . 'alg_wc_wholesale_pricing_price_by_qty_display',
				array( $this, 'ajax_price_display_by_qty' )
			);
			// Scripts
			add_action(
				'wp_enqueue_scripts',
				array( $this, 'enqueue_scripts_price_display_by_qty' )
			);
		}

	}

	/**
	 * get_core.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 *
	 * @todo    (dev) code refactoring: `class Alg_WC_Wholesale_Pricing_Frontend extends Alg_WC_Wholesale_Pricing_Module {}`
	 */
	function get_core() {
		if ( ! isset( $this->core ) ) {
			$this->core = alg_wc_wholesale_pricing()->core;
		}
		return $this->core;
	}

	/**
	 * ajax_price_display_by_qty.
	 *
	 * @version 4.1.0
	 * @since   1.3.0
	 *
	 * @todo    (dev) grouped products
	 * @todo    (dev) variable products (range)
	 * @todo    (dev) do not display for qty=1
	 * @todo    (dev) add option to disable "price by qty" on initial screen (i.e., before qty input was changed)
	 * @todo    (dev) other pages (e.g., cart)
	 */
	function ajax_price_display_by_qty() {

		if (
			isset( $_POST['alg_wc_wholesale_pricing_qty'] ) && // phpcs:ignore WordPress.Security.NonceVerification.Missing
			'' !== $_POST['alg_wc_wholesale_pricing_qty'] && // phpcs:ignore WordPress.Security.NonceVerification.Missing
			! empty( $_POST['alg_wc_wholesale_pricing_id'] ) // phpcs:ignore WordPress.Security.NonceVerification.Missing
		) {

			$quantity    = floatval( $_POST['alg_wc_wholesale_pricing_qty'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$_product_id = intval( $_POST['alg_wc_wholesale_pricing_id'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$product     = wc_get_product( $_product_id );
			$product_id  = $this->get_core()->get_product_id( $product );

			if ( $product_id && $this->is_product_visible( $product ) ) {

				// Get placeholders
				$level_quantity   = $this->get_core()->get_page_quantity( $quantity, $product );
				$discount         = (
					$this->get_core()->is_enabled( $product_id ) && $this->get_core()->is_applicable( $product ) ?
					$this->get_core()->get_discount_by_quantity( $level_quantity, $product_id ) :
					false
				);
				$discount_type    = $this->get_core()->get_discount_type( $product_id, $level_quantity );
				$price            = $product->get_price();
				$new_price        = $price;
				$level_price      = $price;
				$old_price_single = $this->get_core()->maybe_convert_currency(
					wc_get_price_to_display( $product ),
					$discount_type
				);
				if ( false !== $discount ) {

					$discount = $this->get_core()->maybe_convert_currency( $discount, $discount_type );

					if ( 'fixed' === $discount_type ) {
						$price = $this->get_core()->maybe_convert_currency( $price, $discount_type );
					}
					$level_price      = $this->get_core()->get_level_price( $price, $discount, $discount_type );
					$new_price        = $this->get_core()->get_rounded_price( $level_price, $price );
					$new_price_single = wc_get_price_to_display( $product, array( 'price' => $new_price ) );

				} else {
					$new_price_single = $old_price_single;
				}
				$placeholders = $this->get_placeholders( array(
					'old_price_single' => $old_price_single,
					'new_price_single' => $new_price_single,
					'discount'         => $discount,
					'discount_type'    => $discount_type,
					'quantity'         => $quantity,
					'total_quantity'   => ( $level_quantity != $quantity ? $level_quantity : false ),
					'old_price'        => $price,
					'new_price'        => $new_price,
					'level_price'      => $level_price,
					'product'          => $product,
					'currency'         => $this->get_core()->get_client_currency(),
				) );

				// Handle deprecated placeholders
				$placeholders['%price_single%'] = $placeholders['%old_price_single%'];
				$placeholders['%price%']        = $placeholders['%old_price_total%'];
				$placeholders['%new_price%']    = $placeholders['%new_price_total%'];

				// Final message
				$template = ( $old_price_single != $new_price_single ?
					get_option( 'alg_wc_wholesale_pricing_price_by_qty_display_template',
						sprintf(
							/* Translators: %1$s: Old price total placeholder, %2$s: Quantity placeholder. */
							__( '%1$s for %2$s pcs.', 'wholesale-pricing-woocommerce' ),
							'<del>%old_price_total%</del> %new_price_total%',
							'%qty%'
						) . ' ' .
						sprintf(
							/* Translators: %s: Discount percent placeholder. */
							__( 'You save: %s', 'wholesale-pricing-woocommerce' ),
							'<span style="color:red">%discount_percent%%</span>'
						)
					) :
					get_option( 'alg_wc_wholesale_pricing_price_by_qty_display_template_zero',
						sprintf(
							/* Translators: %1$s: Old price total placeholder, %2$s: Quantity placeholder. */
							__( '%1$s for %2$s pcs.', 'wholesale-pricing-woocommerce' ),
							'%old_price_total%',
							'%qty%'
						)
					)
				);

				// Empty template fallback
				if ( '' === $template ) {
					$template = $product->get_price_html();
				}

				// Do shortcode
				$template = do_shortcode( $template );

				// Placeholders
				$result = str_replace( array_keys( $placeholders ), $placeholders, $template );

				// Apply filters
				echo wp_kses_post(
					apply_filters(
						'alg_wc_wholesale_pricing_ajax_price_display_by_qty',
						$result,
						array(
							'placeholders' => $placeholders,
							'template'     => $template,
							'product_id'   => $product_id,
							'quantity'     => $quantity,
							'discount'     => $discount,
						)
					)
				);

			}

		}

		// Exit
		die();

	}

	/**
	 * enqueue_scripts_price_display_by_qty.
	 *
	 * @version 4.1.0
	 * @since   1.3.0
	 */
	function enqueue_scripts_price_display_by_qty() {
		$do_enqueue = (
			apply_filters( 'alg_wc_ppq_price_display_by_qty_is_product', is_product() ) &&
			( $product_id = apply_filters( 'alg_wc_ppq_price_display_by_qty_product_id', get_the_ID() ) ) &&
			( $product = wc_get_product( $product_id ) ) &&
			(
				'yes' === get_option( 'alg_wc_wholesale_pricing_price_by_qty_all_products', 'yes' ) ||
				$this->get_core()->is_enabled( $product_id )
			)
		);
		if ( ! $do_enqueue ) {
			return;
		}

		$min_suffix = ( defined( 'WP_DEBUG' ) && true === WP_DEBUG ? '' : '.min' );
		wp_enqueue_script(
			'alg-wc-wholesale-pricing-price-by-qty-display',
			alg_wc_wholesale_pricing()->plugin_url() . '/assets/js/alg-wc-wholesale-pricing-price-by-qty-display' . $min_suffix . '.js',
			array( 'jquery' ),
			alg_wc_wholesale_pricing()->version,
			true
		);
		wp_localize_script(
			'alg-wc-wholesale-pricing-price-by-qty-display',
			'alg_wc_wh_pr_pbqd_obj',
			apply_filters(
				'alg_wc_ppq_price_display_by_qty_localize_script_args',
				array(
					'ajax_url'                     => admin_url( 'admin-ajax.php' ),
					'product_id'                   => $product_id,
					'product_type'                 => $product->get_type(),
					'is_variable_different_prices' => (
						( 'yes' === get_option( 'alg_wc_wholesale_pricing_price_by_qty_display_in_variation', 'yes' ) ) &&
						$product->is_type( 'variable' ) &&
						$product->get_variation_price( 'min' ) != $product->get_variation_price( 'max' )
					),
					'product_price_default'        => $product->get_price_html(),
					'position'                     => get_option( 'alg_wc_wholesale_pricing_price_by_qty_display_position', 'instead' ),
					'interval_ms'                  => get_option( 'alg_wc_wholesale_pricing_price_by_qty_display_interval_ms', 500 ),
					'do_force_standard_qty_input'  => ( 'yes' === get_option( 'alg_wc_wholesale_pricing_price_by_qty_standard_qty_input', 'no' ) ),
					'price_identifier'             => get_option( 'alg_wc_wholesale_pricing_price_by_qty_display_id', 'p.price' ),
					'price_identifier_variation'   => get_option( 'alg_wc_wholesale_pricing_price_by_qty_display_id_variation', 'div.woocommerce-variation-price span.price' ),
					'is_sticky_add_to_cart'        => ( 'yes' === get_option( 'alg_wc_wholesale_pricing_price_by_qty_sitcky_add_to_cart', 'no' ) ),
				),
				$product
			)
		);
	}

	/**
	 * get_placeholders.
	 *
	 * @version 4.0.6
	 * @since   2.0.0
	 *
	 * @todo    (dev) handle deprecated placeholders here
	 * @todo    (dev) list `%quantity%` and `%quantity_total%` in settings?
	 */
	function get_placeholders( $args ) {

		/**
		 * $args = array(
		 * 	'old_price_single' => *,     // required
		 * 	'new_price_single' => *,     // required
		 * 	'discount'         => *,     // required
		 * 	'discount_type'    => *,     // required
		 * 	'quantity'         => *,     // required
		 * 	'total_quantity'   => false, // optional
		 * 	'product'          => false, // optional
		 * 	'currency'         => '',    // optional
		 * )
		 */

		// Required args
		if ( ! isset(
			$args['old_price_single'],
			$args['new_price_single'],
			$args['discount'],
			$args['discount_type'],
			$args['quantity'] )
		) {
			return array();
		}

		// Optional args
		$args = array_replace( array(
			'total_quantity' => false,
			'product'        => false,
			'currency'       => '',
			'old_price'      => $args['old_price_single'], // as saved in the product, i.e., before the tax display settings
			'new_price'      => $args['new_price_single'], // as saved in the product, i.e., before the tax display settings
		), $args );
		$level_price = ( isset( $args['level_price'] ) ? $args['level_price'] : $args['new_price'] ); // before rounding

		// Vars
		$discount_single = ( $args['old_price_single'] - $args['new_price_single'] );
		$discount_percent = (
			is_numeric( $args['old_price'] ) && 0 != $args['old_price'] ?
			round( ( ( $args['old_price'] - $level_price ) / $args['old_price'] * 100 ), 2 ) :
			0
		);
		$total_quantity = (
			$args['total_quantity'] ?
			$args['total_quantity'] :
			$args['quantity']
		);
		$discount = (
			false !== $args['discount'] ?
			$args['discount'] :
			0
		);
		$formatted_new_price_total = number_format(
			$args['new_price_single'] * $args['quantity'],
			wc_get_price_decimals(),
			'.',
			''
		);

		// Placeholders
		$placeholders = array(
			'%old_price_single%'    => wc_price(
				$args['old_price_single'],
				array( 'currency' => $args['currency'] )
			),
			'%old_price_total%'     => wc_price(
				$args['old_price_single'] * $args['quantity'],
				array( 'currency' => $args['currency'] )
			),
			'%new_price_single%'    => wc_price(
				$args['new_price_single'],
				array( 'currency' => $args['currency'] )
			),
			'%new_price_total%'     => wc_price(
				$formatted_new_price_total,
				array( 'currency' => $args['currency'] )
			),
			'%discount_percent%'    => $discount_percent,
			'%discount_single%'     => wc_price(
				$discount_single,
				array( 'currency' => $args['currency'] )
			),
			'%discount_total%'      => wc_price(
				$discount_single * $args['quantity'],
				array( 'currency' => $args['currency'] )
			),
			'%qty%'                 => $args['quantity'],
			'%quantity%'            => $args['quantity'],
			'%qty_total%'           => $total_quantity,
			'%quantity_total%'      => $total_quantity,
			'%discount_value%'      => $this->get_discount_value_placeholder(
				$args['old_price_single'],
				$discount,
				$args['discount_type']
			),
		);

		// "Tax display" placeholders
		if ( $args['product'] ) {
			foreach ( array( '_incl_tax', '_excl_tax' ) as $tax_display ) {
				$func = (
					'_incl_tax' === $tax_display ?
					'wc_get_price_including_tax' :
					'wc_get_price_excluding_tax'
				);

				// Placeholders
				$placeholders = array_merge( $placeholders, array(
					'%old_price_single' . $tax_display . '%' => wc_price(
						$func(
							$args['product'],
							array(
								'price'    => $args['old_price'],
								'qty'      => 1,
								'currency' => $args['currency'],
							)
						)
					),
					'%old_price_total'  . $tax_display . '%' => wc_price(
						$func(
							$args['product'],
							array(
								'price'    => $args['old_price'],
								'qty'      => $args['quantity'],
								'currency' => $args['currency'],
							)
						)
					),
					'%new_price_single' . $tax_display . '%' => wc_price(
						$func(
							$args['product'],
							array(
								'price'    => $args['new_price'],
								'qty'      => 1,
								'currency' => $args['currency'],
							)
						)
					),
					'%new_price_total'  . $tax_display . '%' => wc_price(
						$func(
							$args['product'],
							array(
								'price'    => $args['new_price'],
								'qty'      => $args['quantity'],
								'currency' => $args['currency'],
							)
						)
					),
				) );

			}
		}

		// Filter and return
		return apply_filters( 'alg_wc_wholesale_pricing_get_placeholders', $placeholders, $args );

	}

	/**
	 * get_discount_value_placeholder.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 *
	 * @todo    (dev) deprecate?
	 */
	function get_discount_value_placeholder( $old_price_single, $discount, $discount_type ) {

		switch ( $discount_type ) {

			case 'price_directly':
				return wc_price( $old_price_single - $discount );

			case 'percent':
				return $discount . '%';

			default: // 'fixed'
				return wc_price( $discount );

		}

	}

	/**
	 * is_product_visible.
	 *
	 * Visitors may only ask for prices of products they can see.
	 *
	 * @version 4.2.0
	 * @since   4.2.0
	 */
	function is_product_visible( $product ) {
		$post_id = ( $product->get_parent_id() ? $product->get_parent_id() : $product->get_id() );
		return (
			(
				'publish' === get_post_status( $post_id ) ||
				current_user_can( 'read_post', $post_id )
			) &&
			! post_password_required( $post_id )
		);
	}

	/**
	 * get_cart_item_prices.
	 *
	 * Prices of one piece before and after the discount, both with the tax display setting of the cart.
	 *
	 * @version 4.2.0
	 * @since   4.2.0
	 *
	 * @return  array|false
	 */
	function get_cart_item_prices( $cart_item ) {
		if (
			! isset( $cart_item['alg_wc_wholesale_pricing'], $cart_item['alg_wc_wholesale_pricing_base'] ) ||
			empty( $cart_item['data'] ) ||
			$cart_item['alg_wc_wholesale_pricing_base'] == $cart_item['alg_wc_wholesale_pricing']
		) {
			return false;
		}
		$func = ( WC()->cart->display_prices_including_tax() ? 'wc_get_price_including_tax' : 'wc_get_price_excluding_tax' );
		return array(
			'old'      => $func( $cart_item['data'], array( 'price' => $cart_item['alg_wc_wholesale_pricing_base'] ) ),
			'new'      => $func( $cart_item['data'], array( 'price' => $cart_item['alg_wc_wholesale_pricing'] ) ),
			'old_base' => $cart_item['alg_wc_wholesale_pricing_base'],
			'new_base' => $cart_item['alg_wc_wholesale_pricing'],
		);
	}

	/**
	 * is_store_api_call.
	 *
	 * Is WooCommerce preparing cart items for the blocks? The page itself may ask for them too, not only a REST request.
	 *
	 * @version 4.2.0
	 * @since   4.2.0
	 */
	function is_store_api_call() {
		foreach ( debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS, 10 ) as $call ) { // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_debug_backtrace
			if ( isset( $call['class'] ) && false !== strpos( $call['class'], 'StoreApi' ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * get_plain_price.
	 *
	 * @version 4.2.0
	 * @since   4.2.0
	 */
	function get_plain_price( $price ) {
		return html_entity_decode( wp_strip_all_tags( wc_price( $price ) ), ENT_QUOTES, 'UTF-8' );
	}

	/**
	 * add_discount_info_to_blocks.
	 *
	 * The classic cart shows the discount next to the price: see `add_discount_info_to_cart_page()`.
	 *
	 * @version 4.2.0
	 * @since   4.2.0
	 */
	function add_discount_info_to_blocks( $item_data, $cart_item ) {
		if (
			'yes' !== get_option( 'alg_wc_wholesale_pricing_show_info_on_cart', 'no' ) ||
			! ( $prices = $this->get_cart_item_prices( $cart_item ) ) ||
			$prices['old_base'] <= $prices['new_base'] ||
			! $this->is_store_api_call()
		) {
			return $item_data;
		}
		$percent     = round( ( $prices['old_base'] - $prices['new_base'] ) / $prices['old_base'] * 100, 2 );
		$item_data[] = array(
			'key'   => __( 'You save', 'wholesale-pricing-woocommerce' ),
			'value' => $percent . '%', // The blocks show the saved amount themselves
		);
		return $item_data;
	}

	/**
	 * get_next_level.
	 *
	 * The first level above the current quantity that makes the product cheaper.
	 *
	 * @version 4.2.0
	 * @since   4.2.0
	 *
	 * @return  array|false
	 */
	function get_next_level( $cart_item ) {
		$core       = $this->get_core();
		$product_id = $core->get_item_product_id( $cart_item );
		if (
			empty( $cart_item['data'] ) ||
			$cart_item['data']->is_sold_individually() ||
			! $product_id ||
			! $core->is_enabled( $product_id ) ||
			$core->is_blocked_by_other_discounts( WC()->cart ) ||
			(
				isset( $cart_item['bundled_by'] ) &&
				'yes' === get_option( 'alg_wc_wholesale_pricing_wpb', 'no' )
			)
		) {
			return false;
		}
		$product = wc_get_product( ! empty( $cart_item['variation_id'] ) ? $cart_item['variation_id'] : $cart_item['product_id'] );
		if ( ! $product || ! $core->is_applicable( $product ) ) {
			return false;
		}
		$now      = $cart_item['data']->get_price();
		$base     = ( isset( $cart_item['alg_wc_wholesale_pricing_base'] ) ? $cart_item['alg_wc_wholesale_pricing_base'] : $now );
		$quantity = $core->get_total_quantity( WC()->cart, $cart_item );
		foreach ( $core->get_levels_data( $product_id, false, 'asc' ) as $level_data ) {
			if ( $level_data['quantity'] <= $quantity ) {
				continue;
			}
			$price = $core->get_rounded_price( $core->get_wholesale_price( $base, $level_data['quantity'], $product_id ), $base );
			if ( $price >= $now ) {
				continue;
			}
			$add = ceil( $level_data['quantity'] - $quantity );
			if ( ! $product->has_enough_stock( $cart_item['quantity'] + $add ) ) {
				return false;
			}
			return array( 'add' => $add, 'quantity' => $level_data['quantity'], 'price' => $price );
		}
		return false;
	}

	/**
	 * get_next_level_template_default.
	 *
	 * @version 4.2.0
	 * @since   4.2.0
	 */
	function get_next_level_template_default() {
		return sprintf(
			/* Translators: %1$s: Number of pieces to add, %2$s: New price of one piece. */
			__( 'Add %1$s more and pay %2$s each', 'wholesale-pricing-woocommerce' ),
			'%add_qty%',
			'%next_price%'
		);
	}

	/**
	 * add_next_level_to_cart.
	 *
	 * Classic cart and checkout, and the Cart and Checkout blocks.
	 *
	 * @version 4.2.0
	 * @since   4.2.0
	 */
	function add_next_level_to_cart( $item_data, $cart_item ) {
		if ( ! WC()->cart || ! ( $next_level = $this->get_next_level( $cart_item ) ) ) {
			return $item_data;
		}
		$func        = ( WC()->cart->display_prices_including_tax() ? 'wc_get_price_including_tax' : 'wc_get_price_excluding_tax' );
		$price       = $func( $cart_item['data'], array( 'price' => $next_level['price'] ) );
		$item_data[] = array(
			'key'   => __( 'Buy more', 'wholesale-pricing-woocommerce' ),
			'value' => str_replace(
				array( '%add_qty%', '%next_qty%', '%next_price%' ),
				array( $next_level['add'], $next_level['quantity'], $this->get_plain_price( $price ) ),
				wp_strip_all_tags( do_shortcode( get_option( 'alg_wc_wholesale_pricing_cart_next_level_template', $this->get_next_level_template_default() ) ) )
			),
		);
		return $item_data;
	}

	/**
	 * add_discount_info_to_cart_page_item_price.
	 *
	 * @version 3.3.0
	 * @since   2.0.0
	 */
	function add_discount_info_to_cart_page_item_price( $price_html, $cart_item, $cart_item_key ) {
		$template = get_option( 'alg_wc_wholesale_pricing_show_info_on_cart_format',
			'<del>%old_price_single%</del> %new_price_single%<br>' .
			sprintf(
				/* Translators: %s: Discount percent placeholder. */
				__( 'You save: %s', 'wholesale-pricing-woocommerce' ),
				'<span style="color:red">%discount_percent%%</span>'
			)
		);
		$template = do_shortcode( $template );
		return $this->add_discount_info_to_cart_page( $price_html, $cart_item, $cart_item_key, $template );
	}

	/**
	 * add_discount_info_to_cart_page.
	 *
	 * @version 3.4.2
	 * @since   1.0.0
	 */
	function add_discount_info_to_cart_page( $price_html, $cart_item, $cart_item_key, $template ) {
		if ( isset( $cart_item['alg_wc_wholesale_pricing'] ) ) {
			if ( ( $product_id = $this->get_core()->get_item_product_id( $cart_item ) ) ) {
				$quantity = $this->get_core()->get_total_quantity( WC()->cart, $cart_item );
				if (
					false !== ( $discount = $this->get_core()->get_discount_by_quantity( $quantity, $product_id ) ) &&
					( $prices = $this->get_cart_item_prices( $cart_item ) )
				) {
					// Get placeholders
					$placeholders = $this->get_placeholders( array(
						'old_price_single' => $prices['old'],
						'new_price_single' => $prices['new'],
						'old_price'        => $prices['old_base'],
						'new_price'        => $prices['new_base'],
						'discount'         => $discount,
						'discount_type'    => $this->get_core()->get_discount_type( $product_id, $cart_item['quantity'] ),
						'quantity'         => $cart_item['quantity'],
						'total_quantity'   => $quantity,
						'product'          => ( ! empty( $cart_item['data'] ) ? $cart_item['data'] : false ),
					) );
					// Handle deprecated placeholders
					$placeholders['%old_price%'] = $placeholders['%old_price_single%'];
					$placeholders['%price%']     = $placeholders['%new_price_single%'];
					// Final message
					return str_replace( array_keys( $placeholders ), $placeholders, $template );
				}
			}
		}
		return $price_html;
	}

}

endif;

return new Alg_WC_Wholesale_Pricing_Frontend();
