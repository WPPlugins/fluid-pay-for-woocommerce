<?php declare(strict_types=1);

namespace PaymentGateway\Types\Merchant\CostPlanExtend;

class HouseACHFee {
	public int $application_fee;
	public int $monthly_fee;
	public int $sale;
	public int $sale_with_level2;
	public int $void;
	public int $refund;
	public int $credit;
	public int $return;
	public int $late_return;
	public int $large_ticket_amount;
	public int $large_ticket_discount_rate_percentage;
}
