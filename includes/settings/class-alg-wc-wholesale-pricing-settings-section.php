<?php
/**
 * Product Price by Quantity for WooCommerce - Section Settings
 *
 * @version 3.6.0
 * @since   1.0.0
 *
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Wholesale_Pricing_Settings_Section' ) ) :

class Alg_WC_Wholesale_Pricing_Settings_Section {

	/**
	 * id.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	public $id;

	/**
	 * desc.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	public $desc;

	/**
	 * Constructor.
	 *
	 * @version 1.1.0
	 * @since   1.0.0
	 */
	function __construct() {
		add_filter( 'woocommerce_get_sections_alg_wc_wholesale_pricing',              array( $this, 'settings_section' ) );
		add_filter( 'woocommerce_get_settings_alg_wc_wholesale_pricing_' . $this->id, array( $this, 'get_settings' ), PHP_INT_MAX );
	}

	/**
	 * settings_section.
	 *
	 * @version 1.0.0
	 * @since   1.0.0
	 */
	function settings_section( $sections ) {
		$sections[ $this->id ] = $this->desc;
		return $sections;
	}

	/**
	 * get_save_changes_msg.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	function get_save_changes_msg() {
		return __( '"Save changes" after you change this option - new settings fields will be displayed.', 'wholesale-pricing-woocommerce' );
	}

	/**
	 * get_levels_num_custom_atts.
	 *
	 * @version 3.4.0
	 * @since   2.0.0
	 *
	 * @todo    (dev) `'max' => '100'` (same in "per-item")
	 */
	function get_levels_num_custom_atts() {
		return array( 'step' => '1', 'min' => '0', 'max' => '100' );
	}

	/**
	 * get_pro_badge.
	 *
	 * Empty in the Pro version.
	 *
	 * @version 4.2.0
	 * @since   4.2.0
	 */
	function get_pro_badge() {
		return apply_filters(
			'alg_wc_wholesale_pricing_settings',
			' <a class="alg-wc-wh-pr-pro-badge" target="_blank" href="https://wpfactory.com/item/wholesale-pricing-woocommerce/">' .
				esc_html__( 'Pro', 'wholesale-pricing-woocommerce' ) .
			'</a>'
		);
	}

	/**
	 * get_pro_atts.
	 *
	 * Empty in the Pro version.
	 *
	 * @version 4.2.0
	 * @since   4.2.0
	 */
	function get_pro_atts() {
		return apply_filters( 'alg_wc_wholesale_pricing_settings', array( 'disabled' => 'disabled' ) );
	}

	/**
	 * get_total_levels.
	 *
	 * On save: number of levels in the form, i.e., including the new ones.
	 *
	 * @version 4.2.0
	 * @since   4.2.0
	 */
	function get_total_levels( $role = '' ) {
		$role_addon = ( '' !== $role ? '_' . $role : '' );
		if ( doing_action( 'woocommerce_settings_save_alg_wc_wholesale_pricing' ) ) {
			$posted = Alg_WC_Wholesale_Pricing_Levels_Table::get_posted_number( 'alg_wc_wholesale_pricing_levels_number' . $role_addon, $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce checks the nonce before this action.
			if ( false !== $posted ) {
				return $posted;
			}
		}
		return alg_wc_wholesale_pricing()->core->get_total_levels( 'all', 0, $role_addon );
	}

	/**
	 * get_level_fields.
	 *
	 * The settings page shows these fields as one table: see `Alg_WC_Settings_Wholesale_Pricing::output()`.
	 *
	 * @version 4.2.0
	 * @since   4.2.0
	 */
	function get_level_fields( $level, $role = '' ) {
		$id_addon = ( '' !== $role ? $role . '_' : '' );
		$is_text  = ( 'yes' === get_option( 'alg_wc_wholesale_pricing_process_formula', 'no' ) );
		return array(
			array(
				'title'             => __( 'Level', 'wholesale-pricing-woocommerce' ) . ' #' . $level,
				'desc'              => __( 'Min quantity', 'wholesale-pricing-woocommerce' ),
				'id'                => 'alg_wc_wholesale_pricing_level_min_qty_' . $id_addon . $level,
				'default'           => 0,
				'type'              => ( $is_text ? 'text' : 'number' ),
				'custom_attributes' => ( $is_text ? '' : array( 'step' => 'any', 'min' => '0' ) ),
				'alg_wc_wh_pr_level' => 'quantity',
			),
			array(
				'desc'              => __( 'Discount', 'wholesale-pricing-woocommerce' ),
				'id'                => 'alg_wc_wholesale_pricing_level_discount_' . $id_addon . $level,
				'default'           => 0,
				'type'              => ( $is_text ? 'text' : 'number' ),
				'custom_attributes' => ( $is_text ? '' : array( 'step' => '0.0001' ) ),
				'alg_wc_wh_pr_level' => 'discount',
			),
		);
	}

	/**
	 * get_placeholders_desc.
	 *
	 * @version 3.6.0
	 * @since   2.0.0
	 *
	 * @todo    (dev) add default value for the `$placeholders`, i.e., `array( '%qty%', '%qty_total%', '%old_price_single%', ... )`
	 */
	function get_placeholders_desc( $placeholders ) {
		asort( $placeholders );
		return $this->get_details_summary(
			esc_html( _n( 'Available placeholder', 'Available placeholders', count( $placeholders ), 'wholesale-pricing-woocommerce' ) ),
			'<ul><li><code>' . implode( '</code></li><li><code>', $placeholders ) . '</code></li></ul>'
		);
	}

	/**
	 * get_examples_desc.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function get_examples_desc( $examples ) {
		return $this->get_details_summary(
			esc_html( _n( 'Example', 'Examples', count( $examples ), 'wholesale-pricing-woocommerce' ) ),
			'<ul><li><code>' . implode( '</code></li><li><code>', $examples ) . '</code></li></ul>'
		);
	}

	/**
	 * get_details_summary.
	 *
	 * @version 3.6.0
	 * @since   3.6.0
	 */
	function get_details_summary( $title, $text ) {
		return sprintf( '<details><summary style="%s">%s</summary>%s</details>', 'cursor: pointer; color: #2271b1;', $title, $text );
	}

}

endif;
