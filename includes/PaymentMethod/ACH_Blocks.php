<?php declare( strict_types=1 );

namespace FpPmGwWc\PaymentMethod;

defined( 'ABSPATH' ) || exit;

use FpPmGwWc\Constants;
use FpPmGwWc\Settings\Settings;

final class ACH_Blocks extends AbstractBlocksMethod {
    protected $name = Constants::ACH_GATEWAY_ID;

    protected function load_settings(): array {
        return Settings::get_ach_settings();
    }
}
