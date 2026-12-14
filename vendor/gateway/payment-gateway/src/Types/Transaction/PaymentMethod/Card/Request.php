<?php declare(strict_types=1);

namespace PaymentGateway\Types\Transaction\PaymentMethod\Card;

class Request {
	public string $entry_type;
	public string $card_type;
	private string $number;
	public string $bin_type;
	public string $card_funding_type;
	public string $track_1;
	public string $track_2;
	public string $encrypted_track_1;
	public string $encrypted_track_2;
	public string $ksn;
	public string $encrypted_data;
	public ProcessorToken $processor_token;
	private string $expiration_date;
	private string $cvc;
	public CardholderAuthentication $cardholder_authentication;
	public string $card_brand_token_requestor_id;
	public ?bool $card_present;
	public string $signature_data;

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
