<?php

namespace PaymentGateway\Types\Lookup\Fee;

use PaymentGateway\Types\Jsonable;
use PaymentGateway\Types\Transaction\PaymentAdjustmentRequest;

class Request {
	use Jsonable;

	public string $type;
	public string $type_id;
	public string $state;
	public string $bin;
	public string $payment_method;
	public int $base_amount;
	public string $processor_id;
	public PaymentAdjustmentRequest $surcharge;
	public bool $stored_customer;
	public string $customer_id;
	public string $payment_id;
}
