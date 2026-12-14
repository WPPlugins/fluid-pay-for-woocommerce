<?php declare( strict_types=1 );

namespace FpPmGwWc\Gateway;

defined( 'ABSPATH' ) || exit;

use PaymentGateway\Exceptions\GatewayException;

// The gateway-calculated total differs from the WooCommerce order total, so nothing was charged.
class AmountMismatchException extends GatewayException {
}
