<?php

namespace PaymentGateway\Types\Calculate;

class AmountsMockEnvironment {
	public ?array $merchant;
	public ?array $default_values;
	public ?array $admin_flags;
	public ?array $permissions;
	public ?array $processor;
	public ?bool $card_should_surcharge;
}
