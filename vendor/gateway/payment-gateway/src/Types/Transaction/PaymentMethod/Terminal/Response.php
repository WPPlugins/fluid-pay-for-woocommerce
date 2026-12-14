<?php declare(strict_types=1);

namespace PaymentGateway\Types\Transaction\PaymentMethod\Terminal;

class Response {
	public ?string $id;
	public ?string $terminal_id;
	public ?string $terminal_description;
	public ?string $card_type;
	public ?string $payment_type;
	public ?string $entry_type;
	public ?string $first_four;
	public ?string $last_four;
	public ?string $masked_card;
	public ?string $cardholder_name;
	public ?string $auth_code;
	public ?int $response_code;
	public ?string $processor_response_text;
	public ?string $emv_aid;
	public ?string $emv_app_name;
	public ?string $emv_tvr;
	public ?string $emv_tsi;
	public ?string $signature_data;
}
