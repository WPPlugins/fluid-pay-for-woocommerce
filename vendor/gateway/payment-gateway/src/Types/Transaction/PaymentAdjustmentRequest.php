<?php declare(strict_types=1);

namespace PaymentGateway\Types\Transaction;

class PaymentAdjustmentRequest {
	public int $value;
	public string $type;
}
