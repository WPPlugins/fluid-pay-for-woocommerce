<?php declare(strict_types=1);

namespace PaymentGateway\Types\Recurring\Subscription;

use PaymentGateway\Types\Jsonable;

class SubscriptionNextBillDatesRequest {
	use Jsonable;

	public string $billing_frequency;
	public string $billing_days;
	public string $first_bill_date;
	public int $billing_cycle_interval;
	public int $duration;
	public bool $charge_on_day;
}