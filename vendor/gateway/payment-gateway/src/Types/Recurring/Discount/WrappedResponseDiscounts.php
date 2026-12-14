<?php declare(strict_types=1);

namespace PaymentGateway\Types\Recurring\Discount;

use PaymentGateway\Types\HeaderResponse;

class WrappedResponseDiscounts extends \PaymentGateway\Types\WrappedResponse {
	/**
	 * @var Response[]
	 */
	public array $data;
	/**
	 * @implements HeaderResponse[]
	 */
	public array $headers;
}
