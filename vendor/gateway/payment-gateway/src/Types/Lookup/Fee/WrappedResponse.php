<?php

namespace PaymentGateway\Types\Lookup\Fee;

use PaymentGateway\Types\HeaderResponse;

class WrappedResponse extends \PaymentGateway\Types\WrappedResponse {

	public Response $data;
	/**
	 * @implements HeaderResponse[]
	 */
	public array $headers;
}
