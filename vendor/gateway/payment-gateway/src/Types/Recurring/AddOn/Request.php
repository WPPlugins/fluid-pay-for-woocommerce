<?php


namespace PaymentGateway\Types\Recurring\AddOn;

class Request {
	public string $id;
	public string $description;
	public ?int $amount;
	public ?int $percentage;
	public ?int $duration;
}
