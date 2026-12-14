<?php

namespace PaymentGateway\Types\Support;

use PaymentGateway\Types\HeaderResponse;

class WrappedResponse extends \PaymentGateway\Types\WrappedResponse {
	public Response $data;
	/**
	 * @implements HeaderResponse[]
	 */
	public array $headers;
}

