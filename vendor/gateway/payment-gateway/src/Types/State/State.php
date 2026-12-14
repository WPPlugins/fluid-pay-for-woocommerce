<?php

namespace PaymentGateway\Types\State;

use PaymentGateway\Types\Jsonable;

class State {
	use Jsonable;

	public string $name;
	public string $code;
}
