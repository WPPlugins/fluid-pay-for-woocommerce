<?php declare(strict_types=1);

namespace PaymentGateway\Types\Transaction\Search;

class SearchDateRange {
	public string $start_date;
	public string $end_date;
	public ?string $duration;
}
