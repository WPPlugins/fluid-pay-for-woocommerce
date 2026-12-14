<?php

namespace PaymentGateway\Types\Lookup\Fee;

use PaymentGateway\Types\Jsonable;
use PaymentGateway\Types\Transaction\PaymentAdjustmentRequest;

class Response {
	use Jsonable;

	public int $service_fee;
	public PaymentAdjustmentRequest $payment_adjustment;
	public int $requested_amount;
	public ?int $discount_amount;
	public ?int $surcharge;
}
