<?php
/**
 * Logging through the WooCommerce logger.
 *
 * @package Dowilo\Fakturownia
 */

namespace Dowilo\Fakturownia\Support;

use Dowilo\Fakturownia\Settings\Options;

defined( 'ABSPATH' ) || exit;

/**
 * Writes to WooCommerce > Status > Logs (source "dowilo-fakturownia").
 */
class Logger {

	const SOURCE = 'dowilo-fakturownia';

	/**
	 * Log a failure. Always written.
	 *
	 * @param string $message Message.
	 * @return void
	 */
	public static function error( $message ) {
		self::write( 'error', $message, true );
	}

	/**
	 * Log something worth a look. Always written.
	 *
	 * @param string $message Message.
	 * @return void
	 */
	public static function warning( $message ) {
		self::write( 'warning', $message, true );
	}

	/**
	 * Log detail. Written only when detailed logging is switched on.
	 *
	 * @param string $message Message.
	 * @return void
	 */
	public static function debug( $message ) {
		self::write( 'debug', $message, false );
	}

	/**
	 * Remove the API token from a text before it is stored anywhere.
	 *
	 * @param string $text Text that may contain the token.
	 * @return string
	 */
	public static function redact( $text ) {
		$text  = (string) $text;
		$token = (string) Options::get( 'api_token' );

		if ( '' !== $token ) {
			$text = str_replace( $token, '[hidden]', $text );
		}

		$text = preg_replace( '/(api_token(?:=|"\s*:\s*"))[^&"\s]+/i', '$1[hidden]', $text );

		return (string) $text;
	}

	/**
	 * Send one entry to the logger.
	 *
	 * @param string $level       PSR-3 level.
	 * @param string $message     Message.
	 * @param bool   $always_log  Write even when detailed logging is off.
	 * @return void
	 */
	private static function write( $level, $message, $always_log ) {
		if ( ! $always_log && 'yes' !== Options::get( 'enable_debug_logging' ) ) {
			return;
		}

		if ( ! function_exists( 'wc_get_logger' ) ) {
			return;
		}

		wc_get_logger()->log( $level, self::redact( $message ), array( 'source' => self::SOURCE ) );
	}
}
