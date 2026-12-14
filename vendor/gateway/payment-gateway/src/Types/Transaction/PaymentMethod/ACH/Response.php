<?php declare(strict_types=1);

namespace PaymentGateway\Types\Transaction\PaymentMethod\ACH;

class Response {
	private ?string $id;
	private ?string $sec_code;
	private ?string $account_type;
	public ?string $masked_account_number;
	private ?string $routing_number;
	public ?string $auth_code;
	public ?string $response;
	public ?string $response_code;
	public ?string $processor_response_code;
	public ?string $processor_response_text;
	public ?string $processor_type;
	public ?string $processor_id;

	/**
	 * @return string|null
	 */
	public function get_id(): ?string {
		return $this->id;
	}

	/**
	 * @param string|null $id
	 */
	public function set_id( ?string $id ): void {
		$this->id = $id;
	}

	/**
	 * @return string|null
	 */
	public function get_sec_code(): ?string {
		return $this->sec_code;
	}

	/**
	 * @param string|null $sec_code
	 */
	public function set_sec_code( ?string $sec_code ): void {
		$this->sec_code = $sec_code;
	}

	/**
	 * @return string|null
	 */
	public function get_account_type(): ?string {
		return $this->account_type;
	}

	/**
	 * @param string|null $account_type
	 */
	public function set_account_type( ?string $account_type ): void {
		$this->account_type = $account_type;
	}

	/**
	 * @return string|null
	 */
	public function get_routing_number(): ?string {
		return $this->routing_number;
	}

	/**
	 * @param string|null $routing_number
	 */
	public function set_routing_number( ?string $routing_number ): void {
		$this->routing_number = $routing_number;
	}
}
