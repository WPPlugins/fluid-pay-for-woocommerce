<?php

namespace PaymentGateway\Types\CustomField;

class Response {

	public string $id;
	public string $name;
	public string $group_name;
	public string $type;
	public bool $required;
	public string $validation_type;
	/**
	 * @var Value[]|null
	 */
	public ?array $values;
}
