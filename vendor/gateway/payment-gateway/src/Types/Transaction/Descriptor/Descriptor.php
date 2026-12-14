<?php declare(strict_types=1);

namespace PaymentGateway\Types\Transaction\Descriptor;

class Descriptor {
	public string $name;
	public string $address;
	public string $city;
	public string $state;
	public string $postal_code;
	public string $email;
	public string $phone;
	public string $statement_descriptor;
}
