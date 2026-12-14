<?php declare(strict_types=1);

namespace PaymentGateway\Types\Transaction;

use PaymentGateway\Types\Address\Address;
use PaymentGateway\Types\Jsonable;
use PaymentGateway\Types\LineItem\LineItem;
use PaymentGateway\Types\Transaction\Additional\Amounts;
use PaymentGateway\Types\Transaction\Descriptor\Descriptor;
use PaymentGateway\Types\Transaction\Processor\ProcessorSpecific;

class Request {
	use Jsonable;

	public string $idempotency_key;
	public ?int $idempotency_time;
	public string $type;
	public string $source;
	public ?bool $tax_exempt;
	public string $currency;
	public string $description;
	public string $order_id;
	public string $po_number;
	public string $ip_address;
	public ?bool $email_receipt;
	public string $email_address;
	public string $processor_id;
	public ?bool $allow_partial_payment;
	public ?bool $create_vault_record;
	public string $vault_record_id_format;

	public string $vendor_id;

	// Amounts
	public ?int $base_amount;
	public ?int $amount;
	public ?int $tax_amount;
	public ?int $service_fee;
	public ?int $shipping_amount;
	public ?int $surcharge;
	public ?int $discount_amount;

	// Level 3 related
	public ?int $national_tax_amount;
	public ?int $duty_amount;
	public string $ship_from_postal_code;
	public string $summary_commodity_code;
	public string $merchant_vat_registration_number;
	public string $customer_vat_registration_number;

	public PaymentAdjustmentRequest $payment_adjustment;
	public Amounts $additional_amounts;

	// Payment method
	public PaymentMethod\Request $payment_method;

	public string $iias_status;

	// Card On File
	public string $card_on_file_indicator;
	public string $initiated_by;
	public string $initial_transaction_id;
	public string $stored_credential_indicator;

	public Address $billing_address;
	public Address $shipping_address;

	public ProcessorSpecific $processor_specific;
	public array $custom_fields; // type is map[string][]string
	public string $group_name;
	public Descriptor $descriptor;

	/**
	 * @var LineItem[]
	 */
	public array $line_items;
	public array $fingerprint; // type is map[string]interface{}
	public ?bool $bypass_rule_engine;
	public ?bool $void_on_success;

	public string $billing_method;
	public string $industry;
	public string $mcc;

	public \PaymentGateway\Types\Calculate\Response $amounts;
}
