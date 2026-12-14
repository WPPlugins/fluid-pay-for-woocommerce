<?php declare(strict_types=1);

namespace PaymentGateway\Types\Merchant\CostPlanExtend;

class MonthlyFee {
	public int $per_processor_settings;
	public int $per_device;
	public int $dual_pricing_license;
	public int $emv;
	public int $pax_semi;
	public int $rule_engine;
	public int $rule_engine_community_rules;
	public int $vault;
	public int $line_items_advanced_fields;
	public int $card_sync;
	public int $account_updater;
}
