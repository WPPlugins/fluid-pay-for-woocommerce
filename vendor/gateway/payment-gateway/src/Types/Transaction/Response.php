<?php declare(strict_types=1);

namespace PaymentGateway\Types\Transaction;

use PaymentGateway\Types\Address\Address;
use PaymentGateway\Types\Jsonable;

class Response {
	use Jsonable;

	public ?string $id;
	public ?string $user_id;
	public ?string $user_name;
	public ?string $merchant_id;
	public ?string $merchant_name;
	public ?string $idempotency_key;
	public ?int $idempotency_time;
	public ?string $type;
	public ?int $amount;
	public ?int $base_amount;
	public ?int $amount_authorized;
	public ?int $amount_captured;
	public ?int $amount_settled;
	public ?int $amount_refunded;
	public ?int $payment_adjustment;
	public ?int $tip_amount;
	public ?string $settlement_batch_id;
	public ?string $processor_id;
	public ?string $processor_type;
	public ?string $processor_name;
	public ?string $payment_method;
	public ?string $payment_type;
	public ?array $features;

	// Level 3 related
	public ?int $national_tax_amount;
	public ?int $duty_amount;
	public ?string $ship_from_postal_code;
	public ?string $summary_commodity_code;
	public ?string $merchant_vat_registration_number;
	public ?string $customer_vat_registration_number;

	public ?int $tax_amount;
	public ?bool $tax_exempt;
	public ?int $shipping_amount;
	public ?int $surcharge;
	public ?int $discount_amount;
	public ?int $service_fee;
	public ?string $currency;
	public ?string $description;
	public ?string $order_id;
	public ?string $po_number;
	public ?string $ip_address;
	public ?string $transaction_source;
	public ?bool $email_receipt;
	public ?string $email_address;
	private ?string $customer_id;
	public ?string $customer_payment_type;
	public ?string $customer_payment_id;
	public ?string $subscription_id;
	public ?string $referenced_transaction_id;
	public PaymentMethod\Response $response_body;

	// type is map[string][]string
	public ?array $custom_fields;
	// type is LineItem[]
	public ?array $line_items;

	public ?string $status;
	public ?string $response;
	public ?int $response_code;
	public ?Address $billing_address;
	public ?Address $shipping_address;

	public ?string $created_at;
	public ?string $updated_at;
	public ?string $captured_at;
	public ?string $settled_at;

	/**
	 * @return string|null
	 */
	public function get_customer_id(): ?string {
		return $this->customer_id;
	}

	/**
	 * @param string|null $customer_id
	 */
	public function set_customer_id( ?string $customer_id ): void {
		$this->customer_id = $customer_id;
	}
}
