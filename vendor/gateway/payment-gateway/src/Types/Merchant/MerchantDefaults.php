<?php declare(strict_types=1);

namespace PaymentGateway\Types\Merchant;

class MerchantDefaults {
	public string $currency;
	public string $tax_rate;
	public string $tax_identifier;
	public string $vat_registration_number;
	public string $ship_from_postal_code;
	public string $summary_commodity_code;
	public string $additional_surcharge_blacklist_states;
	public bool $save_custom_fields_to_vault;
	public bool $hide_custom_fields_to_vault;
	public bool $hide_surcharge_exempt_in_vault;
	public int $duplicate_detection_seconds;
}
