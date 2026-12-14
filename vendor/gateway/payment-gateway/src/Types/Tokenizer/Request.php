<?php

namespace PaymentGateway\Types\Tokenizer;

use PaymentGateway\Types\Address\Address;
use PaymentGateway\Types\Jsonable;

class Request {
	use Jsonable;

	public string $tsid;
	public string $setup_intent;
	public \PaymentGateway\Types\Transaction\PaymentMethod\Request $payment_method;
	public array $fingerprint;
	public Address $billing_address;
	public Address $shipping_address;
}
