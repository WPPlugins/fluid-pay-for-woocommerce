<?php
declare(strict_types=1);

namespace PaymentGateway\Types\Recurring\Plan;

use PaymentGateway\Types\HeaderResponse;

class WrappedResponsePlans extends \PaymentGateway\Types\WrappedResponse {
	/**
	 * @var Response[]
	 */
	public array $data;
	/**
	 * @implements HeaderResponse[]
	 */
	public array $headers;
}
