<?php

namespace PaymentGateway;

use JsonMapper_Exception;
use PaymentGateway\Exceptions\GatewayException;
use PaymentGateway\Http\Client\Curl;
use PaymentGateway\Types\CustomField\WrappedResponse;

class CustomField {

	/**
	 * @param bool $response_headers
	 *
	 * @return WrappedResponse
	 * @throws JsonMapper_Exception
	 * @throws GatewayException
	 */
	public function customfields( bool $response_headers = false ): WrappedResponse {
		$c = new Curl( '/api/customfields' );
		return WrappedResponse::from_json( $c->request( $response_headers ) );
	}

	/**
	 * @param      $merchant_id
	 * @param bool $response_headers
	 *
	 * @return WrappedResponse
	 * @throws \JsonMapper_Exception
	 * @throws \PaymentGateway\Exceptions\GatewayException
	 */
	public function merchant_customfields( $merchant_id, bool $response_headers = false ): WrappedResponse {
		$c = new Curl( '/api/customfields/' . $merchant_id );
		return WrappedResponse::from_json( $c->request( $response_headers ) );
	}
}
