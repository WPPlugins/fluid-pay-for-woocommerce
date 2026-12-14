<?php declare(strict_types=1);

namespace PaymentGateway\Types\Transaction\Search;

use PaymentGateway\Types\Jsonable;

class Response {
	use Jsonable;

	public string $status;
	public string $msg;
	/**
	 * @var \PaymentGateway\Types\Transaction\Response[] $data
	 */
	public array $data;
}
