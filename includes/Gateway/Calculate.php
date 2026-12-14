<?php declare( strict_types=1 );

namespace FpPmGwWc\Gateway;

defined( 'ABSPATH' ) || exit;

use FpPmGwWc\Container;
use FpPmGwWc\Settings\Settings;
use JsonMapper_Exception;
use PaymentGateway\Exceptions\GatewayException;
use PaymentGateway\Types\Calculate\Request;
use PaymentGateway\Types\Calculate\Response;

class Calculate {

    private Container $c;

    public function __construct( Container $c ) {
        $this->c = $c;
    }

    public function calculate( Request $req, ?string $environment = null ): ?Response
    {
        try {
            $gateway = $this->c->get_active_gateway( $environment !== null ? Settings::environment_to_sandbox_mode_flag( $environment ) : null );
            $this->c->logger->info( 'Amount calculation req: ' . $req->to_safe_json() );
            $res = $gateway->calculate->calculate_amounts( $req );
            $this->c->logger->info( 'Amount calculation res: ' . json_encode( $res->data ) );
            return $res->data;
        } catch ( JsonMapper_Exception | GatewayException $e ) {
            $this->c->logger->error( $e->getMessage() );
        }
        return null;
    }
}
