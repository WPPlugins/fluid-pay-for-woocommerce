<?php

namespace PaymentGateway\Types\Tokenizer;

use PaymentGateway\Types\Jsonable;

class Response {
	use Jsonable;

	private string $token;

	/**
	 * @return string
	 */
	public function get_token(): string {
		return $this->token;
	}

	/**
	 * @param string $token
	 */
	public function set_token( string $token ): void {
		$this->token = $token;
	}
}
