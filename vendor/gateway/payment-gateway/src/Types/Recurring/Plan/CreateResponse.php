<?php

namespace PaymentGateway\Types\Recurring\Plan;

class CreateResponse {
	public string $id;
	public string $name;
	public string $description;
	public int $amount;
	public string $currency;
	public int $billing_cycle_interval;
	public string $billing_frequency;
	public string $billing_days;
	public int $total_add_ons;
	public int $total_discounts;
	public int $duration;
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
