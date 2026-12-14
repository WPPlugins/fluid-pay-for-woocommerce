<?php declare( strict_types=1 );

namespace FpPmGwWc\PaymentMethod;

defined( 'ABSPATH' ) || exit;

use FpPmGwWc\Constants;
use FpPmGwWc\Container;

final class ACH extends AbstractPaymentMethod {

    public function __construct( Container $c ) {
        parent::__construct( $c, __( 'ACH / eCheck', 'fluid-pay-for-woocommerce' ) );
    }

    public function get_method_id(): string {
        return Constants::ACH_GATEWAY_ID;
    }

    public function get_transaction_type(): string {
        return 'ach';
    }
}
