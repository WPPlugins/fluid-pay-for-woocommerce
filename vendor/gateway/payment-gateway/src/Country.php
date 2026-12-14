<?php declare(strict_types=1);

namespace PaymentGateway;

use JsonMapper_Exception;
use PaymentGateway\Exceptions\GatewayException;
use PaymentGateway\Http\Client\Curl;
use PaymentGateway\Types\Country\WrappedResponse;

class Country {
	/**
	 * @param bool $response_headers
	 *
	 * @return WrappedResponse
	 * @throws JsonMapper_Exception
	 * @throws GatewayException
	 */
	public function countries( bool $response_headers = false ): WrappedResponse {
		$c = new Curl( '/api/const/country' );
		return WrappedResponse::from_json( $c->request( $response_headers ) );
	}

	/**
	 * @param      $country_code
	 * @param bool $response_headers
	 *
	 * @return \PaymentGateway\Types\State\WrappedResponse
	 * @throws JsonMapper_Exception
	 * @throws GatewayException
	 */
	public function states( $country_code, bool $response_headers = false ): Types\State\WrappedResponse {
		$c = new Curl( '/api/const/country/state?country=' . $country_code );
		return \PaymentGateway\Types\State\WrappedResponse::from_json( $c->request( $response_headers ) );
	}
}
