<?php declare(strict_types=1);

namespace PaymentGateway\Types;

class HeaderResponse {
	use Jsonable;

	public string $key;
	public string $value;
}
