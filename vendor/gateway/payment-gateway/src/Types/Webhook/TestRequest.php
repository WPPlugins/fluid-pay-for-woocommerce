<?php declare(strict_types=1);

namespace PaymentGateway\Types\Webhook;

use PaymentGateway\Types\Jsonable;

class TestRequest {
	use Jsonable;

	public string $webhook_id;
	public string $url;
	public string $signature_key;
}
