<?php declare(strict_types=1);

namespace PaymentGateway\Types\Vault;

use PaymentGateway\Types\Jsonable;

class Record {
	use Jsonable;

	private string $id;
	public string $owner_id;
	/**
	 * @var string[]
	 */
	public array $fields;
	/**
	 * @var string[]
	 */
	public array $encrypt;
	public DataContainer $data;
	public string $created_at;
	public string $updated_at;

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
}
