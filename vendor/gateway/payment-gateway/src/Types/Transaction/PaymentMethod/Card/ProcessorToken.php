<?php declare(strict_types=1);

namespace PaymentGateway\Types\Transaction\PaymentMethod\Card;

class ProcessorToken {
	public string $type;
	public string $token;
	public string $masked;
	public string $hash;
	public string $card_type;
	public string $expiration_date;
}
