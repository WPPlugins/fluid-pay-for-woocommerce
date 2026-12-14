<?php declare(strict_types=1);

namespace PaymentGateway\Types\Transaction\Search;

use PaymentGateway\Types\Jsonable;

class Request {
	use Jsonable;

	public QuerySearchParamString $transaction_or_order_id;
	public QuerySearchParamString $transaction_id;
	public QuerySearchParamString $user_id;
	public QuerySearchParamString $user_name;
	public QuerySearchParamString $type;
	public QuerySearchParamString $transaction_source;
	public QuerySearchParamString $ip_address;

	public QuerySearchParamInt $amount;
	public QuerySearchParamInt $amount_authorized;
	public QuerySearchParamInt $amount_captured;
	public QuerySearchParamInt $amount_settled;
	public QuerySearchParamInt $tax_amount;

	public QuerySearchParamString $po_number;
	public QuerySearchParamString $order_id;

	public QuerySearchParamString $settlement_batch_id;
	public QuerySearchParamString $currency_iso_code;
	public QuerySearchParamString $referenced_transaction_id;

	public QuerySearchParamString $payment_method;
	public QuerySearchParamString $payment_type;

	public QuerySearchParamString $status;
	public QuerySearchParamString $state;

	public QuerySearchParamString $processor_id;
	public QuerySearchParamString $processor_name;
	public QuerySearchParamString $terminal_id;
	public QuerySearchParamString $terminal_description;
	public QuerySearchParamString $subscription_id;

	public QuerySearchParamString $customer_id;

	public QuerySearchParamString $full_cc_number;
	public QuerySearchParamString $cc_last_four;
	public QuerySearchParamString $cc_first_six;

	public QuerySearchParamString $cc_digest;

	public QueryAddress $billing_address;
	public QueryAddress $shipping_address;

	/**
	 * @var QuerySearchParamString[]
	 */
	public array $custom_fields;

	public SearchDateRange $created_at;
	public SearchDateRange $updated_at;
	public SearchDateRange $captured_at;
	public SearchDateRange $settled_at;

	public int $limit;
	public int $offset;
}
