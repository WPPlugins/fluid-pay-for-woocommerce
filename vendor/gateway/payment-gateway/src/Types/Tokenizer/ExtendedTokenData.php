<?php

namespace PaymentGateway\Types\Tokenizer;

use PaymentGateway\Types\Address\Address;
use PaymentGateway\Types\Jsonable;

class ExtendedTokenData {
	use Jsonable;

	public string $token;
	public Address $billing_address;
	public Address $shipping_address;
}
