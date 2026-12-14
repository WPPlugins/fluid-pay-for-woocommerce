<?php declare(strict_types=1);

namespace PaymentGateway\Types\Merchant;

class MerchantContact {
	public string $first_name;
	public string $last_name;
	public string $company;
	public string $address_line_1;
	public string $address_line_2;
	public string $city;
	public string $state;
	public string $postal_code;
	public string $country;
	public string $phone;
	public string $phone_ext;
	public string $fax;
	public string $email;
}
