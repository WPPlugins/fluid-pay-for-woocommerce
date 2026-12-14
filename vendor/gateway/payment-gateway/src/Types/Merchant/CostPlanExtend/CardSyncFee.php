<?php declare(strict_types=1);

namespace PaymentGateway\Types\Merchant\CostPlanExtend;

class CardSyncFee {
	public int $application_fee;
	public int $monthly_fee;
	public int $submission;
	public int $match;
}
