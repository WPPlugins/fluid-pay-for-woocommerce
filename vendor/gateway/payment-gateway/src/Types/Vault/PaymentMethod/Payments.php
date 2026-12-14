<?php declare(strict_types=1);

namespace PaymentGateway\Types\Vault\PaymentMethod;

class Payments {
	/**
	 * @var Card[]
	 */
	public array $cards;
	/**
	 * @var ACH[]
	 */
	public array $ach;
}
