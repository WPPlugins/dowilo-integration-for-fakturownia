<?php
/**
 * Chooses the Fakturownia VAT symbol for order lines.
 *
 * @package Dowilo\Fakturownia
 */

namespace Dowilo\Fakturownia\Documents;

defined( 'ABSPATH' ) || exit;

/**
 * Symbols are the strings Fakturownia understands: "23", "8", "5", "0", "zw", "np".
 */
class TaxResolver {

	/**
	 * Plugin settings.
	 *
	 * @var array<string,mixed>
	 */
	private $settings;

	/**
	 * Create a resolver.
	 *
	 * @param array<string,mixed> $settings Plugin settings.
	 */
	public function __construct( array $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Symbol for a product line.
	 *
	 * @param \WC_Order_Item_Product $item    Order line.
	 * @param \WC_Product|false      $product Product (false when it was deleted).
	 * @return string
	 */
	public function for_item( $item, $product ) {
		if ( ! wc_tax_enabled() ) {
			return 'zw';
		}

		$tax_class = (string) $item->get_tax_class();
		if ( '' === $tax_class && $product ) {
			$tax_class = (string) $product->get_tax_class();
		}

		$mapped = $this->from_tax_class( $tax_class );

		return null !== $mapped ? $mapped : $this->from_amounts( (float) $item->get_total(), (float) $item->get_total_tax() );
	}

	/**
	 * Symbol for a shipping line.
	 *
	 * Shipping follows the goods: the highest standard rate among the product
	 * lines, or the shared symbol when every line is exempt.
	 *
	 * @param \WC_Order_Item_Shipping        $item      Shipping line.
	 * @param array<int,array<string,mixed>> $positions Product positions already built.
	 * @return string
	 */
	public function for_shipping( $item, array $positions ) {
		if ( ! wc_tax_enabled() ) {
			return 'zw';
		}

		$symbols = array();
		foreach ( $positions as $position ) {
			if ( isset( $position['tax'] ) ) {
				$symbols[] = (string) $position['tax'];
			}
		}

		foreach ( array( '23', '8', '5' ) as $standard ) {
			if ( in_array( $standard, $symbols, true ) ) {
				return $standard;
			}
		}

		$unique = array_unique( $symbols );
		if ( 1 === count( $unique ) && in_array( $unique[0], array( 'zw', 'np', '0' ), true ) ) {
			return $unique[0];
		}

		return $this->from_amounts( (float) $item->get_total(), (float) $item->get_total_tax() );
	}

	/**
	 * Symbol for a fee line.
	 *
	 * @param \WC_Order_Item_Fee $item Fee line.
	 * @return string
	 */
	public function for_fee( $item ) {
		if ( ! wc_tax_enabled() ) {
			return 'zw';
		}

		return $this->from_amounts( (float) $item->get_total(), (float) $item->get_total_tax() );
	}

	/**
	 * Symbol configured for a WooCommerce tax class, or null when none is mapped.
	 *
	 * The standard class (empty slug) is never mapped.
	 *
	 * @param string $tax_class Tax class slug.
	 * @return string|null
	 */
	private function from_tax_class( $tax_class ) {
		if ( '' === $tax_class ) {
			return null;
		}

		$map = array(
			'tax_class_zero' => '0',
			'tax_class_zw'   => 'zw',
			'tax_class_np'   => 'np',
		);

		foreach ( $map as $setting => $symbol ) {
			if ( isset( $this->settings[ $setting ] ) && '_none_' !== $this->settings[ $setting ] && $this->settings[ $setting ] === $tax_class ) {
				return $symbol;
			}
		}

		return null;
	}

	/**
	 * Symbol worked out from what WooCommerce charged.
	 *
	 * @param float $net Line total without tax.
	 * @param float $tax Tax charged on the line.
	 * @return string
	 */
	public function from_amounts( $net, $tax ) {
		if ( $net > 0 && $tax > 0 ) {
			$rate = ( $tax / $net ) * 100;

			if ( $rate >= 22 && $rate <= 24 ) {
				return '23';
			}
			if ( $rate >= 7 && $rate <= 9 ) {
				return '8';
			}
			if ( $rate >= 4 && $rate <= 6 ) {
				return '5';
			}
			if ( $rate < 1 ) {
				return '0';
			}
		} elseif ( $net > 0 ) {
			return '0';
		}

		return '23';
	}

	/**
	 * Gross amount of a net amount for a symbol.
	 *
	 * @param float  $net    Net amount.
	 * @param string $symbol VAT symbol.
	 * @return float
	 */
	public static function gross( $net, $symbol ) {
		$rate = is_numeric( $symbol ) ? (float) $symbol : 0.0;

		return round( $net * ( 1 + $rate / 100 ), 2 );
	}
}
