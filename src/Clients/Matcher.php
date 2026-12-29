<?php
/**
 * Decides which Fakturownia client card belongs to an order.
 *
 * @package Dowilo\Fakturownia
 */

namespace Dowilo\Fakturownia\Clients;

defined( 'ABSPATH' ) || exit;

/**
 * Pure matching rules, kept free of any HTTP so they are easy to test.
 *
 * Fakturownia searches names with LIKE, so the candidates it returns must be
 * checked here before one of them is reused.
 */
class Matcher {

	/**
	 * Pick the card for a buyer out of the cards Fakturownia returned.
	 *
	 * @param array<int,array<string,mixed>> $candidates Cards from the search.
	 * @param array<string,mixed>            $wanted     Client fields built from the order.
	 * @return array<string,mixed>|null The card, or null when a new one is needed.
	 */
	public static function pick( array $candidates, array $wanted ) {
		$is_private = isset( $wanted['company'] ) && false === $wanted['company'];
		$matches    = array();

		foreach ( $candidates as $card ) {
			if ( ! is_array( $card ) || ! isset( $card['id'] ) ) {
				continue;
			}

			if ( ! empty( $wanted['tax_no'] ) ) {
				if ( ! self::same_tax_number( isset( $card['tax_no'] ) ? $card['tax_no'] : '', $wanted['tax_no'] ) ) {
					continue;
				}
			} elseif ( ! empty( $wanted['name'] ) ) {
				if ( ! self::same_name( isset( $card['name'] ) ? $card['name'] : '', $wanted['name'] ) ) {
					continue;
				}

				// Private persons are told apart by their last name too. A card that
				// only holds the composed name has no last name, so that check is skipped.
				if ( ! empty( $wanted['last_name'] ) && ! empty( $card['last_name'] ) && self::normalize_name( $card['last_name'] ) !== self::normalize_name( $wanted['last_name'] ) ) {
					continue;
				}

				if ( $is_private && ! self::private_contact_matches( $card, $wanted ) ) {
					continue;
				}
			} else {
				continue;
			}

			$matches[] = $card;
		}

		if ( empty( $matches ) ) {
			return null;
		}

		if ( 1 === count( $matches ) || $is_private || ! empty( $wanted['tax_no'] ) ) {
			return $matches[0];
		}

		// Several companies share the name: only the one with the same e-mail or
		// phone is safe to reuse. Otherwise the document must not land on someone else's card.
		$email = self::normalize_email( isset( $wanted['email'] ) ? $wanted['email'] : '' );
		$phone = self::normalize_phone( isset( $wanted['phone'] ) ? $wanted['phone'] : '' );

		foreach ( $matches as $card ) {
			if ( '' !== $email && self::normalize_email( isset( $card['email'] ) ? $card['email'] : '' ) === $email ) {
				return $card;
			}
		}

		foreach ( $matches as $card ) {
			if ( '' !== $phone && self::normalize_phone( isset( $card['phone'] ) ? $card['phone'] : '' ) === $phone ) {
				return $card;
			}
		}

		return null;
	}

	/**
	 * Whether a card of a private person belongs to the buyer.
	 *
	 * A different e-mail means a different person. The phone number decides only
	 * when the card has no e-mail, and a card without any contact data is matched by name.
	 *
	 * @param array<string,mixed> $card   Card from Fakturownia.
	 * @param array<string,mixed> $wanted Client fields built from the order.
	 * @return bool
	 */
	public static function private_contact_matches( array $card, array $wanted ) {
		$order_email = self::normalize_email( isset( $wanted['email'] ) ? $wanted['email'] : '' );
		$card_email  = self::normalize_email( isset( $card['email'] ) ? $card['email'] : '' );
		$order_phone = self::normalize_phone( isset( $wanted['phone'] ) ? $wanted['phone'] : '' );
		$card_phone  = self::normalize_phone( isset( $card['phone'] ) ? $card['phone'] : '' );

		if ( '' !== $card_email ) {
			return '' !== $order_email && $order_email === $card_email;
		}

		if ( '' !== $card_phone ) {
			return '' !== $order_phone && $order_phone === $card_phone;
		}

		return true;
	}

	/**
	 * Compare names, ignoring accents, case and punctuation ("Sp. z o.o." = "Sp z oo").
	 *
	 * @param string $card_name   Name on the card.
	 * @param string $wanted_name Name from the order.
	 * @return bool
	 */
	public static function same_name( $card_name, $wanted_name ) {
		$card_name   = self::normalize_name( $card_name );
		$wanted_name = self::normalize_name( $wanted_name );

		if ( '' === $card_name || '' === $wanted_name ) {
			return false;
		}

		return $card_name === $wanted_name || self::loosen( $card_name ) === self::loosen( $wanted_name );
	}

	/**
	 * Compare tax numbers, ignoring spaces, dashes and case.
	 *
	 * @param string $card_tax_no   Number on the card.
	 * @param string $wanted_tax_no Number from the order.
	 * @return bool
	 */
	public static function same_tax_number( $card_tax_no, $wanted_tax_no ) {
		$card   = self::normalize_tax_number( $card_tax_no );
		$wanted = self::normalize_tax_number( $wanted_tax_no );

		return '' !== $card && $card === $wanted;
	}

	/**
	 * Lower-case a name, drop accents and collapse white space.
	 *
	 * @param string $name Name.
	 * @return string
	 */
	public static function normalize_name( $name ) {
		$name = remove_accents( (string) $name );
		$name = strtolower( $name );

		return trim( (string) preg_replace( '/\s+/u', ' ', $name ) );
	}

	/**
	 * Replace punctuation by spaces in an already normalised name.
	 *
	 * @param string $name Normalised name.
	 * @return string
	 */
	private static function loosen( $name ) {
		$name = preg_replace( '/[^\p{L}\p{N}]+/u', ' ', $name );

		return trim( (string) preg_replace( '/\s+/u', ' ', (string) $name ) );
	}

	/**
	 * Letters and digits of a tax number, upper-cased.
	 *
	 * @param string $value Tax number.
	 * @return string
	 */
	public static function normalize_tax_number( $value ) {
		return strtoupper( (string) preg_replace( '/[^0-9A-Za-z]/', '', (string) $value ) );
	}

	/**
	 * Lower-case, trimmed e-mail address.
	 *
	 * @param string $email E-mail address.
	 * @return string
	 */
	public static function normalize_email( $email ) {
		return strtolower( trim( (string) $email ) );
	}

	/**
	 * Last nine digits of a phone number (drops the country prefix).
	 *
	 * @param string $phone Phone number.
	 * @return string
	 */
	public static function normalize_phone( $phone ) {
		$digits = (string) preg_replace( '/\D/', '', (string) $phone );

		return strlen( $digits ) > 9 ? substr( $digits, -9 ) : $digits;
	}
}
