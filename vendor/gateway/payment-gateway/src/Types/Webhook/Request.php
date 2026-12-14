<?php declare(strict_types=1);

namespace PaymentGateway\Types\Webhook;

use PaymentGateway\Types\Jsonable;

class Request {
	use Jsonable;

	public string $type;
	public string $url;
	public AvailableSubtypes $available_subtypes;
	public int $limit_per_second;
	public string $status;
}
