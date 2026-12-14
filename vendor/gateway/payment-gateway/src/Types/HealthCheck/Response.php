<?php declare(strict_types=1);

namespace PaymentGateway\Types\HealthCheck;

class Response {
	public string $host;
	public string $build;
	public string $version;
}
