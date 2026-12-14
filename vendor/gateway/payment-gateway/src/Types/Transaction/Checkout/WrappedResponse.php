<?php declare(strict_types=1);

namespace PaymentGateway\Types\Transaction\Checkout;

use PaymentGateway\Types\HeaderResponse;

class WrappedResponse extends \PaymentGateway\Types\WrappedResponse {
	public Response $data;
	/**
	 * @implements HeaderResponse[]
	 */
	public array $headers;
}
