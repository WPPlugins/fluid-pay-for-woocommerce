<?php declare(strict_types=1);

namespace PaymentGateway\Types\Vault;

use PaymentGateway\Types\HeaderResponse;

class WrappedResponse extends \PaymentGateway\Types\WrappedResponse {
	public Record $data;
	/**
	 * @implements HeaderResponse[]
	 */
	public array $headers;
}
