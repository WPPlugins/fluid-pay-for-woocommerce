<?php

namespace PaymentGateway\Types\Calculate;

class AmountsFlags {
	public bool $skip_cash_discount;
	public bool $skip_surcharge;
	public bool $skip_service_fee;
	public bool $skip_consumer_choice;
	public ?bool $include_default_tax_to_total;
	public ?bool $tax_exempt;
	public bool $processor_surcharge_fallback;
	public ?bool $add_tax_to_total;
}
