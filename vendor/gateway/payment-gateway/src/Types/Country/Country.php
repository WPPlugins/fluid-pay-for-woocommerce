<?php declare(strict_types=1);

namespace PaymentGateway\Types\Country;

use PaymentGateway\Types\Jsonable;

class Country {
	use Jsonable;

	public string $name;
	public string $code;
}
