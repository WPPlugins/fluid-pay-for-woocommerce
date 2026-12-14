<?php

namespace PaymentGateway\Types\Calculate;

class AmountsDisplay {
	public DisplayAmount $subtotal;
	public DisplayAmount $amount;
	public DisplayAmount $shipping;
	public DisplayAmount $freight;
	public DisplayAmount $duty;
	public DisplayAmount $discount;
	public DisplayAmount $service_fee;
	public DisplayAmount $surcharge;
	public DisplayAmount $tax;
	public DisplayAmount $national_tax;
	public DisplayAmount $local_tax;
	public DisplayAmount $tip;
	public DisplayAmount $total;
	public AmountsConsumerChoiceDisplay $consumer_choice;
}
