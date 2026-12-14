<?php declare(strict_types=1);

namespace PaymentGateway\Types\Vault\PaymentMethod;

use PaymentGateway\Types\Jsonable;

class Card {
	use Jsonable;

	private string $id;
	private string $number;
	public string $masked_number;
	public string $encrypted_number;
	public string $digest;
	private string $expiration_date;
	public string $card_type;
	public string $processor_id;
	/**
	 * @var string[]
	 */
	public array $flags;
	public string $lock_value;
	private string $cvc;
	public CardholderAuthenticationRequest $cardholder_authentication;
	public string $initial_transaction_id;
	public string $instrument_type;
	public string $generic_card_level;

	/**
	 * @return string
	 */
	public function get_id(): string {
		return $this->id;
	}

	/**
	 * @param string $id
	 */
	public function set_id( string $id ): void {
		$this->id = $id;
	}

	/**
	 * @return string
	 */
	public function get_number(): string {
		return $this->number;
	}

	/**
	 * @param string $number
	 */
	public function set_number( string $number ): void {
		$this->number = $number;
	}

	/**
	 * @return string
	 */
	public function get_expiration_date(): string {
		return $this->expiration_date;
	}

	/**
	 * @param string $expiration_date
	 */
	public function set_expiration_date( string $expiration_date ): void {
		$this->expiration_date = $expiration_date;
	}

	/**
	 * @return string
	 */
	public function get_cvc(): string {
		return $this->cvc;
	}

	/**
	 * @param string $cvc
	 */
	public function set_cvc( string $cvc ): void {
		$this->cvc = $cvc;
	}
}
