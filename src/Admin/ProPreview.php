<?php
/**
 * Greyed-out previews of what the Pro add-on adds on the order and product screens.
 *
 * Shown only while the add-on is not installed. They are plain disabled controls and do nothing.
 *
 * @package Dowilo\Fakturownia
 */

namespace Dowilo\Fakturownia\Admin;

use Dowilo\Fakturownia\Settings\ProPreview as Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Order box and product data previews.
 */
class ProPreview {

	/**
	 * Hook into WordPress.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'dowilo_fakturownia_order_box_end', array( $this, 'render_order_preview' ) );
		add_action( 'woocommerce_product_options_general_product_data', array( $this, 'render_product_preview' ), 20 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_product_style' ) );
		add_filter( 'plugin_row_meta', array( $this, 'row_meta' ), 10, 2 );
		( new ProBanner() )->register();
	}

	/**
	 * Link to the Pro version in this plugin's row on the list of plugins.
	 *
	 * @param array<int,string> $links Row links.
	 * @param string            $file  Plugin file of the row.
	 * @return array<int,string>
	 */
	public function row_meta( $links, $file ) {
		if ( plugin_basename( DOWILO_FAKTUROWNIA_FILE ) !== $file || Settings::installed() ) {
			return $links;
		}
		$links[] = sprintf(
			'<a href="%s" target="_blank" rel="noopener" style="color:#0f7f6e;font-weight:600;"><strong>%s</strong></a>',
			esc_url( 'https://dowilo.pl/wtyczki/fakturownia-woocommerce-pro/' ),
			esc_html__( 'Pro version', 'dowilo-integration-for-fakturownia' )
		);
		return $links;
	}

	/**
	 * The preview needs the plugin stylesheet on the product screen.
	 *
	 * @return void
	 */
	public function enqueue_product_style() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( $screen && 'product' === $screen->id && ! Settings::installed() ) {
			wp_enqueue_style( 'dowilo-fakturownia-admin', DOWILO_FAKTUROWNIA_URL . 'assets/css/admin.css', array(), DOWILO_FAKTUROWNIA_VERSION );
		}
	}

	/**
	 * One quiet line under the invoice in the order box.
	 *
	 * @return void
	 */
	public function render_order_preview() {
		if ( Settings::installed() ) {
			return;
		}

		echo '<p class="dwl-box__preview">';
		self::hint( __( 'Automation, proforma invoices, receipts, bills, corrections, sending the PDF by e-mail and many more features', 'dowilo-integration-for-fakturownia' ) );
		echo '</p>';
	}

	/**
	 * One quiet line on the product screen.
	 *
	 * @return void
	 */
	public function render_product_preview() {
		if ( Settings::installed() ) {
			return;
		}

		echo '<div class="options_group"><p class="form-field dwl-product-hint">';
		self::hint( __( 'GTU code, PKWiU, unit of measure, lump sum rate and Fakturownia product ID', 'dowilo-integration-for-fakturownia' ) );
		echo '</p></div>';
	}

	/**
	 * Names of what Pro adds, followed by a link.
	 *
	 * @param string $names What is available in Pro.
	 * @return void
	 */
	private static function hint( $names ) {
		$link = '<a href="' . esc_url( Settings::info_url() ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'See the Pro version', 'dowilo-integration-for-fakturownia' ) . '</a>';

		/**
		 * Link after the line about Pro features. An installed add-on points to its licence instead.
		 *
		 * @param string $link HTML link.
		 */
		$link = (string) apply_filters( 'dowilo_fakturownia_pro_hint_link', $link );

		echo esc_html( $names ) . ' &middot; ' . wp_kses(
			$link,
			array(
				'a' => array(
					'href'   => array(),
					'target' => array(),
					'rel'    => array(),
				),
			)
		);
	}
}
