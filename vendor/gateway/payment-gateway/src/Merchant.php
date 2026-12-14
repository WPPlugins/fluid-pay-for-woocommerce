<?php declare(strict_types=1);

namespace PaymentGateway;

use JsonMapper_Exception;
use PaymentGateway\Exceptions\GatewayException;
use PaymentGateway\Http\Client\Curl;
use PaymentGateway\Types\Processor\WrappedResponse;

class Merchant {
	/**
	 * @param string $merchant_id
	 * @param string $processor_id
	 * @param bool   $response_headers
	 *
	 * @return WrappedResponse
	 * @throws JsonMapper_Exception
	 * @throws GatewayException
	 */
	public function get_processor( string $merchant_id, string $processor_id, bool $response_headers = false ): WrappedResponse {
		$c = new Curl( '/api/merchant/' . $merchant_id . '/processor/' . $processor_id, 'get', null, [] );
		return WrappedResponse::from_json( $c->request( $response_headers ) );
	}

	/**
	 * @param string $merchant_id
	 * @param bool   $response_headers
	 *
	 * @return WrappedResponse
	 * @throws JsonMapper_Exception
	 * @throws GatewayException
	 */
	public function get_processors( string $merchant_id, bool $response_headers = false ): WrappedResponse {
		$c = new Curl( '/api/merchant/' . $merchant_id . '/processors', 'get', null, [] );
		return WrappedResponse::from_json( $c->request( $response_headers ) );
	}
}
