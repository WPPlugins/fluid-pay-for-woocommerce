<?php declare( strict_types=1 );

namespace FpPmGwWc;

defined( 'ABSPATH' ) || exit;

use FpPmGwWc\Logger\Logger;
use FpPmGwWc\Settings\Settings;
use PaymentGateway\Gateway;

class Container {
    public Logger $logger;

    public function get_active_gateway( ?string $sandbox_mode = null ): Gateway {
        $creds = Settings::get_active_credentials( Settings::environment_for( $sandbox_mode ) );

        return new Gateway( $creds['api_key'], $creds['api_url'] );
    }
}
