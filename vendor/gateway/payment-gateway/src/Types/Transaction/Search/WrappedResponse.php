<?php declare(strict_types=1);

namespace PaymentGateway\Types\Transaction\Search;

use PaymentGateway\Types\HeaderResponse;

class WrappedResponse extends \PaymentGateway\Types\WrappedResponse {
	/**
	 * @var \PaymentGateway\Types\Transaction\Response[]
	 */
	public array $data;
	/**
	 * @implements HeaderResponse[]
	 */
	public array $headers;
}
