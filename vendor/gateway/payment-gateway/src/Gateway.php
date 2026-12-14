<?php declare(strict_types=1);

namespace PaymentGateway;

class Gateway {
	public static string $api_key = '';
	public static string $api_url = '';

	public Transaction $transaction;
	public Recurring $recurring;
	public Vault $vault;
	public User $user;
	public Lookup $lookup;
	public Tokenizer $tokenizer;
	public HealthCheck $health_check;
	public Calculate $calculate;
	public Country $country;
	public CustomField $customfield;
	public Support $support;
	public Merchant $merchant;
	public Webhook $webhook;

	public function __construct( string $api_key, string $url ) {
		self::$api_key      = $api_key;
		self::$api_url      = $url;
		$this->transaction  = new Transaction();
		$this->recurring    = new Recurring();
		$this->vault        = new Vault();
		$this->user         = new User();
		$this->lookup       = new Lookup();
		$this->tokenizer    = new Tokenizer();
		$this->health_check = new HealthCheck();
		$this->calculate    = new Calculate();
		$this->country      = new Country();
		$this->customfield  = new CustomField();
		$this->support  = new Support();
		$this->merchant  = new Merchant();
		$this->webhook  = new Webhook();
	}
}
