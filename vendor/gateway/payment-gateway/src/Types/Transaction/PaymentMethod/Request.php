<?php declare(strict_types=1);

namespace PaymentGateway\Types\Transaction\PaymentMethod;

use PaymentGateway\Types\Transaction\PaymentMethod\CustomerToken\CustomerToken;
use PaymentGateway\Types\Transaction\PaymentMethod\Plaid\Plaid;

class Request {
	public Card\Request $card;
	public ACH\Request $ach;
	public Terminal\Request $terminal;
	public CustomerToken $customer;
	public ?string $token;
	public Plaid $plaid;
	// TODO
	//public *applepayTypes.Request  $apple_pay_token,omitempty
	//public *googlepayTypes.Request $google_pay_token,omitempty
	//public *apmTypes.Request       $apm,omitempty
	//public *cashTypes.Request      $cash,omitempty
}
