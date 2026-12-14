<?php declare(strict_types=1);

namespace PaymentGateway\Types\Transaction\Checkout;

use PaymentGateway\Types\Vault\Customer\Address;
use PaymentGateway\Types\Vault\PaymentMethod\ACH;
use PaymentGateway\Types\Vault\PaymentMethod\Card;
use PaymentGateway\Types\Vault\Record;

class Response {
	/**
	 * @var \PaymentGateway\Types\Transaction\Response[]
	 */
	public array $transactions;
	/**
	 * @var \PaymentGateway\Types\Recurring\Subscription\Response[]
	 */
	public array $subscriptions;
	public Record $record;
	public Card $card;
	public ACH $ach;
	public Address $billing_address;
	public Address $shipping_address;
	public \PaymentGateway\Types\Lookup\Fee\Response $fee_calculation;
}
