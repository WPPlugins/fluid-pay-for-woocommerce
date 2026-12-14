<?php declare(strict_types=1);

namespace PaymentGateway\Types\Transaction\Additional;

class HSAAmounts {
	public ?int $total;
	public ?int $rx_amount;
	public ?int $vision_amount;
	public ?int $clinic_amount;
	public ?int $dental_amount;
	public string $sku;
}
