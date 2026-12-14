<?php declare(strict_types=1);

namespace PaymentGateway\Types\Vault\Customer;

class CreateRequest {
	public Create $customer_create;
	public bool $authorize_payment_method;
	public bool $validate_payment_method;
	public string $currency;
	public bool $cache_sensitive_data;
}
