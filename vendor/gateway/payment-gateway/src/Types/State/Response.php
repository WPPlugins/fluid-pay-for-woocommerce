<?php

namespace PaymentGateway\Types\State;

use PaymentGateway\Types\Jsonable;

class Response {
	use Jsonable;

	public string $country_code;
	/**
	 * @var  State[]
	 */
	public array $states;
}
