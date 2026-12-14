<?php declare(strict_types=1);

namespace PaymentGateway\Types\Vault\PaymentMethod;

use PaymentGateway\Types\Jsonable;

class Token {
	use Jsonable;

	public string $token;
}
