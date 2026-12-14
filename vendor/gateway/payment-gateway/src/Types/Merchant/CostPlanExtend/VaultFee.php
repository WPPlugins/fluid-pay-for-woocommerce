<?php declare(strict_types=1);

namespace PaymentGateway\Types\Merchant\CostPlanExtend;

class VaultFee {
	public int $customer_action;
	public int $payment_method_action;
	public int $address_action;
	public int $account_updater_action;
}
