<?php declare(strict_types=1);

namespace PaymentGateway\Types\Calculate;

use PaymentGateway\Types\LineItem\LineItem;

class Response {
	/**
	 * @implements LineItem[]|null
	 */
	public ?array $line_items;
	public ?int $shipping_amount;
	public ?int $discount_amount;
	public ?int $freight_amount;
	public ?int $addon_amount;
	public ?int $duty_amount;
	public ?int $tip_amount;
	/**
	 * @var AmountsAdditional[]|null
	 */
	public ?array $additional_amounts;
	public ?int $tax_amount;
	public ?int $national_tax_amount;
	public ?int $local_tax_amount;
	public ?int $service_fee;
	public ?int $surcharge;
	public ?string $processor_id;
	public ?string $payment_method;
	public AmountsIncluded $included_amounts;
	/**
	 * Net amount of the transaction
	 *
	 * @var int|null
	 */
	public ?int $subtotal;
	/**
	 * Net amount of the transaction, plus additional amounts
	 *
	 * @var int|null
	 */
	public ?int $amount;
	/**
	 * The sum of the AdditionalAmounts
	 *
	 * @var int|null
	 */
	public ?int $additional_total;
	/**
	 * Gross amount of the transaction, plus additional amounts, plus service fee
	 *
	 * @var int|null
	 */
	public ?int $total;
	public AmountsConsumerChoiceCalculated $consumer_choice_calculated;
	/**
	 * enabled admin flags and/or merchant permissions
	 */
	public AmountsFeatures $features;
	public AmountsDisplay $display;
	public AmountsDisclaimer $disclaimer;
	public bool $tax_exempt;
}
