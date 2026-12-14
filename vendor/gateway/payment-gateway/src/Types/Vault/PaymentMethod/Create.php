<?php declare(strict_types=1);

namespace PaymentGateway\Types\Vault\PaymentMethod;

use PaymentGateway\Types\Jsonable;

class Create {
	use Jsonable;

	public ?Card $card;
	public ?ACH $ach;
	public ?string $token;
}
