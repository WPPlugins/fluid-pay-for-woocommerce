<?php declare(strict_types=1);

namespace PaymentGateway\Types\Vault;

use PaymentGateway\Types\Jsonable;
use PaymentGateway\Types\Vault\Customer\Defaults;
use PaymentGateway\Types\Vault\PaymentMethod\Payments;

class Customer {
	use Jsonable;

	public string $description;
	public Defaults $defaults;
	public Payments $payments;
	/**
	 * @var \PaymentGateway\Types\Vault\Customer\Address[]
	 */
	public array $addresses;
	/**
	 * @var string[]
	 */
	public array $flags;
	public string $notes;
}
