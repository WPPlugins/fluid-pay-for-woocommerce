<?php

namespace PaymentGateway\Types\Calculate;

class AmountsConsumerChoiceCalculated {
	public ?int $card_total;
	public ?int $ach_total;
	public ?int $tax;
}
