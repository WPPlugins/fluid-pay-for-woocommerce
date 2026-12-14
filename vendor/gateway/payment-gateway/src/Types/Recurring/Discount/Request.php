<?php declare(strict_types=1);

namespace PaymentGateway\Types\Recurring\Discount;

class Request {
	public string $id;
	public string $description;
	public ?int $amount;
	public ?int $percentage;
	public ?int $duration;
}
