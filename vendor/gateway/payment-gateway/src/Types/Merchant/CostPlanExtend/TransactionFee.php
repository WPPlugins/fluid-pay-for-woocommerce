<?php declare(strict_types=1);

namespace PaymentGateway\Types\Merchant\CostPlanExtend;

class TransactionFee {
	public int $auth;
	public int $capture;
	public int $sale;
	public int $void;
	public int $refund;
	public int $credit;
	public int $signature_capture;
	public int $rule_engine;
	public int $rule_engine_advanced;
	public int $line_items_advanced_fields;
}
