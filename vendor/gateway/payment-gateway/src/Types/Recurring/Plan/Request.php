<?php declare(strict_types=1);

namespace PaymentGateway\Types\Recurring\Plan;

use PaymentGateway\Types\Jsonable;

class Request {
	use Jsonable;

	public string $name;
	public string $description;
	public int $amount;
	public ?string $currency;
	public int $billing_cycle_interval;
	public string $billing_frequency;
	public string $billing_days;
	public int $duration;
	/**
	 * @var \PaymentGateway\Types\Recurring\AddOn\Request[]
	 */
	public array $add_ons;
	/**
	 * @var \PaymentGateway\Types\Recurring\Discount\Request[]
	 */
	public array $discounts;
	public bool $update_subscriptions;
}
