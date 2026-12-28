<?php
/**
 * Product Price by Quantity for WooCommerce - Levels Table Class
 *
 * Compact editor for the levels, on the settings page, and on the product, category and tag pages.
 *
 * @version 4.2.0
 * @since   4.2.0
 *
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Wholesale_Pricing_Levels_Table' ) ) :

class Alg_WC_Wholesale_Pricing_Levels_Table {

	/**
	 * max_levels.
	 *
	 * @version 4.2.0
	 * @since   4.2.0
	 */
	const MAX_LEVELS = 100;

	/**
	 * enqueue.
	 *
	 * @version 4.2.0
	 * @since   4.2.0
	 */
	static function enqueue() {
		$min_suffix = ( defined( 'WP_DEBUG' ) && true === WP_DEBUG ? '' : '.min' );
		wp_enqueue_style(
			'alg-wc-wholesale-pricing-admin-levels',
			alg_wc_wholesale_pricing()->plugin_url() . '/assets/css/alg-wc-wholesale-pricing-admin-levels' . $min_suffix . '.css',
			array(),
			alg_wc_wholesale_pricing()->version
		);
		wp_enqueue_script(
			'alg-wc-wholesale-pricing-admin-levels',
			alg_wc_wholesale_pricing()->plugin_url() . '/assets/js/alg-wc-wholesale-pricing-admin-levels' . $min_suffix . '.js',
			array( 'jquery' ),
			alg_wc_wholesale_pricing()->version,
			true
		);
		wp_localize_script(
			'alg-wc-wholesale-pricing-admin-levels',
			'alg_wc_wholesale_pricing_levels',
			array(
				'symbol'         => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ),
				'format'         => html_entity_decode( get_woocommerce_price_format(), ENT_QUOTES, 'UTF-8' ),
				'decimals'       => wc_get_price_decimals(),
				'decimal_sep'    => wc_get_price_decimal_separator(),
				'thousand_sep'   => wc_get_price_thousand_separator(),
				'round'          => ( 'yes' === get_option( 'alg_wc_wholesale_pricing_round', 'yes' ) ),
				'max_levels'     => self::MAX_LEVELS,
				'label_percent'  => __( 'Discount', 'wholesale-pricing-woocommerce' ) . ' (%)',
				/* Translators: %s: Currency symbol. */
				'label_fixed'    => sprintf( __( 'Discount (%s)', 'wholesale-pricing-woocommerce' ), html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ) ),
				/* Translators: %s: Currency symbol. */
				'label_direct'   => sprintf( __( 'Price (%s)', 'wholesale-pricing-woocommerce' ), html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ) ),
			)
		);
	}

	/**
	 * get_posted_number.
	 *
	 * Number of levels in the form that is being saved. The caller checks the nonce.
	 *
	 * @version 4.2.0
	 * @since   4.2.0
	 *
	 * @return  int|false
	 */
	static function get_posted_number( $name, $data ) {
		return (
			isset( $data[ $name ] ) && is_scalar( $data[ $name ] ) ?
			min( self::MAX_LEVELS, absint( $data[ $name ] ) ) :
			false
		);
	}

	/**
	 * render.
	 *
	 * Field names are the same as before the table was added.
	 *
	 * @version 4.2.0
	 * @since   4.2.0
	 *
	 * @param   array $args {
	 *     @type string $number_id     ID of the "Number of levels" field.
	 *     @type string $qty_name      Name of the quantity fields, `{i}` is the level number.
	 *     @type string $discount_name Name of the discount fields, `{i}` is the level number.
	 *     @type array  $rows          Values: arrays with `quantity` and `discount`.
	 *     @type string $type_id       ID of the "Discount type" field.
	 *     @type string $type          Discount type, if there is no such field on the page.
	 *     @type float  $price         Price for the last column.
	 *     @type bool   $is_example    Is it an example price, i.e., not the price of a product?
	 *     @type bool   $is_text       Allow formulas and shortcodes.
	 * }
	 */
	static function render( $args ) {
		$args = array_merge( array(
			'number_id'     => '',
			'qty_name'      => '',
			'discount_name' => '',
			'rows'          => array(),
			'type_id'       => '',
			'type'          => 'percent',
			'price'         => 100,
			'is_example'    => true,
			'is_text'       => false,
		), $args );
		$has_price = is_numeric( $args['price'] );
		?>
		<div
			class="alg-wc-wh-pr-levels"
			data-number="<?php echo esc_attr( $args['number_id'] ); ?>"
			data-type-field="<?php echo esc_attr( $args['type_id'] ); ?>"
			data-type="<?php echo esc_attr( $args['type'] ); ?>"
			data-price="<?php echo esc_attr( $has_price ? $args['price'] : '' ); ?>"
		>
			<table class="<?php echo ( $has_price ? '' : 'has-no-price' ); ?>">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Min quantity', 'wholesale-pricing-woocommerce' ); ?></th>
						<th class="alg-wc-wh-pr-levels-label"><?php echo esc_html( 'price_directly' === $args['type'] ? __( 'Price', 'wholesale-pricing-woocommerce' ) : __( 'Discount', 'wholesale-pricing-woocommerce' ) ); ?></th>
						<th class="alg-wc-wh-pr-levels-price">
							<?php
							echo wp_kses_post(
								$args['is_example'] ?
								/* Translators: %s: Price. */
								sprintf( __( 'A product of %s then costs', 'wholesale-pricing-woocommerce' ), wc_price( $args['price'] ) ) :
								__( 'New price', 'wholesale-pricing-woocommerce' )
							);
							?>
						</th>
						<th></th>
					</tr>
				</thead>
				<tbody>
					<?php
					$i = 0;
					foreach ( $args['rows'] as $row ) {
						$i++;
						self::render_row( $args, $i, $row['quantity'], $row['discount'] );
					}
					?>
				</tbody>
			</table>
			<template><?php self::render_row( $args, '{i}', '', '' ); ?></template>
			<p class="alg-wc-wh-pr-levels-actions">
				<button type="button" class="button alg-wc-wh-pr-levels-add"><?php esc_html_e( 'Add level', 'wholesale-pricing-woocommerce' ); ?></button>
				<span class="description"><?php esc_html_e( 'A negative discount adds a fee.', 'wholesale-pricing-woocommerce' ); ?></span>
			</p>
		</div>
		<?php
	}

	/**
	 * render_row.
	 *
	 * @version 4.2.0
	 * @since   4.2.0
	 */
	static function render_row( $args, $i, $quantity, $discount ) {
		$qty_name      = str_replace( '{i}', $i, $args['qty_name'] );
		$discount_name = str_replace( '{i}', $i, $args['discount_name'] );
		/* Translators: %s: Level number. */
		$level         = sprintf( __( 'Level %s', 'wholesale-pricing-woocommerce' ), $i );
		$type          = ( $args['is_text'] ? 'text' : 'number' );
		?>
		<tr>
			<td>
				<input
					type="<?php echo esc_attr( $type ); ?>"<?php echo ( $args['is_text'] ? '' : ' min="0" step="any"' ); ?>
					id="<?php echo esc_attr( $qty_name ); ?>"
					name="<?php echo esc_attr( $qty_name ); ?>"
					value="<?php echo esc_attr( $quantity ); ?>"
					data-name="<?php echo esc_attr( $args['qty_name'] ); ?>"
					data-field="quantity"
					aria-label="<?php echo esc_attr( $level . ': ' . __( 'Min quantity', 'wholesale-pricing-woocommerce' ) ); ?>"
				>
			</td>
			<td>
				<input
					type="<?php echo esc_attr( $type ); ?>"<?php echo ( $args['is_text'] ? '' : ' step="0.0001"' ); ?>
					id="<?php echo esc_attr( $discount_name ); ?>"
					name="<?php echo esc_attr( $discount_name ); ?>"
					value="<?php echo esc_attr( $discount ); ?>"
					data-name="<?php echo esc_attr( $args['discount_name'] ); ?>"
					data-field="discount"
					aria-label="<?php echo esc_attr( $level . ': ' . __( 'Discount or price', 'wholesale-pricing-woocommerce' ) ); ?>"
				>
			</td>
			<td class="alg-wc-wh-pr-levels-price"><output>-</output></td>
			<td class="alg-wc-wh-pr-levels-delete">
				<button type="button" class="button-link alg-wc-wh-pr-levels-remove" aria-label="<?php echo esc_attr( __( 'Remove', 'wholesale-pricing-woocommerce' ) . ': ' . $level ); ?>" title="<?php esc_attr_e( 'Remove', 'wholesale-pricing-woocommerce' ); ?>">
					<span class="dashicons dashicons-trash" aria-hidden="true"></span>
				</button>
			</td>
		</tr>
		<?php
	}

}

endif;
