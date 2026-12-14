<?php declare(strict_types=1);

namespace PaymentGateway\Types\Vault\Customer;

class Update {
	public ?string $description;
	public ?string $notes;
	public ?Defaults $defaults;
	/**
	 * @var string[]|null
	 */
	public ?array $flags;
}
