<?php declare(strict_types=1);

namespace PaymentGateway\Types\Transaction\PaymentMethod\Card;

class CardholderAuthentication {
	public string $condition;
	public string $eci;
	public string $cavv;
	public string $xid;
	public string $cryptogram;
	public string $version;
	public string $ds_transaction_id;
	public string $acs_transaction_id;
}
