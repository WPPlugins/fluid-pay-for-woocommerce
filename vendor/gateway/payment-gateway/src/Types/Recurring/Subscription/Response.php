<?php declare(strict_types=1);

namespace PaymentGateway\Types\Recurring\Subscription;

use PaymentGateway\Types\Jsonable;

class Response {
	use Jsonable;

	public string $id;
	public string $plan_id;
	public string $status;
	public string $description;
	public CustomerResponse $customer;
	public string $customer_name;
	public int $amount;
	public string $currency;
	public string $processor_id;
	public int $total_adds;
	public int $total_discounts;
	public int $billing_cycle_interval;
	public string $billing_frequency;
	public string $billing_days;
	public int $duration;
	public string $next_bill_date;
	/**
	 * @var \PaymentGateway\Types\Recurring\AddOn\Response[]|null
	 */
	public ?array $add_ons;
	/**
	 * @var \PaymentGateway\Types\Recurring\Discount\Response[]|null
	 */
	public ?array $discounts;
	public ?string $created_at;
	public ?string $updated_at;
}
