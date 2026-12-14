<?php declare(strict_types=1);

namespace PaymentGateway\Types\Vault\Customer;

class AddressCreateRequest {
	public string $record_id;
	public Address $address_create_request;
}
