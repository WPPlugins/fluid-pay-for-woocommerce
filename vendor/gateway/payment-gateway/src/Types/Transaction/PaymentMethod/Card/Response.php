<?php declare(strict_types=1);

namespace PaymentGateway\Types\Transaction\PaymentMethod\Card;

class Response {
	private ?string $id;
	public ?string $card_type;
	public ?string $first_six;
	public ?string $last_four;
	public ?string $masked_card;
	private ?string $expiration_date;
	public ?string $response;
	public ?int $response_code;
	public ?string $auth_code;
	public ?string $processor_response_code;
	public ?string $processor_response_text;
	public ?string $processor_transaction_id;
	public ?string $processor_type;
	public ?string $processor_id;
	public ?string $bin_type;
	public ?string $type;
	public ?string $avs_response_code;
	public ?string $cvv_response_code;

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
	public function get_expiration_date(): ?string {
		return $this->expiration_date;
	}

	/**
	 * @param string|null $expiration_date
	 */
	public function set_expiration_date( ?string $expiration_date ): void {
		$this->expiration_date = $expiration_date;
	}
}
