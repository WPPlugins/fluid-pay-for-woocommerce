<?php declare(strict_types=1);

namespace PaymentGateway\Types\Vault\Customer;

class Defaults {
	public string $billing_address_id;
	public string $shipping_address_id;
	public string $payment_method_type;
	private string $payment_method_id;

	/**
	 * @return string
	 */
	public function get_payment_method_id(): string {
		return $this->payment_method_id;
	}

	/**
	 * @param string $payment_method_id
	 */
	public function set_payment_method_id( string $payment_method_id ): void {
		$this->payment_method_id = $payment_method_id;
	}
}
