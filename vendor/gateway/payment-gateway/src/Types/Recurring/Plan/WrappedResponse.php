<?php declare(strict_types=1);

namespace PaymentGateway\Types\Recurring\Plan;

use PaymentGateway\Types\HeaderResponse;

class WrappedResponse extends \PaymentGateway\Types\WrappedResponse {
	public Response $data;
	/**
	 * @implements HeaderResponse[]
	 */
	public array $headers;
}
