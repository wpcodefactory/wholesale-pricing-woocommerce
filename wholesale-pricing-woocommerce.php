<?php
/**
 * Plugin Name: Price by Quantity & Bulk Quantity Discounts for WooCommerce
 * Plugin URI: https://wpfactory.com/item/wholesale-pricing-woocommerce/
 * Description: Set WooCommerce product prices depending on quantity in cart.
 * Version: 4.2.0
 * Author: WPFactory
 * Author URI: https://wpfactory.com
 * Text Domain: wholesale-pricing-woocommerce
 * Domain Path: /langs
 * Requires at least: 4.4
 * Requires PHP: 7.4
 * WC tested up to: 11.4
 * Requires Plugins: woocommerce
 * License: GNU General Public License v3.0
 * License URI: http://www.gnu.org/licenses/gpl-3.0.html
 *
 * @package WPFactory\WC_Wholesale_Pricing
 */

defined( 'ABSPATH' ) || exit;

if ( 'wholesale-pricing-woocommerce.php' === basename( __FILE__ ) ) {
	if ( ! function_exists( 'alg_wc_wholesale_pricing_is_pro_activated' ) ) {
		/**
		 * Check if Pro plugin version is activated.
		 *
		 * @version 4.1.2
		 * @since   2.5.0
		 */
		function alg_wc_wholesale_pricing_is_pro_activated() {
			$plugin = 'wholesale-pricing-woocommerce-pro/wholesale-pricing-woocommerce-pro.php';
			return (
				in_array( $plugin, (array) get_option( 'active_plugins', array() ), true ) ||
				( is_multisite() && array_key_exists( $plugin, (array) get_site_option( 'active_sitewide_plugins', array() ) ) )
			);
		}
	}

	if ( alg_wc_wholesale_pricing_is_pro_activated() ) {
		defined( 'ALG_WC_WHOLESALE_PRICING_FILE_FREE' ) || define( 'ALG_WC_WHOLESALE_PRICING_FILE_FREE', __FILE__ );
		return;
	}
}

/**
 * Plugin version.
 */
defined( 'ALG_WC_WHOLESALE_PRICING_VERSION' ) || define( 'ALG_WC_WHOLESALE_PRICING_VERSION', '4.2.0' );

/**
 * Plugin file.
 */
defined( 'ALG_WC_WHOLESALE_PRICING_FILE' ) || define( 'ALG_WC_WHOLESALE_PRICING_FILE', __FILE__ );

/**
 * Include main plugin class.
 */
require_once plugin_dir_path( __FILE__ ) . 'includes/class-alg-wc-wholesale-pricing.php';

if ( ! function_exists( 'alg_wc_wholesale_pricing' ) ) {
	/**
	 * Returns the main instance of Alg_WC_Wholesale_Pricing to prevent the need to use globals.
	 *
	 * @version 1.0.0
	 * @since   1.0.0
	 */
	function alg_wc_wholesale_pricing() {
		return Alg_WC_Wholesale_Pricing::instance();
	}
}

/**
 * Initialize plugin.
 */
add_action( 'plugins_loaded', 'alg_wc_wholesale_pricing' );
