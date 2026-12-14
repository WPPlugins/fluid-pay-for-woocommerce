<?php

namespace PaymentGateway;

use JsonMapper_Exception;
use PaymentGateway\Exceptions\GatewayException;
use PaymentGateway\Http\Client\Curl;
use PaymentGateway\Types\Lookup\Bin\Request;
use PaymentGateway\Types\Lookup\Bin\WrappedResponse;

class Lookup {
	/**
	 * @param Request $req
	 * @param bool    $response_headers
	 *
	 * @return WrappedResponse
	 * @throws JsonMapper_Exception
	 * @throws GatewayException
	 */
	public function bin( Types\Lookup\Bin\Request $req, bool $response_headers = false ): Types\Lookup\Bin\WrappedResponse {
		$c = new Curl( '/api/lookup/bin', 'post', $req->to_json() );
		return Types\Lookup\Bin\WrappedResponse::from_json( $c->request( $response_headers ) );
	}

	/**
	 * @param Types\Lookup\Fee\Request $req
	 * @param bool                     $response_headers
	 *
	 * @return Types\Lookup\Fee\WrappedResponse
	 * @throws JsonMapper_Exception
	 * @throws GatewayException
	 */
	public function fee( Types\Lookup\Fee\Request $req, bool $response_headers = false ): Types\Lookup\Fee\WrappedResponse {
		$c = new Curl( '/api/lookup/fees', 'post', $req->to_json() );
		return Types\Lookup\Fee\WrappedResponse::from_json( $c->request( $response_headers ) );
	}
}
