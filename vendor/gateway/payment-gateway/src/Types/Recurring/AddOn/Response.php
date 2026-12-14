<?php declare(strict_types=1);

namespace PaymentGateway\Types\Recurring\AddOn;

class Response {
	public string $id;
	//public AddOnCreateRequest
	public ?string $created_at;
	public ?string $updated_at;
}
