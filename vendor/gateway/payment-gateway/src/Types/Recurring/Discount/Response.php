<?php declare(strict_types=1);

namespace PaymentGateway\Types\Recurring\Discount;

class Response {
	public string $id;
	public string $name;
	public string $description;
	public ?int $amount;
	public ?int $percentage;
	public int $duration;
	public ?string $created_at;
	public ?string $updated_at;
}
