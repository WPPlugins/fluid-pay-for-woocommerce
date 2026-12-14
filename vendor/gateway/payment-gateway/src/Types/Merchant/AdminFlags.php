<?php declare(strict_types=1);

namespace PaymentGateway\Types\Merchant;

class AdminFlags {
	public bool $per_processor_billing;
	public bool $cash_discount_enabled;
	public bool $surcharge_enabled;
	public bool $split_payment_adjustment;
	public bool $surcharge_fallback;
	public bool $generic_cash_discount;
	public bool $skip_billing;
	public bool $it_fallback;
	public bool $token_locking;
	public bool $debit_fallback;
}
