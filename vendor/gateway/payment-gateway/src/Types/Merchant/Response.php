<?php

namespace PaymentGateway\Types\Merchant;

class Response {
	public string $id;
	public string $partner_id;
	public string $type;
	public string $name;
	public string $description;
	public string $website;
	public string $phone;
	public string $phone_ext;
	public string $receipt_email;
	public string $timezone;
	public string $status;
	public string $fee_schedule_id;
	public string $logo_url;
	public ?bool $customer_share_allow;
	public Permissions $permissions;
	public AdminFlags $flags;
	public object $requireds;
	public MerchantDefaults $default_values;
	public MerchantContact $primary_contact;
	public MerchantContact $billing_contact;
	public ?MerchantBillingDetails $billing;
	public object $parent_structure;
	public string $tos_accepted_by;
	public string $tos_accepted_by_username;
	public ?array $services;
	public CostPlan $fee_schedule;
	public ?string $created_at;
	public ?string $tos_last_accepted_at;
}
