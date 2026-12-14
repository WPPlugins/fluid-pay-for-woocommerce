<?php declare(strict_types=1);

namespace PaymentGateway\Types\Vault\Customer;

class Address {
	public string $id;
	public string $first_name;
	public string $last_name;
	public string $company;
	public string $line_1;
	public string $line_2;
	public string $city;
	public string $state;
	public string $postal_code;
	public string $country;
	public string $phone;
	public string $fax;
	public string $email;
	public string $hash;
}
