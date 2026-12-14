<?php declare( strict_types=1 );

namespace FpPmGwWc\PaymentMethod;

defined( 'ABSPATH' ) || exit;

use FpPmGwWc\Constants;
use FpPmGwWc\Settings\Settings;

final class Card_Blocks extends AbstractBlocksMethod {
    protected $name = Constants::CARD_GATEWAY_ID;

    protected function load_settings(): array {
        return Settings::get_card_settings();
    }

    public function get_setting_link(): string {
        return admin_url( 'admin.php?page=wc-settings&tab=checkout&section=' . Constants::CARD_GATEWAY_ID );
    }
}
