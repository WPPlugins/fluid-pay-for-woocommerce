<?php declare(strict_types=1);

namespace PaymentGateway;

use JsonMapper_Exception;
use PaymentGateway\Exceptions\GatewayException;
use PaymentGateway\Http\Client\Curl;
use PaymentGateway\Types\HealthCheck\WrappedResponse;

class HealthCheck {
	/**
	 * @param bool $response_headers
	 *
	 * @return WrappedResponse
	 * @throws JsonMapper_Exception
	 * @throws GatewayException
	 */
	public function fphc( bool $response_headers = false ): WrappedResponse {
		$c = new Curl( '/api/fphc', 'get', null, [] );
		return WrappedResponse::from_json( $c->request( $response_headers ) );
	}

	/**
	 * @param bool $response_headers
	 *
	 * @return string
	 * @throws GatewayException
	 */
	public function fphc_public( bool $response_headers = false ): string {
		$c = new Curl( '/fphc' );
		return $c->request( $response_headers );
	}
}
