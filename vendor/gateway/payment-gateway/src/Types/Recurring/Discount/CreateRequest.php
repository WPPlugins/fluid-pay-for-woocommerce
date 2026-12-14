<?php declare(strict_types=1);

namespace PaymentGateway\Types\Recurring\Discount;

use PaymentGateway\Types\Jsonable;

class CreateRequest {
	use Jsonable;

	public string $name;
	public string $description;
	public ?int $amount;
	public ?int $percentage;
	public int $duration;
}
