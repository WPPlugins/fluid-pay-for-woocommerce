<?php declare(strict_types=1);

namespace PaymentGateway\Types\Webhook;

class AvailableSubtypes {
	public bool $transaction_create;
	public bool $transaction_update;
	public bool $transaction_void;
	public bool $transaction_capture;
	public bool $transaction_settlement;
	public bool $transaction_automatic_account_updater_vault_update;
	public bool $transaction_automatic_account_updater_vault_iw;
	public bool $settlement_batch;
}
