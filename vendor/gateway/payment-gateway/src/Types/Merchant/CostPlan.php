<?php declare(strict_types=1);

namespace PaymentGateway\Types\Merchant;

use PaymentGateway\Types\Merchant\CostPlanExtend\CardSyncFee;
use PaymentGateway\Types\Merchant\CostPlanExtend\DeviceFee;
use PaymentGateway\Types\Merchant\CostPlanExtend\HouseACHFee;
use PaymentGateway\Types\Merchant\CostPlanExtend\InvoicingFee;
use PaymentGateway\Types\Merchant\CostPlanExtend\MonthlyFee;
use PaymentGateway\Types\Merchant\CostPlanExtend\TerminalFee;
use PaymentGateway\Types\Merchant\CostPlanExtend\ThirdPartyAPIFee;
use PaymentGateway\Types\Merchant\CostPlanExtend\TransactionFee;
use PaymentGateway\Types\Merchant\CostPlanExtend\VaultFee;

class CostPlan {
	public int $setup_fee;
	public MonthlyFee $monthly_fees;
	public TransactionFee $transaction_fees;
	public HouseACHFee $house_ach_fees;
	public ThirdPartyAPIFee $third_party_api_fees;
	public VaultFee $vault_fees;
	public InvoicingFee $invoice_fees;
	public DeviceFee $device_fees;
	public int $white_label_fee;
	public TerminalFee $terminal_fees;
	public CardSyncFee $card_sync_fees;
}
