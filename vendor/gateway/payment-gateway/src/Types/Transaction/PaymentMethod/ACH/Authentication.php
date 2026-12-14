<?php declare(strict_types=1);

namespace PaymentGateway\Types\Transaction\PaymentMethod\ACH;

class Authentication {
	public string $dl_state;
	public string $dl_number;
	public string $ssn4;
	public string $dob_year;
	public string $dob;
}
