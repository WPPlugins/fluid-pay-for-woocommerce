<?php declare(strict_types=1);

namespace PaymentGateway\Types\Transaction\Refund;

use PaymentGateway\Types\Jsonable;

class Request {
	use Jsonable;

	public string $ip_address;
	public int $amount;
	public string $terminal_id;
	public string $print_receipt;
	public bool $signature_required;
	public string $vendor_id;
}
