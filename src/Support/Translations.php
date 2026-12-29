<?php
/**
 * Translation loading.
 *
 * Language packs delivered by WordPress.org are used whenever they exist.
 * The catalogue shipped in /languages is only a fallback for installs that
 * have no language pack (for example a manual upload).
 *
 * @package Dowilo\Fakturownia
 */

namespace Dowilo\Fakturownia\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Loads the bundled translations at the right moment.
 */
class Translations {

	const DOMAIN = 'dowilo-integration-for-fakturownia';

	/**
	 * Hook into WordPress.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'init', array( $this, 'load_bundled_catalogue' ), 1 );
	}

	/**
	 * Load /languages/<domain>-<locale>.mo when no language pack is installed.
	 *
	 * @return void
	 */
	public function load_bundled_catalogue() {
		$locale = determine_locale();

		$pack_dir = trailingslashit( WP_LANG_DIR ) . 'plugins/';
		if ( file_exists( $pack_dir . self::DOMAIN . '-' . $locale . '.mo' ) || file_exists( $pack_dir . self::DOMAIN . '-' . $locale . '.l10n.php' ) ) {
			return;
		}

		$bundled = DOWILO_FAKTUROWNIA_DIR . 'languages/' . self::DOMAIN . '-' . $locale . '.mo';
		if ( is_readable( $bundled ) ) {
			load_textdomain( self::DOMAIN, $bundled, $locale );
		}
	}
}
