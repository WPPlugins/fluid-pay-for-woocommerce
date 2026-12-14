<?php declare(strict_types=1);

namespace PaymentGateway\Types\Processor;

class WrappedResponse extends \PaymentGateway\Types\WrappedResponse {
	/**
	 * @implements Response[]
	 */
	public array $data;
	public string $status;
	public string $msg;
	public int $total_count;
}
