<?php

namespace PaymentGateway\Types\Support;

use PaymentGateway\Types\Jsonable;

class Request {
	use Jsonable;

	public string $type;
	public array $files;
	public array $data;
}
