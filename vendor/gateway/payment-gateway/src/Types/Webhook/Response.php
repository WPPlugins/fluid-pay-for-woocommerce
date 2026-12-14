<?php

namespace PaymentGateway\Types\Webhook;

class Response {
	public string $id;
	public string $account_type;
	public string $account_type_id;
	public string $type;
	public string $signature;
	public string $url;
	public AvailableSubtypes $available_subtypes;
	public int $limit_per_sec = 0;
	public int $limit_per_second = 0;
	public string $status;
	public string $created_at;
	public ?string $updated_at = null;
	public ?string $deleted_at = null;
}