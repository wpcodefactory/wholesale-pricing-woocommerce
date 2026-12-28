<?php
/**
 * Product Price by Quantity for WooCommerce - Shortcodes
 *
 * @version 4.1.0
 * @since   1.0.0
 *
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Wholesale_Pricing_Shortcodes' ) ) :

class Alg_WC_Wholesale_Pricing_Shortcodes {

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
	 * @version 3.3.0
	 * @since   2.0.0
	 *
	 * @todo    (dev) `[alg_wc_term_wholesale_pricing_table]` and `[alg_wc_term_wholesale_pricing_data]`
	 */
	function __construct() {
		// Pricing table shortcode
		add_shortcode( 'alg_wc_wholesale_pricing_table', array( $this, 'wholesale_pricing_table' ) );
		add_shortcode( 'alg_wc_ppq_table',               array( $this, 'wholesale_pricing_table' ) );

		// Product pricing table shortcode
		add_shortcode( 'alg_wc_product_wholesale_pricing_table', array( $this, 'product_wholesale_pricing_table' ) );
		add_shortcode( 'alg_wc_product_ppq_table',               array( $this, 'product_wholesale_pricing_table' ) );

		// Pricing data shortcode
		add_shortcode( 'alg_wc_wholesale_pricing_data', array( $this, 'wholesale_pricing_data' ) );
		add_shortcode( 'alg_wc_ppq_data',               array( $this, 'wholesale_pricing_data' ) );

		// Product pricing data shortcode
		add_shortcode( 'alg_wc_product_wholesale_pricing_data', array( $this, 'product_wholesale_pricing_data' ) );
		add_shortcode( 'alg_wc_product_ppq_data',               array( $this, 'product_wholesale_pricing_data' ) );

		// Translation shortcode
		add_shortcode( 'alg_wc_ppq_translate', array( $this, 'translate' ) );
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
	 * get_allowed_shortcodes_html.
	 *
	 * @version 4.1.0
	 * @since   4.1.0
	 */
	function get_allowed_shortcodes_html() {
		$allowed_html = array_merge(
			wp_kses_allowed_html( 'post' ),
			array(
				'bdi' => array(),
			)
		);
		$allowed_html['span']['translate'] = true;
		return $allowed_html;
	}

	/**
	 * translate.
	 *
	 * @version 4.0.4
	 * @since   3.3.0
	 */
	function translate( $atts, $content = '' ) {

		// E.g.: `[alg_wc_ppq_translate lang="EN,DE" lang_text="Text for EN & DE" not_lang_text="Text for other languages"]`
		if (
			isset( $atts['lang_text'], $atts['not_lang_text'] ) &&
			! empty( $atts['lang'] )
		) {
			return (
				(
					! defined( 'ICL_LANGUAGE_CODE' ) ||
					! in_array(
						strtolower( ICL_LANGUAGE_CODE ),
						array_map( 'trim', explode( ',', strtolower( $atts['lang'] ) ) )
					)
				) ?
				wp_kses_post( $atts['not_lang_text'] ) :
				wp_kses_post( $atts['lang_text'] )
			);
		}

		// E.g.: `[alg_wc_ppq_translate lang="EN,DE"]Text for EN & DE[/alg_wc_ppq_translate][alg_wc_ppq_translate not_lang="EN,DE"]Text for other languages[/alg_wc_ppq_translate]`
		return (
			(
				(
					! empty( $atts['lang'] ) &&
					(
						! defined( 'ICL_LANGUAGE_CODE' ) ||
						! in_array(
							strtolower( ICL_LANGUAGE_CODE ),
							array_map( 'trim', explode( ',', strtolower( $atts['lang'] ) ) )
						)
					)
				) ||
				(
					! empty( $atts['not_lang'] ) &&
					(
						defined( 'ICL_LANGUAGE_CODE' ) &&
						in_array(
							strtolower( ICL_LANGUAGE_CODE ),
							array_map( 'trim', explode( ',', strtolower( $atts['not_lang'] ) ) )
						)
					)
				)
			) ?
			'' :
			wp_kses_post( $content )
		);

	}

	/**
	 * wholesale_pricing_table (global only).
	 *
	 * @version 4.1.0
	 * @since   1.0.0
	 *
	 * @todo    (dev) `shortcode_atts`: `alg_wc_wholesale_pricing_table` to `alg_wc_ppq_table`?
	 * @todo    (dev) `alg_wc_wholesale_pricing_discount_type` option + `alg_wc_wholesale_pricing_get_discount_type` filter?
	 * @todo    (dev) add all applicable atts from `product_wholesale_pricing_table()`, e.g., `table_heading_type` etc.
	 */
	function wholesale_pricing_table( $atts ) {

		// Shortcode atts
		$atts = shortcode_atts( array(
			'heading_format'        => sprintf(
				/* Translators: %s: Level min quantity placeholder. */
				__( 'from %s pcs.', 'wholesale-pricing-woocommerce' ),
				'%level_min_qty%'
			),
			'before_level_max_qty'  => '-',
			'last_level_max_qty'    => '+',
			'hide_if_zero_quantity' => 'no',
			'table_format'          => 'horizontal',
			'qty_thousand_sep'      => '',
			'before'                => '',
			'after'                 => '',
		), $atts, 'alg_wc_wholesale_pricing_table' );

		// Get levels data
		$price_levels = $this->get_core()->get_levels_data( 0, 'all', 'asc' );

		// Form table data
		$data_qty       = array();
		$data_discount  = array();
		$columns_styles = array();
		$i              = -1;
		foreach ( $price_levels as $price_level ) {

			$i++;

			if ( 0 == $price_level['quantity'] && 'yes' === $atts['hide_if_zero_quantity'] ) {
				continue;
			}

			// Quantity row
			$level_max_qty = ( isset( $price_levels[ $i + 1 ]['quantity'] ) ) ?
				$atts['before_level_max_qty'] . ( $price_levels[ $i + 1 ]['quantity'] - 1 ) : $atts['last_level_max_qty'];
			$placeholders  = array(
				'%level_min_qty%' => $this->format_qty( $price_level['quantity'], $atts ),
				'%level_max_qty%' => $this->format_qty( $level_max_qty, $atts ),
			);
			$data_qty[]    = str_replace( array_keys( $placeholders ), $placeholders, $atts['heading_format'] );

			// Discount row
			$data_discount[] = $this->maybe_fix_fee_sign(
				'-' . (
					'fixed' === get_option( 'alg_wc_wholesale_pricing_discount_type', 'percent' ) ?
					wc_price( $price_level['discount'] ) :
					$price_level['discount'] . '%'
				),
				$price_level['discount']
			);

			// Column style
			$columns_styles[] = 'text-align: center;';

		}
		$table_rows = array( $data_qty, $data_discount );

		// Maybe switch rows and columns
		if ( 'vertical' === $atts['table_format'] ) {
			$table_rows_modified = array();
			foreach ( $table_rows as $row_number => $table_row ) {
				foreach ( $table_row as $column_number => $cell ) {
					$table_rows_modified[ $column_number ][ $row_number ] = $cell;
				}
			}
			$table_rows = $table_rows_modified;
		}

		// Get table HTML
		if ( ! empty( $table_rows ) ) {
			return (
				wp_kses_post( $atts['before'] ) .
				wp_kses(
					$this->get_table_html(
						$table_rows,
							array(
							'table_class'        => 'alg_wc_ppq_table alg_wc_wholesale_pricing_table',
							'columns_styles'     => $columns_styles,
							'table_heading_type' => $atts['table_format'],
						)
					),
					$this->get_allowed_shortcodes_html()
				) .
				wp_kses_post( $atts['after'] )
			);
		} else {
			return '';
		}

	}

	/**
	 * product_wholesale_pricing_table.
	 *
	 * @version 4.1.0
	 * @since   1.0.0
	 *
	 * @todo    (dev) `use_variation`
	 * @todo    (dev) `shortcode_atts`: `alg_wc_product_wholesale_pricing_table` to `alg_wc_product_ppq_table`?
	 * @todo    (dev) `apply_filters`: `alg_wc_product_wholesale_pricing_table_heading_format` to `alg_wc_product_ppq_table_heading_format`?
	 * @todo    (dev) check if price `is_numeric()`?
	 * @todo    (dev) `extra_column_before`, `extra_column_after`
	 * @todo    (dev) `columns_styles`: different styles for different elements, i.e., `explode( '|', $atts['columns_styles'] )`
	 * @todo    (dev) "add to cart" (min qty) link/button
	 * @todo    (dev) variations (when `product_id` is not set in atts) (same in `product_wholesale_pricing_data()`)
	 * @todo    (dev) new atts: `html_before_rows` and `html_after_rows`
	 */
	function product_wholesale_pricing_table( $atts ) {

		// Shortcode atts
		$atts = shortcode_atts( array(
			'product_id'                     => 0,
			'heading_format'                 => sprintf(
				/* Translators: %s: Level min quantity placeholder. */
				__( 'from %s pcs.', 'wholesale-pricing-woocommerce' ),
				'%level_min_qty%'
			),
			'heading_format_singular'        => '',
			'before_level_max_qty'           => '-',
			'last_level_max_qty'             => '+',
			'hide_if_zero_quantity'          => 'no',
			'hide_if_insufficient_quantity'  => 'no',
			'table_format'                   => 'horizontal',
			'qty_thousand_sep'               => '',
			'hide_currency'                  => 'no',
			'add_price_row'                  => 'yes',
			'price_row_format'               => '<del>%old_price_single%</del> %new_price_single%',
			'add_total_min_qty_price_row'    => 'no',
			'total_min_qty_price_row_format' => '<del>%old_price_total%</del> %new_price_total%',
			'add_percent_row'                => 'no',
			'add_percent_row_rounded'        => 'no',
			'percent_row_format'             => '-%level_discount_percent%%',
			'percent_row_format_rounded'     => '-%level_discount_percent_rounded%%',
			'add_discount_row'               => 'no',
			'discount_row_format'            => '-%level_discount_amount_price%',
			'table_heading_type'             => '',
			'extra_row_before'               => '',
			'extra_row_after'                => '',
			'columns_styles'                 => 'text-align: center;',
			'table_class'                    => '',
			'table_style'                    => '',
			'before'                         => '',
			'after'                          => '',
			'hide_table_if_guest'            => 'no',
			'hide_table_for_user_roles'      => '',
			'show_table_for_user_roles'      => '',
			'hide_table_if_out_of_stock'     => 'no',
		), $atts, 'alg_wc_product_wholesale_pricing_table' );

		// Hide table for guests
		if ( 'yes' === $atts['hide_table_if_guest'] && ! is_user_logged_in() ) {
			return '';
		}

		// Hide table by user roles
		if ( '' !== $atts['hide_table_for_user_roles'] || '' !== $atts['show_table_for_user_roles'] ) {
			if ( ! is_user_logged_in() ) {
				$user_roles = array( 'guest' );
			} else {
				$user       = wp_get_current_user();
				$user_roles = $user->roles;
			}
			if ( '' !== $atts['hide_table_for_user_roles'] ) {
				$intersect = array_intersect( $user_roles, array_map( 'trim', explode( ',', $atts['hide_table_for_user_roles'] ) ) );
				if ( ! empty( $intersect ) ) {
					return '';
				}
			}
			if ( '' !== $atts['show_table_for_user_roles'] ) {
				$intersect = array_intersect( $user_roles, array_map( 'trim', explode( ',', $atts['show_table_for_user_roles'] ) ) );
				if ( empty( $intersect ) ) {
					return '';
				}
			}
		}

		// General
		$product    = ( 0 != $atts['product_id'] ? wc_get_product( $atts['product_id'] ) : wc_get_product() );
		$product_id = $this->get_core()->get_product_id( $product );
		if (
			! $product_id ||
			! $this->get_core()->is_enabled( $product_id ) ||
			! $this->get_core()->is_applicable( $product )
		) {
			return '';
		}

		// Hide table if is out-of-stock
		if ( 'yes' === $atts['hide_table_if_out_of_stock'] && ! $product->is_in_stock() ) {
			return '';
		}

		// Get levels data
		$price_levels = $this->get_core()->get_levels_data( $product_id, false, 'asc' );

		// Form table data
		$data_qty                      = array();
		$data_price                    = array();
		$data_total_min_qty_price      = array();
		$data_discount_percent         = array();
		$data_discount_percent_rounded = array();
		$data_discount_amount          = array();
		$columns_styles                = array();
		$shown_levels                  = array();
		$i = -1;
		foreach ( $price_levels as $price_level ) {
			$i++;

			// Hide if zero quantity
			if (
				'yes' === $atts['hide_if_zero_quantity'] &&
				0 == $price_level['quantity']
			) {
				continue;
			}

			// Hide if insufficient quantity
			if (
				'yes' === $atts['hide_if_insufficient_quantity'] &&
				$product->get_manage_stock() &&
				$product->get_stock_quantity() < $price_level['quantity']
			) {
				continue;
			}

			$shown_levels[] = $price_level['quantity'];

			// Discount type
			$discount_type = $this->get_core()->get_discount_type( $product_id, $price_level['quantity'] );

			// Original price
			$original_price = $product->get_price();

			// Discount amount
			$discount_amount = ( 'fixed' === $discount_type ?
				$this->get_core()->maybe_convert_currency( $price_level['discount'], $discount_type ) :
				( ! empty( $original_price ) ?
					( $original_price - alg_wc_wholesale_pricing()->core->get_wholesale_price( $original_price, $price_level['quantity'], $product_id ) ) :
					0
				)
			);

			// Discount percent (and rounded percent)
			$discount_percent = ( 'percent' === $discount_type ?
				$price_level['discount'] :
				( ! empty( $original_price ) ?
					round( ( $discount_amount / $original_price * 100 ), 2 ) :
					0
				)
			);
			$discount_percent_rounded = round( ( 'percent' === $discount_type ?
				$price_level['discount'] :
				( ! empty( $original_price ) ?
					( $discount_amount / $original_price * 100 ) :
					0
				)
			) );

			// Quantity row & Placeholders
			$level_max_qty = ( isset( $price_levels[ $i + 1 ]['quantity'] ) ) ?
				$atts['before_level_max_qty'] . ( $price_levels[ $i + 1 ]['quantity'] - 1 ) : $atts['last_level_max_qty'];
			$placeholders  = apply_filters( 'alg_wc_product_ppq_table_placeholders', array(
				'%level_min_qty%'                  => $this->format_qty( $price_level['quantity'], $atts ),
				'%level_max_qty%'                  => $this->format_qty( $level_max_qty, $atts ),
				'%level_discount%'                 => $this->get_core()->maybe_convert_currency( $price_level['discount'], $discount_type ),
				'%level_discount_amount%'          => $discount_amount,
				'%level_discount_amount_price%'    => wc_price( $discount_amount ),
				'%level_discount_percent%'         => $discount_percent,
				'%level_discount_percent_rounded%' => $discount_percent_rounded,
			), $this, $price_level, $atts );
			$heading_format = ( '' !== $atts['heading_format_singular'] && 1 == $price_level['quantity'] ? $atts['heading_format_singular'] : $atts['heading_format'] );
			$heading_format = apply_filters( 'alg_wc_product_wholesale_pricing_table_heading_format', $heading_format, ( $i + 1 ), $product_id, $price_level );
			$data_qty[] = str_replace( array_keys( $placeholders ), $placeholders, $heading_format );

			// Price row
			if ( 'yes' === $atts['add_price_row'] ) {
				$data_price[] = $this->get_product_price( $product,
					$discount_type, $price_level['discount'], $atts['hide_currency'], str_replace( array_keys( $placeholders ), $placeholders, $atts['price_row_format'] ) );
			}

			// Total min qty price row
			if ( 'yes' === $atts['add_total_min_qty_price_row'] ) {
				$data_total_min_qty_price[] = $this->get_product_price( $product,
					$discount_type, $price_level['discount'], $atts['hide_currency'], $atts['total_min_qty_price_row_format'], $price_level['quantity'] );
			}

			// Percent rows
			if ( 'yes' === $atts['add_percent_row'] ) {
				$data_discount_percent[] = $this->maybe_fix_fee_sign( str_replace( array_keys( $placeholders ), $placeholders, $atts['percent_row_format'] ), $discount_percent );
			}
			if ( 'yes' === $atts['add_percent_row_rounded'] ) {
				$data_discount_percent_rounded[] = $this->maybe_fix_fee_sign( str_replace( array_keys( $placeholders ), $placeholders, $atts['percent_row_format_rounded'] ), $discount_percent );
			}

			// Discount row
			if ( 'yes' === $atts['add_discount_row'] ) {
				$data_discount_amount[] = $this->maybe_fix_fee_sign( str_replace( array_keys( $placeholders ), $placeholders, $atts['discount_row_format'] ), $discount_amount );
			}

			// Column style
			$columns_styles[] = $atts['columns_styles'];

		}

		// Table rows
		$table_rows = array( $data_qty );
		if ( 'yes' === $atts['add_price_row'] ) {
			$table_rows[] = $data_price;
		}
		if ( 'yes' === $atts['add_total_min_qty_price_row'] ) {
			$table_rows[] = $data_total_min_qty_price;
		}
		if ( 'yes' === $atts['add_percent_row'] ) {
			$table_rows[] = $data_discount_percent;
		}
		if ( 'yes' === $atts['add_percent_row_rounded'] ) {
			$table_rows[] = $data_discount_percent_rounded;
		}
		if ( 'yes' === $atts['add_discount_row'] ) {
			$table_rows[] = $data_discount_amount;
		}

		// Maybe switch rows and columns
		if ( 'vertical' === $atts['table_format'] ) {
			$table_rows_modified = array();
			foreach ( $table_rows as $row_number => $table_row ) {
				foreach ( $table_row as $column_number => $cell ) {
					$table_rows_modified[ $column_number ][ $row_number ] = $cell;
				}
			}
			$table_rows = $table_rows_modified;
		}

		// Extra rows
		if ( '' !== $atts['extra_row_before'] ) {
			$row        = explode( '|', $atts['extra_row_before'] );
			$table_rows = array_merge( array( $row ), $table_rows );
		}
		if ( '' !== $atts['extra_row_after'] ) {
			$row        = explode( '|', $atts['extra_row_after'] );
			$table_rows = array_merge( $table_rows, array( $row ) );
		}

		// Filter table rows
		$table_rows = apply_filters( 'alg_wc_product_ppq_table_rows', $table_rows, $this, $product );

		// Get table HTML
		if ( ! empty( $table_rows ) ) {
			return (
				wp_kses_post( $atts['before'] ) .
				wp_kses(
					$this->get_table_html(
						$table_rows,
						array(
							'table_class'        => implode(
								' ',
								array(
									'alg_wc_product_ppq_table alg_wc_product_wholesale_pricing_table',
									( 0 != $atts['product_id'] ? 'alg_wc_whpr_with_product_id' : 'alg_wc_whpr_no_product_id' ),
									$atts['table_class']
								)
							),
							'table_style'        => $atts['table_style'],
							'columns_styles'     => $columns_styles,
							'table_heading_type' => (
								'' !== $atts['table_heading_type'] ?
								$atts['table_heading_type'] :
								$atts['table_format']
							),
							'table_attributes'   => apply_filters( 'alg_wc_product_ppq_table_attributes', array(), $shown_levels, $atts, $product ),
						)
					),
					$this->get_allowed_shortcodes_html()
				) .
				wp_kses_post( $atts['after'] )
			);
		} else {
			return '';
		}

	}

	/**
	 * wholesale_pricing_data (global only).
	 *
	 * @version 4.1.0
	 * @since   1.1.2
	 *
	 * @todo    (dev) `shortcode_atts`: `alg_wc_wholesale_pricing_data` to `alg_wc_ppq_data`?
	 */
	function wholesale_pricing_data( $atts ) {

		$atts = shortcode_atts( array(
			'field'     => 'discount', // or 'quantity'
			'level_num' => 'last',     // or actual level num
			'before'    => '',
			'after'     => '',
		), $atts, 'alg_wc_wholesale_pricing_data' );

		$price_levels = $this->get_core()->get_levels_data( 0, 'all', 'asc' );
		$level_num    = ( 'last' === $atts['level_num'] ? count( $price_levels ) : $atts['level_num'] ) - 1;

		return (
			isset( $price_levels[ $level_num ][ $atts['field'] ] ) ?
			(
				wp_kses_post( $atts['before'] ) .
				wp_kses(
					$price_levels[ $level_num ][ $atts['field'] ],
					$this->get_allowed_shortcodes_html()
				) .
				wp_kses_post( $atts['after'] )
			) :
			''
		);

	}

	/**
	 * product_wholesale_pricing_data.
	 *
	 * @version 4.1.0
	 * @since   1.1.2
	 *
	 * @todo    (dev) `shortcode_atts`: `alg_wc_product_wholesale_pricing_data` to `alg_wc_product_ppq_data`?
	 * @todo    (dev) `price_for_qty`? (now can be done with `price_format="<del>%old_price_total%</del> %new_price_total%"`)
	 */
	function product_wholesale_pricing_data( $atts ) {

		// Atts
		$atts = shortcode_atts( array(
			'product_id'            => 0,
			'price_format'          => '<del>%old_price_single%</del> %new_price_single%',
			'field'                 => 'price', // or 'discount' or 'quantity'
			'level_num'             => 'last',  // or actual level num
			'hide_currency'         => 'no',
			'before'                => '',
			'after'                 => '',
			'use_variation'         => 'no',
			'variation_type'        => 'first',
		), $atts, 'alg_wc_product_wholesale_pricing_data' );

		// Get product
		if (
			! ( $product    = ( 0 != $atts['product_id'] ? wc_get_product( $atts['product_id'] ) : wc_get_product() ) ) ||
			! ( $product_id = $this->get_core()->get_product_id( $product ) )
		) {
			return '';
		}

		// If not enabled, try variation
		if ( ! $this->get_core()->is_enabled( $product_id ) && 'yes' === $atts['use_variation'] && $product->is_type( 'variable' ) ) {
			$is_variation_found = false;

			if ( in_array( $atts['variation_type'], array( 'min', 'max' ) ) ) {

				// 'min', 'max'
				$prices = $product->get_variation_prices();
				while ( ! empty( $prices['price'] ) ) {
					$child_id = ( 'min' === $atts['variation_type'] ? key( $prices['price'] ) : array_key_last( $prices['price'] ) );
					if ( $this->get_core()->is_enabled( $child_id ) ) {
						$product_id         = $child_id;
						$product            = wc_get_product( $child_id );
						$is_variation_found = true;
						break;
					} else {
						unset( $prices['price'][ $child_id ] );
					}
				}

			} else {

				// 'first'
				foreach ( $product->get_children() as $child_id ) {
					if ( $this->get_core()->is_enabled( $child_id ) ) {
						$product_id         = $child_id;
						$product            = wc_get_product( $child_id );
						$is_variation_found = true;
						break;
					}
				}

			}

			if ( ! $is_variation_found ) {
				return '';
			}
		}

		if ( ! $this->get_core()->is_applicable( $product ) ) {
			return '';
		}

		// Data
		$price_levels = $this->get_core()->get_levels_data( $product_id, false, 'asc' );
		$level_num    = ( 'last' === $atts['level_num'] ? count( $price_levels ) : $atts['level_num'] ) - 1;
		if ( isset( $price_levels[ $level_num ] ) ) {
			switch ( $atts['field'] ) {

				case 'quantity':
				case 'discount':
					return (
						isset( $price_levels[ $level_num ][ $atts['field'] ] ) ?
						(
							wp_kses_post( $atts['before'] ) .
							wp_kses(
								$price_levels[ $level_num ][ $atts['field'] ],
								$this->get_allowed_shortcodes_html()
							) .
							wp_kses_post( $atts['after'] )
						) :
						''
					);

				default: // 'price':
					$qty   = ( isset( $price_levels[ $level_num ]['quantity'] ) ? $price_levels[ $level_num ]['quantity'] : 1 );
					$type  = $this->get_core()->get_discount_type( $product_id, $qty );
					$price = $this->get_product_price( $product, $type, $price_levels[ $level_num ]['discount'], $atts['hide_currency'], $atts['price_format'], $qty );
					return (
						wp_kses_post( $atts['before'] ) .
						wp_kses(
							$price,
							$this->get_allowed_shortcodes_html()
						) .
						wp_kses_post( $atts['after'] )
					);

			}
		} else {
			return '';
		}

	}

	/**
	 * get_product_price.
	 *
	 * @version 3.7.0
	 * @since   1.1.2
	 *
	 * @todo    (fix) Variable: per variation enabled
	 */
	function get_product_price( $product, $discount_type, $discount, $hide_currency, $price_format, $qty = 1 ) {

		if ( ! $product->get_price() ) {
			return '';
		}

		$discount = $this->get_core()->maybe_convert_currency( $discount, $discount_type );

		foreach ( array( '', '_incl_tax', '_excl_tax' ) as $tax_display ) {

			$price_func           = ( '' === $tax_display ? 'wc_get_price_to_display' : ( '_incl_tax' === $tax_display ? 'wc_get_price_including_tax' : 'wc_get_price_excluding_tax' ) );
			$do_hide_currency     = ( 'yes' === $hide_currency );
			$price                = '';
			$price_original       = '';
			$price_total          = '';
			$price_total_original = '';

			if ( $product->is_type( 'variable' ) ) {

				// Variable
				$prices       = $product->get_variation_prices( false );
				$min_key      = key( $prices['price'] );
				end( $prices['price'] );
				$max_key      = key( $prices['price'] );
				$min_product  = wc_get_product( $min_key );
				$max_product  = wc_get_product( $max_key );
				$min          = ( $min_product ? $price_func( $min_product ) : false );
				$max          = ( $max_product ? $price_func( $max_product ) : false );
				$min_original = $min;
				$max_original = $max;
				$min          = ( $min_product ? $price_func( $min_product, array( 'price' => $this->get_level_price( $min_product, $discount, $discount_type ) ) ) : false );
				$max          = ( $max_product ? $price_func( $max_product, array( 'price' => $this->get_level_price( $max_product, $discount, $discount_type ) ) ) : false );
				$price                = $this->format_price_range( $min,                 $max,                 $do_hide_currency );
				$price_original       = $this->format_price_range( $min_original,        $max_original,        $do_hide_currency );
				$price_total          = $this->format_price_range( $min          * $qty, $max          * $qty, $do_hide_currency );
				$price_total_original = $this->format_price_range( $min_original * $qty, $max_original * $qty, $do_hide_currency );

			} else {

				// Simple etc.
				$_price          = $price_func( $product );
				$_price_original = $_price;
				$_price          = $price_func( $product, array( 'price' => $this->get_level_price( $product, $discount, $discount_type ) ) );
				$price                = $this->format_price( $_price,                 $do_hide_currency );
				$price_original       = $this->format_price( $_price_original,        $do_hide_currency );
				$price_total          = $this->format_price( $_price          * $qty, $do_hide_currency );
				$price_total_original = $this->format_price( $_price_original * $qty, $do_hide_currency );

			}

			// Placeholders
			$placeholders = array(
				'%old_price'        . $tax_display . '%' => $price_original,       // deprecated
				'%old_price_single' . $tax_display . '%' => $price_original,
				'%price'            . $tax_display . '%' => $price,                // deprecated
				'%new_price_single' . $tax_display . '%' => $price,
				'%old_price_total'  . $tax_display . '%' => $price_total_original,
				'%new_price_total'  . $tax_display . '%' => $price_total,
			);

			$price_format = str_replace( array_keys( $placeholders ), $placeholders, $price_format );

		}

		return $price_format;

	}

	/**
	 * format_qty.
	 *
	 * @version 3.3.1
	 * @since   3.3.0
	 */
	function format_qty( $qty, $atts ) {
		return (
			'' != $atts['qty_thousand_sep'] && is_numeric( $qty ) ?
			number_format( floatval( $qty ), 0, '.', $atts['qty_thousand_sep'] ) :
			$qty
		);
	}

	/**
	 * get_level_price.
	 *
	 * Same price as in the cart, i.e., with the same rounding.
	 *
	 * @version 4.2.0
	 * @since   4.2.0
	 */
	function get_level_price( $product, $discount, $discount_type ) {
		$price = $product->get_price();
		return $this->get_core()->get_rounded_price(
			$this->get_core()->get_level_price(
				$price,
				$discount,
				( in_array( $discount_type, array( 'price_directly', 'fixed' ), true ) ? $discount_type : 'percent' )
			),
			$price
		);
	}

	/**
	 * maybe_fix_fee_sign.
	 *
	 * A negative discount is a fee: "+5%" instead of "--5%".
	 *
	 * @version 4.2.0
	 * @since   4.2.0
	 */
	function maybe_fix_fee_sign( $html, $discount ) {
		return ( $discount < 0 ? preg_replace( '/^-((?:\s|<[^>]*>)*)-/', '+$1', $html ) : $html );
	}

	/**
	 * format_price.
	 *
	 * @version 2.2.0
	 * @since   2.2.0
	 */
	function format_price( $price, $do_hide_currency ) {
		return ( $do_hide_currency ? round( (float) $price, wc_get_price_decimals() ) : wc_price( $price ) );
	}

	/**
	 * format_price_range.
	 *
	 * @version 2.2.0
	 * @since   2.2.0
	 */
	function format_price_range( $min, $max, $do_hide_currency ) {
		return (
			$min != $max ?
			sprintf(
				'%s-%s',
				$this->format_price( $min, $do_hide_currency ),
				$this->format_price( $max, $do_hide_currency )
			) :
			$this->format_price( $min, $do_hide_currency )
		);
	}

	/**
	 * get_table_html.
	 *
	 * @version 4.0.4
	 * @since   1.0.0
	 */
	function get_table_html( $data, $args = array() ) {

		$args = array_merge( array(
			'table_class'        => '',
			'table_style'        => '',
			'row_styles'         => '',
			'table_heading_type' => 'horizontal',
			'columns_classes'    => array(),
			'columns_styles'     => array(),
			'table_attributes'   => array(),
		), $args );

		$table_attributes = '';
		foreach ( $args['table_attributes'] as $name => $value ) {
			$table_attributes .= ' ' . esc_attr( $name ) . '="' . esc_attr( $value ) . '"';
		}

		$args['table_class'] = (
			'' == $args['table_class'] ?
			'' :
			' class="' . esc_attr( $args['table_class'] ) . '"'
		);
		$args['table_style'] = (
			'' == $args['table_style'] ?
			'' :
			' style="' . esc_attr( $args['table_style'] ) . '"'
		);
		$args['row_styles']  = (
			'' == $args['row_styles'] ?
			'' :
			' style="' . esc_attr( $args['row_styles'] ) . '"'
		);

		$rows = '';

		foreach( $data as $row_number => $row ) {

			$columns = '';

			foreach( $row as $column_number => $value ) {

				$th_or_td     = (
					(
						( 0 === $row_number    && 'horizontal' === $args['table_heading_type'] ) ||
						( 0 === $column_number && 'vertical'   === $args['table_heading_type'] )
					) ?
					'th' :
					'td'
				);
				$column_class = (
					(
						! empty( $args['columns_classes'] ) &&
						isset( $args['columns_classes'][ $column_number ] )
					) ?
					' class="' . $args['columns_classes'][ $column_number ] . '"' :
					''
				);
				$column_style = (
					(
						! empty( $args['columns_styles'] ) &&
						isset( $args['columns_styles'][ $column_number ] )
					) ?
					' style="' . $args['columns_styles'][ $column_number ] . '"' :
					''
				);

				$columns .= '<' . $th_or_td . $column_class . $column_style . '>';
				$columns .= $value;
				$columns .= '</' . $th_or_td . '>';

			}

			if ( ! empty( $columns ) ) {
				$rows .= '<tr' . $args['row_styles'] . '>' . $columns . '</tr>';
			}

		}

		return (
			! empty( $rows ) ?
			(
				'<table' . $args['table_class'] . $args['table_style'] . $table_attributes . '>' .
					'<tbody>' .
						$rows .
					'</tbody>' .
				'</table>'
			) :
			''
		);

	}

}

endif;

return new Alg_WC_Wholesale_Pricing_Shortcodes();
