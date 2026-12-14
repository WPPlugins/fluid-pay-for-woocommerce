<?php declare( strict_types=1 );

namespace FpPmGwWc\Helper;

defined( 'ABSPATH' ) || exit;

use Automattic\WooCommerce\Utilities\NumberUtil;

final class Formatter {
	public static function format_amount( $amount ): int {
		return (int) NumberUtil::round( \wc_add_number_precision( floatval( $amount ) ) );
	}

	public static function format_percentage( $percentage ): int {
		return intval( str_replace( '.', '', number_format( floatval( $percentage ), 3, '.', '' ) ) );
	}

	// Gateway amounts are always in cents.
	public static function denormalize_amount( $amount ): float {
		return round( floatval( $amount ) / 100, 2 );
	}

	public static function gen_uuid(): string {
		return sprintf(
			'%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
			wp_rand( 0, 0xffff ),
			wp_rand( 0, 0xffff ),
			wp_rand( 0, 0xffff ),
			wp_rand( 0, 0x0fff ) | 0x4000,
			wp_rand( 0, 0x3fff ) | 0x8000,
			wp_rand( 0, 0xffff ),
			wp_rand( 0, 0xffff ),
			wp_rand( 0, 0xffff )
		);
	}

	public static function format_numeric_id_to_string( int $id, $length = 17 ) {
		return str_pad( (string) $id, $length, '0', STR_PAD_LEFT );
	}

	public static function correlation_id_to_log( $headers, string $log_msg = '' ) {
		if ( isset( $headers ) ) {
			foreach ( $headers as $h ) {
				if ( strtolower( $h->key ) === 'x-correlation-id' ) {
					$log_msg .= ' CORRELATION ID: ' . $h->value;
					break;
				}
			}
		}
		return $log_msg;
	}
}
