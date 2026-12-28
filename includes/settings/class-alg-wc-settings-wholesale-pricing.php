<?php
/**
 * Product Price by Quantity for WooCommerce - Settings
 *
 * @version 4.0.0
 * @since   1.0.0
 *
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Settings_Wholesale_Pricing' ) ) :

class Alg_WC_Settings_Wholesale_Pricing extends WC_Settings_Page {

	/**
	 * Constructor.
	 *
	 * @version 4.0.0
	 * @since   1.0.0
	 */
	function __construct() {

		$this->id    = 'alg_wc_wholesale_pricing';
		$this->label = __( 'Product Price by Quantity', 'wholesale-pricing-woocommerce' );
		parent::__construct();

		// Sections
		require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-wholesale-pricing-settings-section.php';
		require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-wholesale-pricing-settings-general.php';
		require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-wholesale-pricing-settings-all-products.php';
		require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-wholesale-pricing-settings-user-roles.php';
		require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-wholesale-pricing-settings-info.php';
		require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-wholesale-pricing-settings-price-display-by-qty.php';
		require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-wholesale-pricing-settings-dropdown.php';
		require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-wholesale-pricing-settings-compatibility.php';
		require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-wholesale-pricing-settings-tools.php';
		require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-wholesale-pricing-settings-reports.php';

		// Scripts and styles
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );

		// Header
		add_action( 'all_admin_notices', array( $this, 'output_header' ), 0 );

		// Output
		add_action( 'woocommerce_admin_field_alg_wc_wh_pr_card_start', array( $this, 'output_card_start' ) );
		add_action( 'woocommerce_admin_field_alg_wc_wh_pr_card_end',   array( $this, 'output_card_end' ) );
		add_action( 'woocommerce_admin_field_alg_wc_wh_pr_levels',     array( $this, 'output_levels' ) );

	}

	/**
	 * enqueue_admin_scripts.
	 *
	 * @version 4.2.0
	 * @since   4.2.0
	 */
	function enqueue_admin_scripts( $hook ) {
		if ( 'woocommerce_page_wc-settings' !== $hook || ! $this->is_plugin_tab() ) {
			return;
		}
		$min_suffix = ( defined( 'WP_DEBUG' ) && true === WP_DEBUG ? '' : '.min' );
		wp_enqueue_style(
			'alg-wc-wholesale-pricing-admin-settings',
			alg_wc_wholesale_pricing()->plugin_url() . '/assets/css/alg-wc-wholesale-pricing-admin-settings' . $min_suffix . '.css',
			array(),
			alg_wc_wholesale_pricing()->version
		);
		wp_enqueue_script(
			'alg-wc-wholesale-pricing-admin-settings',
			alg_wc_wholesale_pricing()->plugin_url() . '/assets/js/alg-wc-wholesale-pricing-admin-settings' . $min_suffix . '.js',
			array( 'jquery' ),
			alg_wc_wholesale_pricing()->version,
			true
		);
		wp_localize_script(
			'alg-wc-wholesale-pricing-admin-settings',
			'alg_wc_wholesale_pricing_settings',
			array(
				'confirm_delete' => __( 'This deletes data and cannot be undone. Continue?', 'wholesale-pricing-woocommerce' ),
				'confirm_reset'  => __( 'Reset all settings of this section? This cannot be undone.', 'wholesale-pricing-woocommerce' ),
			)
		);
		Alg_WC_Wholesale_Pricing_Levels_Table::enqueue();
	}

	/**
	 * Is it the plugin's settings tab?
	 *
	 * @version 4.2.0
	 * @since   4.2.0
	 *
	 * @return bool
	 */
	function is_plugin_tab() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		return (
			isset( $_GET['page'], $_GET['tab'] ) &&
			'wc-settings' === sanitize_text_field( wp_unslash( $_GET['page'] ) ) &&
			$this->id === sanitize_text_field( wp_unslash( $_GET['tab'] ) )
		);
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
	}

	/**
	 * Output the bar at the top of the settings: logo, name, version, links and sections.
	 *
	 * @version 4.2.0
	 * @since   4.2.0
	 */
	function output_header() {
		if ( ! $this->is_plugin_tab() ) {
			return;
		}
		global $current_section;

		$this->remove_library_title();

		$sections = $this->get_sections();
		$has_tabs = ( count( $sections ) > 1 );
		?>
		<?php // The second class is for the scroll script of the WPFactory admin menu library. ?>
		<div class="alg-wc-wh-pr-header wpfam-woocommerce-layout__header<?php echo ( $has_tabs ? ' has-tabs' : '' ); ?>">
			<div class="alg-wc-wh-pr-header__top">
				<img src="<?php echo esc_url( alg_wc_wholesale_pricing()->plugin_url() . '/assets/images/icon.svg' ); ?>" alt="" width="40" height="40">
				<div class="alg-wc-wh-pr-header__name">
					<h1><?php esc_html_e( 'Price by Quantity & Bulk Quantity Discounts for WooCommerce', 'wholesale-pricing-woocommerce' ); ?></h1>
					<span>
						<?php
						/* Translators: %s: Version number. */
						echo esc_html( sprintf( __( 'Version %s', 'wholesale-pricing-woocommerce' ), alg_wc_wholesale_pricing()->version ) );
						?>
					</span>
				</div>
				<div class="alg-wc-wh-pr-header__links">
					<a href="https://wpfactory.com/docs/product-price-by-quantity-for-woocommerce/" target="_blank"><?php esc_html_e( 'Documentation', 'wholesale-pricing-woocommerce' ); ?></a>
					<a href="https://wpfactory.com/contact-us/" target="_blank"><?php esc_html_e( 'Support', 'wholesale-pricing-woocommerce' ); ?></a>
				</div>
			</div>
			<?php if ( $has_tabs ) : ?>
				<nav class="alg-wc-wh-pr-header__tabs" aria-label="<?php esc_attr_e( 'Settings sections', 'wholesale-pricing-woocommerce' ); ?>">
					<?php foreach ( $sections as $id => $label ) : ?>
						<a href="<?php echo esc_url( $this->get_section_url( $id ) ); ?>"<?php echo ( (string) $id === (string) $current_section ? ' class="current" aria-current="page"' : '' ); ?>><?php echo esc_html( $label ); ?></a>
					<?php endforeach; ?>
				</nav>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Get URL of a settings section.
	 *
	 * @version 4.2.0
	 * @since   4.2.0
	 *
	 * @param string $id Section ID.
	 *
	 * @return string
	 */
	function get_section_url( $id ) {
		return admin_url( 'admin.php?page=wc-settings&tab=' . $this->id . '&section=' . sanitize_title( $id ) );
	}

	/**
	 * Remove the logo and title that the WPFactory admin menu library prints. For the plugin's settings tab only.
	 *
	 * @version 4.2.0
	 * @since   4.2.0
	 */
	function remove_library_title() {
		global $wp_filter;
		if ( empty( $wp_filter['all_admin_notices'] ) ) {
			return;
		}
		foreach ( $wp_filter['all_admin_notices']->callbacks as $priority => $callbacks ) {
			foreach ( $callbacks as $callback ) {
				$function = $callback['function'];
				if (
					is_array( $function ) &&
					is_a( $function[0], 'WPFactory\\WPFactory_Admin_Menu\\WC_Settings_Menu_Item_Swapper' ) &&
					'add_page_title' === $function[1]
				) {
					remove_action( 'all_admin_notices', $function, $priority );
				}
			}
		}
	}

	/**
	 * Output sections.
	 *
	 * The sections are tabs in the header.
	 *
	 * @version 4.2.0
	 * @since   4.2.0
	 *
	 * @see Alg_WC_Settings_Wholesale_Pricing::output_header()
	 */
	function output_sections() {}

	/**
	 * Output card start.
	 *
	 * @version 4.2.0
	 * @since   4.2.0
	 */
	function output_card_start() {
		echo '<div class="alg-wc-wh-pr-card">';
	}

	/**
	 * Output card end.
	 *
	 * @version 4.2.0
	 * @since   4.2.0
	 */
	function output_card_end() {
		echo '</div>';
	}

	/**
	 * Output a card that is only in the Pro version.
	 *
	 * @version 4.2.0
	 * @since   4.2.0
	 *
	 * @param array $field Field.
	 */
	function output_pro_card( $field ) {
		?>
		<div class="alg-wc-wh-pr-card is-pro">
			<div class="alg-wc-wh-pr-pro-head">
				<div>
					<h2><?php echo esc_html( $field['title'] ); ?> <span class="alg-wc-wh-pr-pro-badge"><?php esc_html_e( 'Pro', 'wholesale-pricing-woocommerce' ); ?></span></h2>
					<?php if ( '' !== $field['desc'] ) : ?>
						<p><?php echo esc_html( $field['desc'] ); ?></p>
					<?php endif; ?>
				</div>
				<a class="button" target="_blank" href="<?php echo esc_url( $this->get_pro_url() ); ?>"><?php esc_html_e( 'Unlock with Pro', 'wholesale-pricing-woocommerce' ); ?></a>
			</div>
			<?php if ( ! empty( $field['rows'] ) ) : ?>
				<table class="form-table">
					<?php foreach ( $field['rows'] as $title => $desc ) : ?>
						<tr>
							<th scope="row" class="titledesc"><?php echo esc_html( $title ); ?></th>
							<td class="forminp forminp-checkbox"><label><input type="checkbox" disabled> <?php echo esc_html( $desc ); ?></label></td>
						</tr>
					<?php endforeach; ?>
				</table>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * output.
	 *
	 * Each settings section is printed as a card, and the levels as a table. The settings themselves are not changed.
	 *
	 * @version 4.2.0
	 * @since   4.2.0
	 */
	function output() {
		global $current_section;

		$fields = array();
		$levels = false; // Position of the open levels table in `$fields`
		foreach ( $this->get_settings() as $field ) {
			if ( isset( $field['alg_wc_wh_pr_level'] ) && false !== $levels ) {
				$value = WC_Admin_Settings::get_option( $field['id'], $field['default'] );
				if ( 'quantity' === $field['alg_wc_wh_pr_level'] ) {
					$fields[ $levels ]['args']['rows'][] = array( 'quantity' => $value, 'discount' => '' );
				} else {
					$fields[ $levels ]['args']['rows'][ count( $fields[ $levels ]['args']['rows'] ) - 1 ]['discount'] = $value;
				}
				continue;
			}
			if ( 'title' === $field['type'] ) {
				$fields[] = array( 'type' => 'alg_wc_wh_pr_card_start' );
			}
			$fields[] = $field;
			if ( isset( $field['alg_wc_wh_pr_levels'] ) ) {
				$levels   = count( $fields );
				$fields[] = array(
					'type' => 'alg_wc_wh_pr_levels',
					'args' => array_merge(
						array(
							'number_id' => $field['id'],
							'rows'      => array(),
							'is_text'   => ( 'yes' === get_option( 'alg_wc_wholesale_pricing_process_formula', 'no' ) ),
						),
						$field['alg_wc_wh_pr_levels']
					),
				);
			}
			if ( 'sectionend' === $field['type'] ) {
				$fields[] = array( 'type' => 'alg_wc_wh_pr_card_end' );
			}
		}

		$pro_box = apply_filters( 'alg_wc_wholesale_pricing_settings', $this->get_pro_box_html() );
		$has_box = ( '' !== $pro_box && 'reports' !== $current_section );

		echo '<div class="alg-wc-wh-pr' . ( $has_box ? ' has-pro-box' : '' ) . ( 'reports' === $current_section ? ' is-wide' : '' ) . '">';
		if ( $has_box ) {
			echo wp_kses_post( $pro_box );
		}
		echo '<div class="alg-wc-wh-pr-main">';
		if ( 'tools' === $current_section ) {
			if ( '' !== $pro_box ) {
				foreach ( $this->get_pro_tools() as $title => $desc ) {
					$this->output_pro_card( array( 'title' => $title, 'desc' => $desc ) );
				}
			}
			do_action( 'alg_wc_wholesale_pricing_output_tools' );
		}
		WC_Admin_Settings::output_fields( $fields );
		echo '</div></div>';
	}

	/**
	 * output_levels.
	 *
	 * @version 4.2.0
	 * @since   4.2.0
	 */
	function output_levels( $field ) {
		?>
		<tr>
			<th scope="row" class="titledesc"><?php esc_html_e( 'Levels', 'wholesale-pricing-woocommerce' ); ?></th>
			<td class="forminp">
				<?php Alg_WC_Wholesale_Pricing_Levels_Table::render( $field['args'] ); ?>
				<?php if ( $field['args']['is_text'] ) : ?>
					<p class="description">
						<?php
						echo wp_kses_post( sprintf(
							/* Translators: %s: Shortcode example. */
							__( 'E.g.: %s', 'wholesale-pricing-woocommerce' ),
							'<code>10+[alg_wc_ppq_product_meta key="your_custom_qty_field_key"]</code>'
						) );
						?>
					</p>
				<?php endif; ?>
			</td>
		</tr>
		<?php
	}

	/**
	 * get_pro_url.
	 *
	 * @version 4.2.0
	 * @since   4.2.0
	 */
	function get_pro_url() {
		return 'https://wpfactory.com/item/wholesale-pricing-woocommerce/';
	}

	/**
	 * get_pro_tools.
	 *
	 * Tools that are only in the Pro version.
	 *
	 * @version 4.2.0
	 * @since   4.2.0
	 */
	function get_pro_tools() {
		return array(
			__( 'Copy Levels to Many Products', 'wholesale-pricing-woocommerce' ) => __( 'Set up one product, then copy its levels to other products or to a whole category.', 'wholesale-pricing-woocommerce' ),
			__( 'Import and Export', 'wholesale-pricing-woocommerce' )            => __( 'Edit the levels of all products, categories and tags in one CSV file.', 'wholesale-pricing-woocommerce' ),
		);
	}

	/**
	 * get_pro_box_html.
	 *
	 * @version 4.2.0
	 * @since   4.2.0
	 */
	function get_pro_box_html() {
		$features = array(
			__( 'Levels per category, tag and variation', 'wholesale-pricing-woocommerce' ),
			__( 'Pricing table on product and shop pages, with clickable levels', 'wholesale-pricing-woocommerce' ),
			__( 'Count quantities together by parent product, category or tag', 'wholesale-pricing-woocommerce' ),
			__( 'Start and end dates, and skip products on sale', 'wholesale-pricing-woocommerce' ),
			__( 'Copy levels to many products, CSV import and export', 'wholesale-pricing-woocommerce' ),
			__( 'Quantity dropdown with the price of each level', 'wholesale-pricing-woocommerce' ),
		);
		return '<div class="alg-wc-wh-pr-card alg-wc-wh-pr-pro-box">' .
			'<h2>' . esc_html__( 'Do more with Pro', 'wholesale-pricing-woocommerce' ) . '</h2>' .
			'<ul><li>' . implode( '</li><li>', array_map( 'esc_html', $features ) ) . '</li></ul>' .
			'<a class="button button-primary" target="_blank" href="' . esc_url( $this->get_pro_url() ) . '">' . esc_html__( 'Get the Pro version', 'wholesale-pricing-woocommerce' ) . '</a>' .
		'</div>';
	}

	/**
	 * get_settings.
	 *
	 * @version 2.6.3
	 * @since   1.0.0
	 */
	function get_settings() {
		global $current_section;
		return array_merge(
			apply_filters( 'woocommerce_get_settings_' . $this->id . '_' . $current_section, array() ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
			(
				'reports' === $current_section ?
				array() :
				array(
					array(
						'title'     => __( 'Reset Settings', 'wholesale-pricing-woocommerce' ),
						'type'      => 'title',
						'id'        => $this->id . '_' . $current_section . '_reset_options',
					),
					array(
						'title'     => __( 'Reset section settings', 'wholesale-pricing-woocommerce' ),
						'desc'      => '<strong>' . __( 'Reset', 'wholesale-pricing-woocommerce' ) . '</strong>',
						'desc_tip'  => __( 'Check the box and save changes to reset.', 'wholesale-pricing-woocommerce' ),
						'id'        => $this->id . '_' . $current_section . '_reset',
						'default'   => 'no',
						'type'      => 'checkbox',
					),
					array(
						'type'      => 'sectionend',
						'id'        => $this->id . '_' . $current_section . '_reset_options',
					),
				)
			)
		);
	}

	/**
	 * maybe_reset_settings.
	 *
	 * @version 1.1.2
	 * @since   1.0.0
	 */
	function maybe_reset_settings() {
		global $current_section;
		if ( 'yes' === get_option( $this->id . '_' . $current_section . '_reset', 'no' ) ) {
			foreach ( $this->get_settings() as $value ) {
				if ( isset( $value['id'] ) ) {
					$id = explode( '[', $value['id'] );
					delete_option( $id[0] );
				}
			}
			add_action( 'admin_notices', array( $this, 'admin_notice_settings_reset' ) );
		}
	}

	/**
	 * admin_notice_settings_reset.
	 *
	 * @version 4.0.0
	 * @since   1.1.2
	 */
	function admin_notice_settings_reset() {
		echo '<div class="notice notice-warning is-dismissible"><p><strong>' .
			esc_html__( 'Your settings have been reset.', 'wholesale-pricing-woocommerce' ) .
		'</strong></p></div>';
	}

	/**
	 * remove_locked_settings.
	 *
	 * Browsers do not send disabled fields, so saving them would empty the stored values.
	 *
	 * @version 4.2.0
	 * @since   4.2.0
	 */
	function remove_locked_settings( $settings ) {
		return array_filter( $settings, function ( $field ) {
			return empty( $field['custom_attributes']['disabled'] );
		} );
	}

	/**
	 * Save settings.
	 *
	 * @version 4.2.0
	 * @since   1.0.0
	 */
	function save() {
		add_filter( 'woocommerce_get_settings_' . $this->id . '_' . $GLOBALS['current_section'], array( $this, 'remove_locked_settings' ), PHP_INT_MAX );
		parent::save();
		remove_filter( 'woocommerce_get_settings_' . $this->id . '_' . $GLOBALS['current_section'], array( $this, 'remove_locked_settings' ), PHP_INT_MAX );
		$this->maybe_reset_settings();
		do_action( 'alg_wc_wholesale_pricing_settings_saved' );
	}

}

endif;

return new Alg_WC_Settings_Wholesale_Pricing();
