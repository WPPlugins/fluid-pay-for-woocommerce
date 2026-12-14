<?php

namespace PaymentGateway\Types\Calculate;

class AmountsAdditional {
	public ?string $title;
	public ?TypedValue $amount;
	/**
	 * + or -
	 *
	 * @var string|null
	 */
	public ?string $operation;
}
