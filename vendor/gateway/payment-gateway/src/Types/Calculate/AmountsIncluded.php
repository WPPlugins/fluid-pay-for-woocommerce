<?php

namespace PaymentGateway\Types\Calculate;

class AmountsIncluded {
	public ?int $shipping_amount;
	/**
	 * @var int[]|null
	 */
	public ?array $addon_amounts;
	/**
	 * @var int[]|null
	 */
	public ?array $discount_amounts;
	public ?int $discount_amount;
	public ?int $duty_amount;
	public ?int $tip_amount;
	/**
	 * @var int[]|null
	 */
	public ?array $additional_amounts;
	public ?int $tax_amount;
	public ?int $national_tax_amount;
	public ?int $local_tax_amount;
	public ?int $service_fee;
	public ?int $surcharge;
}
