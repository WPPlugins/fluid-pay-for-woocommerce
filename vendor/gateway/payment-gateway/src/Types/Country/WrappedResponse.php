<?php declare(strict_types=1);

namespace PaymentGateway\Types\Country;

use PaymentGateway\Types\HeaderResponse;

class WrappedResponse extends \PaymentGateway\Types\WrappedResponse {
	/**
	 * @var  Country[]
	 */
	public array $data;
	/**
	 * @implements HeaderResponse[]
	 */
	public array $headers;
}
