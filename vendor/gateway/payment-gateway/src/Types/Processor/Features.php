<?php

namespace PaymentGateway\Types\Processor;

class Features {
	public bool $hide_in_vt;
	public bool $disable_auto_settle;
	/**
	 * @var string[]
	 */
	public array $available_sec_codes;
}