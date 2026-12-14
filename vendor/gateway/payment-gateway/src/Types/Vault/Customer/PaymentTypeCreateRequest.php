<?php declare(strict_types=1);

namespace PaymentGateway\Types\Vault\Customer;

use PaymentGateway\Types\Vault\PaymentMethod\ACH;
use PaymentGateway\Types\Vault\PaymentMethod\Card;

class PaymentTypeCreateRequest {
	public string $currency;
	public Card $card_create_request;
	public ACH $ach_create_request;
	public string $token_create_request;
	public string $record_id;
	public bool $validate_payment_method;
	public bool $make_default;
}
