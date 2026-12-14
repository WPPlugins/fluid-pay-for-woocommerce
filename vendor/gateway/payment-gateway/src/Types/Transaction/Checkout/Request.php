<?php declare(strict_types=1);

namespace PaymentGateway\Types\Transaction\Checkout;

use PaymentGateway\Types\Jsonable;
use PaymentGateway\Types\Vault\Customer\CreateRequest;
use PaymentGateway\Types\Vault\Customer\PaymentTypeCreateRequest;

class Request {
	use Jsonable;

	/**
	 * @var \PaymentGateway\Types\Transaction\Request[]
	 */
	public array $transactions;
	/**
	 * @var \PaymentGateway\Types\Recurring\Subscription\Request[]
	 */
	public array $subscriptions;
	public CreateRequest $customer_create;
	public PaymentTypeCreateRequest $payment_create;
	/**
	 * @var \PaymentGateway\Types\Vault\Customer\AddressCreateRequest[]
	 */
	public array $addresses;
	public AddressesFor $addresses_for;
	public \PaymentGateway\Types\Lookup\Fee\Request $fee_calculation;

	public function set_addresses( Addresses $addresses ) {
		$this->addresses = $addresses->get_items();
	}
}
