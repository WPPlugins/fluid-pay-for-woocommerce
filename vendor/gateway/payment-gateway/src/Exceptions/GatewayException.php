<?php declare(strict_types=1);

namespace PaymentGateway\Exceptions;

use Throwable;

class GatewayException extends \Exception {
	public function __toString() {
		return __CLASS__ . ": [{$this->code}]: {$this->message}\n";
	}
}
