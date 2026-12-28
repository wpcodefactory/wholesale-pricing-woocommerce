<?php
/**
 * Product Price by Quantity for WooCommerce - Per Item Settings
 *
 * @version 4.1.0
 * @since   2.0.0
 *
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Wholesale_Pricing_Settings_Per_Item' ) ) :

class Alg_WC_Wholesale_Pricing_Settings_Per_Item {

	/**
	 * posted_data.
	 *
	 * The form that is being saved.
	 *
	 * @version 4.2.0
	 * @since   4.2.0
	 */
	public $posted_data = array();

	/**
	 * Constructor.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	function __construct() {
		return true;
	}

	/**
	 * get_allowed_settings_html.
	 *
	 * @version 4.1.0
	 * @since   4.1.0
	 */
	function get_allowed_settings_html() {
		$allowed_html = array_merge(

			wp_kses_allowed_html( 'post' ),

			array(

				'input' => array(
					'type'        => true,
					'id'          => true,
					'name'        => true,
					'style'       => true,
					'class'       => true,
					'value'       => true,
					'min'         => true,
					'max'         => true,
					'step'        => true,
					'placeholder' => true,
					'disabled'    => true,
				),

				'select' => array(
					'id'    => true,
					'name'  => true,
					'style' => true,
				),

				'option' => array(
					'value'    => true,
					'selected' => true,
				),

				'bdi' => array(),

			)

		);

		$allowed_html['a']['onclick'] = true;

		$allowed_html['span']['tabindex']  = true;
		$allowed_html['span']['translate'] = true;

		return $allowed_html;
	}

	/**
	 * get_levels_number.
	 *
	 * On save: number of levels in the form, i.e., including the new ones.
	 *
	 * @version 4.2.0
	 * @since   4.2.0
	 */
	function get_levels_number( $term_or_product, $term_or_product_id, $role = '' ) {
		$key    = 'alg_wc_wholesale_pricing_levels_number' . ( '' !== $role ? '_' . $role : '' );
		$posted = Alg_WC_Wholesale_Pricing_Levels_Table::get_posted_number(
			( 'product' === $term_or_product ? $key . '_' . $term_or_product_id : '_' . $key ),
			$this->posted_data
		);
		if ( false !== $posted ) {
			return $posted;
		}
		return ( 'product' === $term_or_product ?
			get_post_meta( $term_or_product_id, '_' . $key, true ) :
			get_term_meta( $term_or_product_id, '_' . $key, true )
		);
	}

	/**
	 * is_formula_allowed.
	 *
	 * Formulas run shortcodes, so vendors can only save numbers.
	 *
	 * @version 4.2.0
	 * @since   4.2.0
	 */
	function is_formula_allowed() {
		return (
			'yes' === get_option( 'alg_wc_wholesale_pricing_process_formula', 'no' ) &&
			current_user_can( 'manage_woocommerce' )
		);
	}

	/**
	 * get_value_to_save.
	 *
	 * @version 4.2.0
	 * @since   4.2.0
	 *
	 * @return  string|int|null `null` - do not change the saved value.
	 */
	function get_value_to_save( $option, $name, $data, $current_value ) {
		$is_level = isset( $option['level'] );
		if ( ! isset( $data[ $name ] ) ) {
			return ( $is_level || 'day' === $option['type'] ? null : $option['default'] );
		}
		$value = sanitize_text_field( wp_unslash( $data[ $name ] ) );
		if ( 'day' === $option['type'] && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ) {
			return '';
		}
		if ( $is_level && '' !== $value && ! is_numeric( $value ) && ! $this->is_formula_allowed() ) {
			return null;
		}
		if ( $is_level && '' === $value && '' !== (string) $current_value && ! is_numeric( $current_value ) && ! $this->is_formula_allowed() ) {
			return null; // A number field cannot show a formula
		}
		return $value;
	}

	/**
	 * get_levels_table_args.
	 *
	 * @version 4.2.0
	 * @since   4.2.0
	 *
	 * @see     Alg_WC_Wholesale_Pricing_Levels_Table::render()
	 */
	function get_levels_table_args( $term_or_product, $term_or_product_id, $role = '' ) {
		$is_product = ( 'product' === $term_or_product );
		$prefix     = ( $is_product ? '' : '_' );
		$suffix     = ( $is_product ? '_' . $term_or_product_id : '' );
		$role_part  = ( '' !== $role ? $role . '_' : '' );
		$product    = ( $is_product ? wc_get_product( $term_or_product_id ) : false );
		$price      = ( $product ? $product->get_price() : 100 );
		$get_meta   = ( $is_product ? 'get_post_meta' : 'get_term_meta' );
		$rows       = array();
		$number     = $this->get_levels_number( $term_or_product, $term_or_product_id, $role );
		for ( $i = 1; $i <= $number; $i++ ) {
			$rows[] = array(
				'quantity' => $get_meta( $term_or_product_id, '_alg_wc_wholesale_pricing_level_min_qty_' . $role_part . $i, true ),
				'discount' => $get_meta( $term_or_product_id, '_alg_wc_wholesale_pricing_level_discount_' . $role_part . $i, true ),
			);
		}
		return array(
			'number_id'     => $prefix . 'alg_wc_wholesale_pricing_levels_number' . ( '' !== $role ? '_' . $role : '' ) . $suffix,
			'qty_name'      => $prefix . 'alg_wc_wholesale_pricing_level_min_qty_' . $role_part . '{i}' . $suffix,
			'discount_name' => $prefix . 'alg_wc_wholesale_pricing_level_discount_' . $role_part . '{i}' . $suffix,
			'rows'          => $rows,
			'type_id'       => $prefix . 'alg_wc_wholesale_pricing_discount_type' . $suffix,
			'price'         => $price,
			'is_example'    => ! $is_product,
			'is_text'       => $this->is_formula_allowed(),
		);
	}

	/**
	 * get_options.
	 *
	 * @version 3.5.0
	 * @since   2.0.0
	 *
	 * @todo    (dev) use `get_total_levels()` etc. instead of `get_post_meta()` / `get_term_meta()`
	 */
	function get_options( $term_or_product, $term_or_product_id ) {
		$discount_type_options = array(
			'percent'        => __( 'Percent', 'wholesale-pricing-woocommerce' ),
			'fixed'          => __( 'Fixed', 'wholesale-pricing-woocommerce' ),
			'price_directly' => __( 'Price directly', 'wholesale-pricing-woocommerce' ),
		);
		$levels_number_tooltip = ( 'product' === $term_or_product ?
			__( 'UPDATE product after you change this option - new settings fields will be displayed.', 'wholesale-pricing-woocommerce' ) :
			'<input type="submit" class="button button-primary" value="' . __( 'Update', 'wholesale-pricing-woocommerce' ) . '">' );
		$options = array();
		$options = array_merge( $options, array(
			array(
				'name'              => ( 'product' === $term_or_product ? 'alg_wc_wholesale_pricing_per_' . $term_or_product . '_enabled' . '_' . $term_or_product_id : '' ),
				'meta_name'         => '_' . 'alg_wc_wholesale_pricing_per_' . $term_or_product . '_enabled',
				'default'           => 'no',
				'type'              => 'select',
				'options'           => array(
					'yes' => __( 'Yes', 'wholesale-pricing-woocommerce' ),
					'no'  => __( 'No', 'wholesale-pricing-woocommerce' ),
				),
				'title'             => __( 'Enable', 'wholesale-pricing-woocommerce' ),
				'product_id'        => ( 'product' === $term_or_product ? $term_or_product_id : '' ),
			),
			array(
				'name'              => ( 'product' === $term_or_product ? 'alg_wc_wholesale_pricing_discount_type' . '_' . $term_or_product_id : '' ),
				'meta_name'         => '_' . 'alg_wc_wholesale_pricing_discount_type',
				'default'           => 'percent',
				'type'              => 'select',
				'options'           => $discount_type_options,
				'title'             => __( 'Discount type', 'wholesale-pricing-woocommerce' ),
				'product_id'        => ( 'product' === $term_or_product ? $term_or_product_id : '' ),
			),
			array(
				'name'              => ( 'product' === $term_or_product ? 'alg_wc_wholesale_pricing_levels_number' . '_' . $term_or_product_id : '' ),
				'meta_name'         => '_' . 'alg_wc_wholesale_pricing_levels_number',
				'levels_role'       => '',
				'default'           => 0,
				'type'              => 'number',
				'title'             => __( 'Number of levels', 'wholesale-pricing-woocommerce' ),
				'tooltip'           => $levels_number_tooltip,
				'custom_attributes' => 'min="0" max="100"',
				'product_id'        => ( 'product' === $term_or_product ? $term_or_product_id : '' ),
			),
		) );
		// Levels
		$discount_type          = ( 'product' === $term_or_product ?
			get_post_meta( $term_or_product_id, '_' . 'alg_wc_wholesale_pricing_discount_type', true ) :
			get_term_meta( $term_or_product_id, '_' . 'alg_wc_wholesale_pricing_discount_type', true ) );
		$level_title_desc       = ( 'price_directly' === $discount_type ? __( 'Price', 'wholesale-pricing-woocommerce' ) : __( 'Discount', 'wholesale-pricing-woocommerce' ) );
		$level_min_qty_tooltip  = ( 'product' === $term_or_product ?
			__( 'Minimum quantity to apply discount.', 'wholesale-pricing-woocommerce' ) : '' );
		$level_discount_tooltip = ( 'product' === $term_or_product ?
			( 'price_directly' === $discount_type ? '' : __( 'To set fee instead of discount - enter negative number.', 'wholesale-pricing-woocommerce' ) ) : '' );
		$levels_num = $this->get_levels_number( $term_or_product, $term_or_product_id );
		for ( $i = 1; $i <= $levels_num; $i++ ) {
			if ( 'product' === $term_or_product ) {
				$options = array_merge( $options, array(
					array(
						'type'              => 'title',
						'title'             => __( 'Level', 'wholesale-pricing-woocommerce' ) . ' #' . $i,
						'level'             => $i,
					),
				) );
			}
			$options = array_merge( $options, array(
				array(
					'name'              => ( 'product' === $term_or_product ? 'alg_wc_wholesale_pricing_level_min_qty_' . $i . '_' . $term_or_product_id : '' ),
					'meta_name'         => '_' . 'alg_wc_wholesale_pricing_level_min_qty_' . $i,
					'level'             => $i,
					'default'           => 0,
					'type'              => 'number',
					'custom_attributes' => 'min="0"',
					'title'             => ( 'product' === $term_or_product ?
						__( 'Min quantity', 'wholesale-pricing-woocommerce' ) :
						__( 'Level', 'wholesale-pricing-woocommerce' ) . ' #' . $i ),
					'tooltip'           => ( 'product' === $term_or_product ? $level_min_qty_tooltip : __( 'Min quantity', 'wholesale-pricing-woocommerce' ) ),
					'product_id'        => ( 'product' === $term_or_product ? $term_or_product_id : '' ),
				),
				array(
					'name'              => ( 'product' === $term_or_product ? 'alg_wc_wholesale_pricing_level_discount_' . $i . '_' . $term_or_product_id : '' ),
					'meta_name'         => '_' . 'alg_wc_wholesale_pricing_level_discount_' . $i,
					'level'             => $i,
					'default'           => 0,
					'type'              => 'price',
					'title'             => ( 'product' === $term_or_product ? $level_title_desc : '' ),
					'tooltip'           => ( 'product' === $term_or_product ? $level_discount_tooltip : $level_title_desc ),
					'product_id'        => ( 'product' === $term_or_product ? $term_or_product_id : '' ),
				),
			) );
		}
		// User roles
		if ( 'yes' === get_option( 'alg_wc_wholesale_pricing_by_user_role_enabled', 'yes' ) ) {
			$user_roles = get_option( 'alg_wc_wholesale_pricing_by_user_role_roles', array() );
			if ( ! empty( $user_roles ) ) {
				$all_user_roles = alg_wc_wholesale_pricing()->core->get_user_roles_options();
				foreach ( $user_roles as $user_role_key ) {
					$user_role_title = ( isset( $all_user_roles[ $user_role_key ] ) ? $all_user_roles[ $user_role_key ] : $user_role_key );
					$options = array_merge( $options, array(
						array(
							'type'              => 'title',
							'background-color'  => '#dfdfdf',
							'title'             => ( 'product' === $term_or_product ?
								$user_role_title : __( 'Product Price by Quantity', 'wholesale-pricing-woocommerce' ) . ': ' . $user_role_title ),
						),
					) );
					$options = array_merge( $options, array(
						array(
							'name'              => ( 'product' === $term_or_product ? 'alg_wc_wholesale_pricing_levels_number_' . $user_role_key . '_' . $term_or_product_id : '' ),
							'meta_name'         => '_' . 'alg_wc_wholesale_pricing_levels_number_' . $user_role_key,
							'levels_role'       => $user_role_key,
							'default'           => 0,
							'type'              => 'number',
							'title'             => __( 'Number of levels', 'wholesale-pricing-woocommerce' ),
							'tooltip'           => $levels_number_tooltip,
							'custom_attributes' => 'min="0" max="100"',
							'product_id'        => ( 'product' === $term_or_product ? $term_or_product_id : '' ),
						),
					) );
					$levels_num_user_role = $this->get_levels_number( $term_or_product, $term_or_product_id, $user_role_key );
					for ( $i = 1; $i <= $levels_num_user_role; $i++ ) {
						if ( 'product' === $term_or_product ) {
							$options = array_merge( $options, array(
								array(
									'type'              => 'title',
									'title'             => __( 'Level', 'wholesale-pricing-woocommerce' ) . ' #' . $i,
						'level'             => $i,
								),
							) );
						}
						$options = array_merge( $options, array(
							array(
								'name'              => ( 'product' === $term_or_product ? 'alg_wc_wholesale_pricing_level_min_qty_' . $user_role_key . '_' . $i . '_' . $term_or_product_id : '' ),
								'meta_name'         => '_' . 'alg_wc_wholesale_pricing_level_min_qty_' . $user_role_key . '_' . $i,
								'level'             => $i,
								'default'           => 0,
								'type'              => 'number',
								'title'             => ( 'product' === $term_or_product ?
									__( 'Min quantity', 'wholesale-pricing-woocommerce' ) :
									$user_role_title . ': ' . __( 'Level', 'wholesale-pricing-woocommerce' ) . ' #' . $i ),
								'tooltip'           => ( 'product' === $term_or_product ? $level_min_qty_tooltip : __( 'Min quantity', 'wholesale-pricing-woocommerce' ) ),
								'custom_attributes' => 'min="0"',
								'product_id'        => ( 'product' === $term_or_product ? $term_or_product_id : '' ),
							),
							array(
								'name'              => ( 'product' === $term_or_product ? 'alg_wc_wholesale_pricing_level_discount_' . $user_role_key . '_' . $i . '_' . $term_or_product_id : '' ),
								'meta_name'         => '_' . 'alg_wc_wholesale_pricing_level_discount_' . $user_role_key . '_' . $i,
								'level'             => $i,
								'default'           => 0,
								'type'              => 'price',
								'title'             => ( 'product' === $term_or_product ? $level_title_desc : '' ),
								'tooltip'           => ( 'product' === $term_or_product ? $level_discount_tooltip : $level_title_desc ),
								'product_id'        => ( 'product' === $term_or_product ? $term_or_product_id : '' ),
							),
						) );
					}
				}
			}
		}
		if ( $this->is_formula_allowed() ) {
			foreach ( $options as &$option ) {
				if ( isset( $option['level'], $option['meta_name'] ) ) {
					$option['type'] = 'text';
					unset( $option['custom_attributes'] );
				}
			}
			unset( $option );
		}
		return apply_filters( 'alg_wc_wholesale_pricing_settings_per_item_get_options', $options, $term_or_product, $term_or_product_id );
	}

}

endif;
