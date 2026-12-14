<?php declare(strict_types=1);

namespace PaymentGateway;

use JsonMapper_Exception;
use PaymentGateway\Exceptions\GatewayException;
use PaymentGateway\Http\Client\Curl;
use PaymentGateway\Types\User\WrappedResponse;

class User {
	/**
	 * @param bool $response_headers
	 *
	 * @return WrappedResponse
	 * @throws JsonMapper_Exception
	 * @throws GatewayException
	 */
	public function get( bool $response_headers = false ): WrappedResponse {
		$c = new Curl( '/api/user', 'get', null, [] );
		return WrappedResponse::from_json( $c->request( $response_headers ) );
	}

	/**
	 * @param bool $response_headers
	 *
	 * @return Types\Merchant\WrappedResponse
	 * @throws JsonMapper_Exception
	 * @throws GatewayException
	 */
	public function merchant( bool $response_headers = false ): Types\Merchant\WrappedResponse {
		$c = new Curl( '/api/merchant', 'get' );
		return Types\Merchant\WrappedResponse::from_json( $c->request( $response_headers ) );
	}
}
