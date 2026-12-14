<?php declare(strict_types=1);

namespace PaymentGateway\Types\Transaction\PaymentMethod\Terminal;

class Request {
	public string $id;
	public string $expiration_date;
	public string $cvc;
	public string $print_receipt;
	public ?bool $signature_required;
	public ?int $clerk_id;
	public ?bool $debit;
	public string $ebt;
	public string $trace_num;
	public string $host_token;
}
