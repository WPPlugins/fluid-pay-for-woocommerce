<?php

namespace PaymentGateway\Types\Lookup\Bin;

use PaymentGateway\Types\Jsonable;

class Request {
	use Jsonable;

	public string $type;
	public string $type_id;
	public string $bin;
	public string $state;
}
