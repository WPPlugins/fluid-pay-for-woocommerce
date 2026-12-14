<?php
declare(strict_types=1);

namespace PaymentGateway\Types\Webhook;

use PaymentGateway\Types\HeaderResponse;

class WrappedResponseWebhooks extends \PaymentGateway\Types\WrappedResponse {
	/**
	 * @var Response[]
	 */
	public array $data;
	/**
	 * @implements HeaderResponse[]
	 */
	public array $headers;
}