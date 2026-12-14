<?php

namespace PaymentGateway\Types\CustomField;

use PaymentGateway\Types\HeaderResponse;

class WrappedResponse extends \PaymentGateway\Types\WrappedResponse {

	/**
	 * @var \PaymentGateway\Types\CustomField\Response[]
	 */
	public array $data;
	/**
	 * @implements HeaderResponse[]
	 */
	public array $headers;
}
