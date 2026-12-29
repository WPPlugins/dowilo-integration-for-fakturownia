<?php
/**
 * A closable banner about the Pro add-on.
 *
 * Shown only on this plugin's settings, the order list and the plugin list, never once the add-on is installed.
 *
 * @package Dowilo\Fakturownia
 */

namespace Dowilo\Fakturownia\Admin;

use Dowilo\Fakturownia\Settings\Page;
use Dowilo\Fakturownia\Settings\ProPreview as Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Banner with "remind me later" and "do not show again".
 */
class ProBanner {

	const OPTION = 'dowilo_fakturownia_promo';
	const ACTION = 'dowilo_fakturownia_promo';

	/**
	 * Hook into WordPress.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_notices', array( $this, 'render' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_style' ) );
		add_action( 'admin_post_' . self::ACTION, array( $this, 'handle' ) );
	}

	/**
	 * Whether the banner belongs on the current screen for the current user.
	 *
	 * @return bool
	 */
	public static function visible() {
		// An installed add-on, licensed or not, needs no advertisement.
		if ( defined( 'DOWILO_FAKTUROWNIA_PRO_VERSION' ) || Settings::installed() || ! current_user_can( 'manage_woocommerce' ) ) {
			return false;
		}

		$hidden = get_option( self::OPTION, 0 );
		if ( 'forever' === $hidden || (int) $hidden > time() ) {
			return false;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen ) {
			return false;
		}

		// A single order has its own quiet line in the order box.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only tells the list from one order.
		if ( 'woocommerce_page_wc-orders' === $screen->id && isset( $_GET['action'] ) ) {
			return false;
		}

		return in_array( $screen->id, array( 'plugins', 'edit-shop_order', 'woocommerce_page_wc-orders' ), true )
			|| false !== strpos( $screen->id, Page::SLUG );
	}

	/**
	 * Stylesheet of the banner.
	 *
	 * @return void
	 */
	public function enqueue_style() {
		if ( self::visible() ) {
			wp_enqueue_style( 'dowilo-fakturownia-promo', DOWILO_FAKTUROWNIA_URL . 'assets/css/promo.css', array(), DOWILO_FAKTUROWNIA_VERSION );
		}
	}

	/**
	 * Print the banner.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! self::visible() ) {
			return;
		}

		$base = admin_url( 'admin-post.php?action=' . self::ACTION );
		?>
		<div class="notice dwl-promo">
			<img class="dwl-promo__mark" src="<?php echo esc_url( DOWILO_FAKTUROWNIA_URL . 'assets/img/mark.svg' ); ?>" alt="" width="34" height="34" />
			<div class="dwl-promo__copy">
				<p class="dwl-promo__title"><?php esc_html_e( 'More features and Fakturownia ⇄ WooCommerce automation in the Pro version', 'dowilo-integration-for-fakturownia' ); ?></p>
				<p class="dwl-promo__text"><?php esc_html_e( 'Invoices, proforma invoices, receipts and corrections issued automatically, the PDF sent by e-mail, warehouse sync and EU VAT rules.', 'dowilo-integration-for-fakturownia' ); ?></p>
			</div>
			<div class="dwl-promo__actions">
				<a class="dwl-promo__button" href="<?php echo esc_url( Settings::info_url() ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'See the Pro version', 'dowilo-integration-for-fakturownia' ); ?></a>
				<span class="dwl-promo__close">
					<a href="<?php echo esc_url( wp_nonce_url( $base . '&hide=month', self::ACTION ) ); ?>"><?php esc_html_e( 'Remind me in a month', 'dowilo-integration-for-fakturownia' ); ?></a>
					<a href="<?php echo esc_url( wp_nonce_url( $base . '&hide=forever', self::ACTION ) ); ?>"><?php esc_html_e( 'Do not show again', 'dowilo-integration-for-fakturownia' ); ?></a>
				</span>
			</div>
		</div>
		<?php
	}

	/**
	 * Remember the choice.
	 *
	 * @param string $choice "month" or "forever".
	 * @return void
	 */
	public static function hide( $choice ) {
		update_option( self::OPTION, 'forever' === $choice ? 'forever' : time() + MONTH_IN_SECONDS, true );
	}

	/**
	 * One of the two closing links was followed.
	 *
	 * @return void
	 */
	public function handle() {
		check_admin_referer( self::ACTION );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( '', '', array( 'response' => 403 ) );
		}

		self::hide( isset( $_GET['hide'] ) ? sanitize_key( wp_unslash( $_GET['hide'] ) ) : 'month' );

		$back = wp_get_referer();
		wp_safe_redirect( $back ? $back : admin_url( 'plugins.php' ) );
		exit;
	}
}
