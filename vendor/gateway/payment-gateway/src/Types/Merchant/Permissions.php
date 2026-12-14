<?php declare(strict_types=1);

namespace PaymentGateway\Types\Merchant;

class Permissions {
	public bool $support_blind_credits;
	public bool $allow_rule_engine_access;
	public bool $allow_invoice_access;
	public bool $allow_customer_vault_access;
	public bool $allow_recurring_billing_access;
	public bool $allow_cart_access;
	public bool $allow_developer_hub_link;
	public bool $allow_advanced_fields;
	public bool $enable_terminal_debit_transactions;
	public bool $allow_defaults_population;
	public bool $allow_billing_access;
	public bool $allow_dashboard_stats;
	public bool $allow_file_batch;
	public bool $allow_automatic_account_updater;
	public bool $allow_ibx_bin_lookup;
	public bool $allow_surcharge;
	public bool $allow_midigator;
	public bool $allow_advanced_rule_engine_features;
	public bool $allow_dual_pricing;
	public bool $allow_customer_delete_with_subscription;
	public bool $guardian_check;
	public bool $allow_terminal_credits;
	public bool $enforce_2fa_requirement;
	public bool $allow_transaction_reporting_totals;
	public bool $allow_dual_pricing_v2;
	public bool $allow_simple_payments_access;
}
