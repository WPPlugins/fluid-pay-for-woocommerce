<?php

namespace PaymentGateway\Types\Support;

use PaymentGateway\Types\Jsonable;

class Response {
	use Jsonable;

	public string $type;
	public array $data;
	/**
	 * @var string[]
	 */
	public array $file_urls;

}
