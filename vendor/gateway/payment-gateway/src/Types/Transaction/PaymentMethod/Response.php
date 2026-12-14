<?php declare(strict_types=1);

namespace PaymentGateway\Types\Transaction\PaymentMethod;

class Response {
	public ?Card\Response $card;
	public ?Card\Response $terminal;
	public ?ACH\Response $ach;
}
