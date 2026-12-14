<?php declare(strict_types=1);

namespace PaymentGateway\Types\Vault\Customer;

use PaymentGateway\Types\Jsonable;

class Create {
	use Jsonable;

	public ?string $id;
	public ?string $id_format;
	public ?string $description;
	public ?Address $default_billing_address;
	public ?Address $default_shipping_address;
	public ?\PaymentGateway\Types\Vault\PaymentMethod\Create $default_payment;
	/**
	 * @var string[]
	 */
	public array $flags;
}
