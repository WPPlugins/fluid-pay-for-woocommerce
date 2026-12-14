<?php declare(strict_types=1);

namespace PaymentGateway\Types\User;

class MerchantNotifications {
	public bool $transaction_receipts;
	public bool $settlement_reports;
	public bool $triggered_rules;
	public bool $security_alerts;
}
