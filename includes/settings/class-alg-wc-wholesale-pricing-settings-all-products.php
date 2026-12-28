<?php
/**
 * Product Price by Quantity for WooCommerce - All Products Section Settings
 *
 * @version 4.1.0
 * @since   1.2.0
 *
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Wholesale_Pricing_Settings_All_Products' ) ) :

class Alg_WC_Wholesale_Pricing_Settings_All_Products extends Alg_WC_Wholesale_Pricing_Settings_Section {

	/**
	 * Constructor.
	 *
	 * @version 2.0.0
	 * @since   1.2.0
	 */
	function __construct() {
		$this->id   = 'all_products';
		$this->desc = __( 'All Products', 'wholesale-pricing-woocommerce' );
		parent::__construct();
	}

	/**
	 * get_settings.
	 *
	 * @version 4.1.0
	 * @since   1.2.0
	 *
	 * @todo    (dev) save settings (levels data?) in array, i.e., `alg_wc_wholesale_pricing_level_min_qty[$i]` etc. (and same for "user roles" options, and "per product" and "per term" meta?)
	 * @todo    (dev) add link to "User Roles" section
	 * @todo    (dev) `alg_wc_wholesale_pricing_all_products_enabled`: better description
	 * @todo    (dev) "price directly"
	 */
	function get_settings() {

		// Levels
		$levels_settings = array(
			array(
				'title' => __( 'All Products', 'wholesale-pricing-woocommerce' ),
				'desc'  => sprintf(
					/* Translators: %s: Section title. */
					__( 'You can exclude selected products in "%s" section below.', 'wholesale-pricing-woocommerce' ),
					__( 'Advanced Options', 'wholesale-pricing-woocommerce' )
				),
				'type'  => 'title',
				'id'    => 'alg_wc_wholesale_pricing_level_options',
			),
			array(
				'title'   => __( 'All products', 'wholesale-pricing-woocommerce' ),
				'desc'    => '<strong>' . __( 'Enable', 'wholesale-pricing-woocommerce' ) . '</strong>',
				'id'      => 'alg_wc_wholesale_pricing_all_products_enabled',
				'default' => 'yes',
				'type'    => 'checkbox',
			),
			array(
				'title'   => __( 'Discount type', 'wholesale-pricing-woocommerce' ),
				'id'      => 'alg_wc_wholesale_pricing_discount_type',
				'default' => 'percent',
				'type'    => 'select',
				'class'   => 'chosen_select',
				'options' => array(
					'percent' => __( 'Percent', 'wholesale-pricing-woocommerce' ),
					'fixed'   => __( 'Fixed', 'wholesale-pricing-woocommerce' ),
				),
			),
			array(
				'title'             => __( 'Number of levels', 'wholesale-pricing-woocommerce' ),
				'desc_tip'          => $this->get_save_changes_msg(),
				'id'                => 'alg_wc_wholesale_pricing_levels_number',
				'default'           => 1,
				'type'              => 'number',
				'custom_attributes' => $this->get_levels_num_custom_atts(),
				'alg_wc_wh_pr_levels' => array(
					'qty_name'      => 'alg_wc_wholesale_pricing_level_min_qty_{i}',
					'discount_name' => 'alg_wc_wholesale_pricing_level_discount_{i}',
					'type_id'       => 'alg_wc_wholesale_pricing_discount_type',
				),
			),
		);
		$total_levels = $this->get_total_levels();
		for ( $i = 1; $i <= $total_levels; $i++ ) {
			$levels_settings = array_merge( $levels_settings, $this->get_level_fields( $i ) );
		}
		$levels_settings = array_merge( $levels_settings, array(
			array(
				'title'             => __( 'Start date', 'wholesale-pricing-woocommerce' ),
				'desc'              => __( 'First day of these levels. Leave empty to start now.', 'wholesale-pricing-woocommerce' ) . $this->get_pro_badge(),
				'id'                => 'alg_wc_wholesale_pricing_start_date',
				'default'           => '',
				'type'              => 'date',
				'custom_attributes' => $this->get_pro_atts(),
			),
			array(
				'title'             => __( 'End date', 'wholesale-pricing-woocommerce' ),
				'desc'              => __( 'Last day of these levels. Leave empty for no end.', 'wholesale-pricing-woocommerce' ) . $this->get_pro_badge(),
				'id'                => 'alg_wc_wholesale_pricing_end_date',
				'default'           => '',
				'type'              => 'date',
				'custom_attributes' => $this->get_pro_atts(),
			),
			array(
				'type' => 'sectionend',
				'id'   => 'alg_wc_wholesale_pricing_level_options',
			),
		) );

		// Advanced options
		$products = array();
		foreach ( array( 'include', 'exclude' ) as $include_or_exclude ) {
			$current_products = get_option( 'alg_wc_wholesale_pricing_products_to_' . $include_or_exclude, array() );
			$products[ $include_or_exclude ] = array();
			foreach ( $current_products as $product_id ) {
				$product = wc_get_product( $product_id );
				$products[ $include_or_exclude ][ esc_attr( $product_id ) ] = (
					is_object( $product ) ?
					esc_html( wp_strip_all_tags( $product->get_formatted_name() ) ) :
					sprintf(
						/* Translators: %d: Product ID. */
						esc_html__( 'Product #%d', 'wholesale-pricing-woocommerce' ),
						$product_id
					)
				);
			}
		}
		$advanced_settings = array(
			array(
				'title' => __( 'Advanced Options', 'wholesale-pricing-woocommerce' ),
				'type'  => 'title',
				'id'    => 'alg_wc_wholesale_pricing_advanced_options',
			),
			array(
				'title'             => __( 'Required products', 'wholesale-pricing-woocommerce' ),
				'desc_tip'          => __( 'Ignored if empty.', 'wholesale-pricing-woocommerce' ),
				'id'                => 'alg_wc_wholesale_pricing_products_to_include',
				'default'           => array(),
				'type'              => 'multiselect',
				'class'             => 'wc-product-search',
				'options'           => $products['include'],
				'custom_attributes' => array(
					'data-placeholder' => esc_attr__( 'Search for a product&hellip;', 'wholesale-pricing-woocommerce' ),
					'data-action'      => 'woocommerce_json_search_products_and_variations',
				),
			),
			array(
				'title'             => __( 'Excluded products', 'wholesale-pricing-woocommerce' ),
				'id'                => 'alg_wc_wholesale_pricing_products_to_exclude',
				'default'           => array(),
				'type'              => 'multiselect',
				'class'             => 'wc-product-search',
				'options'           => $products['exclude'],
				'custom_attributes' => array(
					'data-placeholder' => esc_attr__( 'Search for a product&hellip;', 'wholesale-pricing-woocommerce' ),
					'data-action'      => 'woocommerce_json_search_products_and_variations',
				),
			),
			array(
				'type' => 'sectionend',
				'id'   => 'alg_wc_wholesale_pricing_advanced_options',
			),
		);

		return array_merge( $levels_settings, $advanced_settings );
	}

}

endif;

return new Alg_WC_Wholesale_Pricing_Settings_All_Products();
