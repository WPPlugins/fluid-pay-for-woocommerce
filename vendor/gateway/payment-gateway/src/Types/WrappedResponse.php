<?php declare(strict_types=1);

namespace PaymentGateway\Types;

class WrappedResponse {
	use Jsonable;

	public string $status;
	public string $msg;
}
