<?php declare(strict_types=1);

namespace PaymentGateway\Types\LineItem;

class LineItem {
	public string $id;
	public string $status;
	public string $type;
	public string $name;
	public string $description;

	// Quantity
	public ?float $quantity;
	public ?float $quantity_shipped;

	// Misc
	public string $product_code;
	public string $commodity_code;
	public string $unit_of_measure;
	public string $alternate_tax_identifier;

	// Taxes
	public ?bool $taxable;
	public string $local_tax_rate;
	public ?int $local_tax;
	public string $national_tax_rate;
	public ?int $national_tax;
	public string $tax_rate;
	public ?int $tax_amount;

	// Amounts
	public ?int $discount_amount;
	public ?int $freight_amount;
	public ?int $unit_price;
	public string $discount_rate;
	public ?int $subtotal;
	public ?int $amount;
}
