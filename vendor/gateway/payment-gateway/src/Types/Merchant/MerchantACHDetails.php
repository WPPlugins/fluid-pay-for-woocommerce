<?php declare(strict_types=1);

namespace PaymentGateway\Types\Merchant;

class MerchantACHDetails {
	public string $type;
	public string $routing_number;
	public string $account_number;
	public string $masked_account_number;
	public string $account_type;
}
