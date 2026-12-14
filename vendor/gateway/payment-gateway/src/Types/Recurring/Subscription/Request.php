<?php declare(strict_types=1);

namespace PaymentGateway\Types\Recurring\Subscription;

use PaymentGateway\Types\Jsonable;
use PaymentGateway\Types\Tokenizer\ExtendedTokenData;

class Request {
	use Jsonable;

	public string $plan_id;
	public string $description;
	public CustomerRequest $customer;
	public ExtendedTokenData $token_data;
	public int $amount;
	public ?string $currency;
	public int $billing_cycle_interval;
	public string $billing_frequency;
	public string $billing_days;
	public int $duration;
	public string $next_bill_date;
	/**
	 * @var \PaymentGateway\Types\Recurring\AddOn\Request[]
	 */
	public array $add_ons;
	/**
	 * @var \PaymentGateway\Types\Recurring\Discount\Request[]
	 */
	public array $discounts;
	public string $processor_id;
}
