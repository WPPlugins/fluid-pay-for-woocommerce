<?php

namespace PaymentGateway\Types\Processor;

class Response {
	public string $id;
	public string $name;
	public string $description;
	public bool $default_card;
	public bool $default_ach;
	public bool $default_apm;
	public bool $default_cash;
	public string $timezone;
	public string $tag;
	public string $status;
	public string $settle_at;
	public int $max_daily;
	public int $max_monthly;
	public string $payment_adj_type;
	public int $payment_adj_val;
	public mixed $settings; //todo: ProcessorSettingsResponse implementation
	public Features $features;
	public Limits $limits;
	/**
	 * @var string[]
	 */
	public array $supported_payment_methods;
	/**
	 * @var string[]
	 */
	public array $supported_currencies;
	/**
	 * @var string[]
	 */
	public array $ruleset;
}
