<?php declare(strict_types=1);

namespace PaymentGateway\Types\Lookup\Bin;

use PaymentGateway\Types\Jsonable;

class Response {
	use Jsonable;

	private ?string $bin;
	public string $card_brand;
	public string $issuing_bank;
	public string $card_type;
	public string $card_level_generic;
	public string $country;
	public bool $is_surchargeable;

	/**
	 * @return string|null
	 */
	public function get_bin(): ?string {
		return $this->bin;
	}

	/**
	 * @param string|null $bin
	 */
	public function set_bin( ?string $bin ): void {
		$this->bin = $bin;
	}
}
