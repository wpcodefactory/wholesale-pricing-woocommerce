<?php
/**
 * Product Price by Quantity for WooCommerce - Reports Section Settings
 *
 * @version 4.1.0
 * @since   2.6.3
 *
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Wholesale_Pricing_Settings_Reports' ) ) :

class Alg_WC_Wholesale_Pricing_Settings_Reports extends Alg_WC_Wholesale_Pricing_Settings_Section {

	/**
	 * PER_PAGE.
	 *
	 * @version 4.2.0
	 * @since   4.2.0
	 */
	const PER_PAGE = 100;

	/**
	 * Constructor.
	 *
	 * @version 4.1.0
	 * @since   2.6.3
	 */
	function __construct() {
		$this->id   = 'reports';
		$this->desc = __( 'Reports', 'wholesale-pricing-woocommerce' );

		parent::__construct();

		// Style
		add_action( 'admin_enqueue_scripts', array( $this, 'add_style' ) );
	}

	/**
	 * get_report.
	 *
	 * @version 4.0.0
	 * @since   2.6.3
	 *
	 * @see     https://developer.wordpress.org/reference/functions/get_terms/
	 * @see     https://github.com/woocommerce/woocommerce/wiki/wc_get_products-and-WC_Product_Query
	 *
	 * @todo    (dev) `'orderby' => 'name'`: there is something wrong with `product` ordering then: variations and non-published ordering is wrong for some reason?
	 * @todo    (feature) editor
	 * @todo    (feature) export (and import?), print
	 * @todo    (dev) `$header`: better solution?
	 * @todo    (dev) remove `#` column?
	 * @todo    (dev) `product`: remove `$item->get_status()`?
	 */
	function get_report( $type ) {
		$items = array();
		$pages = 1;
		$page  = ( isset( $_GET['report_page'] ) ? max( 1, absint( $_GET['report_page'] ) ) : 1 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		// Get items
		switch ( $type ) {
			case 'product':
				$types           = array_merge( array_keys( wc_get_product_types() ), array( 'variation' ) );
				$result          = wc_get_products( array( 'limit' => self::PER_PAGE, 'page' => $page, 'paginate' => true, 'type' => $types, 'orderby' => 'ID', 'order' => 'ASC' ) );
				$items           = $result->products;
				$pages           = (int) $result->max_num_pages;
				$term_or_product = 'product';
				$get_func        = 'get_post_meta';
				break;
			case 'product_cat':
			case 'product_tag':
				$items           = get_terms( array( 'taxonomy' => $type, 'hide_empty' => false, 'orderby' => 'term_id', 'order' => 'ASC', 'number' => self::PER_PAGE, 'offset' => ( $page - 1 ) * self::PER_PAGE ) );
				$pages           = (int) ceil( (int) wp_count_terms( array( 'taxonomy' => $type, 'hide_empty' => false ) ) / self::PER_PAGE );
				$term_or_product = 'term';
				$get_func        = 'get_term_meta';
				break;
		}
		if ( is_wp_error( $items ) ) {
			return '<p>' . __( 'Something went wrong...', 'wholesale-pricing-woocommerce' ) . '</p>';
		} elseif ( empty( $items ) ) {
			return '<p>' . __( 'No items found.', 'wholesale-pricing-woocommerce' ) . '</p>';
		} else {
			// Items loop
			require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-wholesale-pricing-settings-per-item.php';
			$columns = array( '___#', '__item_id', '__item_title' );
			$data    = array();
			$i       = ( $page - 1 ) * self::PER_PAGE + 1;
			foreach ( $items as $item ) {
				$row = array();
				// Prepare data
				if ( 'term' === $term_or_product ) {
					$item_id   = $item->term_id;
					$title     = $item->name;
					$view_url  = get_term_link( $item_id );
					$edit_url  = admin_url( 'term.php?taxonomy=' . $type . '&tag_ID=' . $item_id . '&post_type=product' );
					$_item_id  = '<a target="_blank" href="' . $edit_url . '">' . $item_id . '</a>';
					$_title    = '<a target="_blank" href="' . $view_url . '">' . esc_html( $title ) . '</a>';
				} else {
					$parent_id = $item->get_parent_id();
					$item_id   = $item->get_id();
					$title     = $item->get_name();
					$view_url  = get_permalink( $item_id );
					$edit_url  = admin_url( 'post.php?post=' . ( 0 != $parent_id ? $parent_id : $item_id ) . '&action=edit' );
					$_item_id  = '<a target="_blank" href="' . $edit_url . '">' . $item_id . '</a>';
					$_title    = ( 0 != $parent_id ? ' > ' : '' ) . '<a target="_blank" href="' . $view_url . '">' . esc_html( $title ) . '</a>' .
						( 'publish' != ( $status = $item->get_status() ) ? " ({$status})" : '' );
				}
				// Item nr, ID & title
				$row['___#']         = $i;
				$row['__item_id']    = $_item_id;
				$row['__item_title'] = $_title;
				// Item settings loop
				$settings = new Alg_WC_Wholesale_Pricing_Settings_Per_Item();
				foreach ( $settings->get_options( $term_or_product, $item_id ) as $option ) {
					if ( isset( $option['meta_name'] ) ) {
						$key = $option['meta_name'];
						$row[ $key ] = esc_html( $get_func( $item_id, $key, true ) );
						// Save column
						if ( ! in_array( $key, $columns ) ) {
							$columns[] = $key;
						}
					}
				}
				$data[] = $row;
				$i++;
			}
			asort( $columns );
			// Table rows
			$table = array();
			foreach ( $data as $row ) {
				$table_row = array();
				foreach ( $columns as $column ) {
					$table_row[] = ( isset( $row[ $column ] ) ? $row[ $column ] : '-' );
				}
				$table[] = '<tr><td>' . implode( '</td><td>', $table_row ) . '</td></tr>';
			}
			// Table header
			$header = '<tr><th>' .
					implode( '</th><th>', array_map( 'ucfirst', str_replace( array( '_alg_wc_wholesale_pricing_', '__', '_' ), array( '', '', ' ' ), $columns ) ) ) .
				'</th></tr>';
			// Final table
			return '<div class="alg-wc-wh-pr-report"><table class="widefat striped">' .
					'<thead>' . $header . '</thead>' .
					'<tbody>' . implode( $table ) . '</tbody>' .
				'</table></div>' .
				$this->get_pagination( $type, $page, $pages );
		}
	}

	/**
	 * get_pagination.
	 *
	 * @version 4.2.0
	 * @since   4.2.0
	 */
	function get_pagination( $type, $page, $pages ) {
		if ( $pages < 2 ) {
			return '';
		}
		return '<p class="alg-wc-wh-pr-report-pages">' .
			paginate_links( array(
				'base'    => admin_url( 'admin.php?page=wc-settings&tab=alg_wc_wholesale_pricing&section=reports&report=' . $type . '%_%' ),
				'format'  => '&report_page=%#%',
				'current' => $page,
				'total'   => $pages,
			) ) .
		'</p>';
	}

	/**
	 * add_style.
	 *
	 * @version 4.1.0
	 * @since   2.6.3
	 *
	 * @todo    (dev) better styling?
	 */
	function add_style( $hook_suffix ) {
		if (
			'woocommerce_page_wc-settings' !== $hook_suffix ||
			! isset( $_GET['tab'], $_GET['section'], $_GET['report'] ) || // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			'alg_wc_wholesale_pricing' !== sanitize_text_field( wp_unslash( $_GET['tab'] ) ) || // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			'reports' !== sanitize_text_field( wp_unslash( $_GET['section'] ) ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		) {
			return;
		}

		$min_suffix = ( defined( 'WP_DEBUG' ) && true === WP_DEBUG ? '' : '.min' );
		wp_enqueue_style(
			'alg-wc-wholesale-pricing-admin-reports',
			alg_wc_wholesale_pricing()->plugin_url() . '/assets/css/alg-wc-wholesale-pricing-admin-reports' . $min_suffix . '.css',
			array(),
			alg_wc_wholesale_pricing()->version
		);
	}

	/**
	 * get_settings.
	 *
	 * @version 4.1.0
	 * @since   2.6.3
	 *
	 * @todo    (dev) `manage_woocommerce`, etc.?
	 */
	function get_settings() {
		$GLOBALS['hide_save_button'] = true; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

		// Menu
		$url     = 'admin.php?page=wc-settings&tab=alg_wc_wholesale_pricing&section=reports&report=';
		$current = ( isset( $_REQUEST['report'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['report'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$links   = array();
		foreach (
			array(
				'product'     => __( 'Products', 'wholesale-pricing-woocommerce' ),
				'product_cat' => __( 'Product categories', 'wholesale-pricing-woocommerce' ),
				'product_tag' => __( 'Product tags', 'wholesale-pricing-woocommerce' ),
			) as $type => $title
		) {
			$links[] = '<a class="button' . ( $type === $current ? ' button-primary' : '' ) . '" href="' . esc_url( admin_url( $url . $type ) ) . '">' . esc_html( $title ) . '</a>';
		}
		$menu = '<p>' . implode( ' ', $links ) . '</p>';

		// Report
		if ( isset( $_REQUEST['report'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$report = sanitize_text_field( wp_unslash( $_REQUEST['report'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$report = $this->get_report( $report );
		} else {
			$report = '';
		}

		return array(
			array(
				'title'    => __( 'Item Settings Reports', 'wholesale-pricing-woocommerce' ),
				'type'     => 'title',
				'id'       => 'alg_wc_wholesale_pricing_reports_options',
				'desc'     => $menu . $report,
			),
			array(
				'type'     => 'sectionend',
				'id'       => 'alg_wc_wholesale_pricing_reports_options',
			),
		);
	}

}

endif;

return new Alg_WC_Wholesale_Pricing_Settings_Reports();
