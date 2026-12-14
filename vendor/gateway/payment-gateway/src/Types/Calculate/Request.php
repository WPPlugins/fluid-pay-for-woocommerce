<?php

namespace PaymentGateway\Types\Calculate;

use PaymentGateway\Types\Jsonable;
use PaymentGateway\Types\LineItem\LineItem;

class Request {
	use Jsonable;

	public ?string $processor_id;
	public TypedValue $processor_payment_adjustment;
	public ?string $payment_method;
	public ?string $transaction_type;
	public string $currency;
	public ?int $subtotal;
	public ?int $amount;
	public ?array $products;
	/**
	 * @var LineItem[]|null
	 */
	public ?array $line_items;
	public TypedValue $shipping_amount;
	/**
	 * @var TypedValue[]|null
	 */
	public ?array $addon_amount;
	/**
	 * @var TypedValue[]|null
	 */
	public ?array $discount_amount;
	public TypedValue $duty_amount;
	public TypedValue $tip_amount;
	/**
	 * @var AmountsAdditional[]|null
	 */
	public ?array $additional_amounts;
	/* $tax_amount comment:
	TaxOverrideAmount if valid, this means tax override is enabled and this tax has the higher priority otherwise we can calculate
	tax from the line items, but if line items are not taxable then we have to use the merchant's default tax rate */
	public TypedValue $tax_amount;
	public TypedValue $national_tax_amount;
	public TypedValue $local_tax_amount;
	public TypedValue $service_fee;
	public TypedValue $surcharge;
	public ?string $cc_bin;
	public ?string $customer_id;
	public ?string $payment_method_id;
	public ?string $token;
	public ?string $country;
	public ?string $state;
	public AmountsFlags $flags;
	public string $source;
	public AmountsMockEnvironment $mock_environment;
	public AmountsAdditionalParentInformation $additional_parent_information;
	public ?string $cc_type;
}
