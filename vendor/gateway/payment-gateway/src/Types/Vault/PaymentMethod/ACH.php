<?php declare(strict_types=1);

namespace PaymentGateway\Types\Vault\PaymentMethod;

use PaymentGateway\Types\Jsonable;

class ACH {
	use Jsonable;

	private string $id;
	private string $account_number;
	public string $masked_account_number;
	public string $encrypted_account_number;
	public string $digest;
	private string $routing_number;
	private string $account_type;
	private string $sec_code;
	public string $processor_id;
	/**
	 * @var string[]
	 */
	public array $flags;
	public string $lock_value;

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
	public function get_account_number(): string {
		return $this->account_number;
	}

	/**
	 * @param string $account_number
	 */
	public function set_account_number( string $account_number ): void {
		$this->account_number = $account_number;
	}

	/**
	 * @return string
	 */
	public function get_routing_number(): string {
		return $this->routing_number;
	}

	/**
	 * @param string $routing_number
	 */
	public function set_routing_number( string $routing_number ): void {
		$this->routing_number = $routing_number;
	}

	/**
	 * @return string
	 */
	public function get_account_type(): string {
		return $this->account_type;
	}

	/**
	 * @param string $account_type
	 */
	public function set_account_type( string $account_type ): void {
		$this->account_type = $account_type;
	}

	/**
	 * @return string
	 */
	public function get_sec_code(): string {
		return $this->sec_code;
	}

	/**
	 * @param string $sec_code
	 */
	public function set_sec_code( string $sec_code ): void {
		$this->sec_code = $sec_code;
	}
}
