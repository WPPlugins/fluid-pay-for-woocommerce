<?php declare(strict_types=1);

namespace PaymentGateway\Types\Recurring\Subscription;

use PaymentGateway\Types\HeaderResponse;

class SubscriptionNextBillDatesWrappedResponse extends \PaymentGateway\Types\WrappedResponse {
	public array $data;
	/**
	 * @implements HeaderResponse[]
	 */
	public array $headers;
}