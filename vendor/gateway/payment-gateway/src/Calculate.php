<?php

namespace PaymentGateway;

use JsonMapper_Exception;
use PaymentGateway\Exceptions\GatewayException;
use PaymentGateway\Http\Client\Curl;
use PaymentGateway\Types\Calculate\Request;
use PaymentGateway\Types\Calculate\WrappedResponse;

class Calculate {
	/**
	 * @param Request $req
	 * @param bool    $response_headers
	 *
	 * @return WrappedResponse
	 * @throws JsonMapper_Exception
	 * @throws GatewayException
	 */
	public function calculate_amounts( Types\Calculate\Request $req, bool $response_headers = false ): Types\Calculate\WrappedResponse {
		$c = new Curl( '/api/calculate/amounts', 'post', $req->to_json() );
		return Types\Calculate\WrappedResponse::from_json( $c->request( $response_headers ) );
	}
}
