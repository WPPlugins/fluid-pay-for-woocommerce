<?php declare(strict_types=1);

namespace PaymentGateway\Types\Transaction\Checkout;

class AddressesFor {
	public string $billing_address;
	public string $shipping_address;
}
