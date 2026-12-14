<?php

namespace PaymentGateway;

use JsonMapper_Exception;
use PaymentGateway\Exceptions\GatewayException;
use PaymentGateway\Http\Client\Curl;
use PaymentGateway\Types\Tokenizer\Request;
use PaymentGateway\Types\Tokenizer\WrappedResponse;

class Tokenizer {
	/**
	 * @param Request $req
	 * @param bool    $response_headers
	 *
	 * @return WrappedResponse
	 * @throws JsonMapper_Exception
	 * @throws GatewayException
	 */
	public function generate_token( Request $req, bool $response_headers = false ): WrappedResponse {
		$c = new Curl( '/api/tokenizer', 'post', $req->to_json() );
		return WrappedResponse::from_json( $c->request( $response_headers ) );
	}
}
