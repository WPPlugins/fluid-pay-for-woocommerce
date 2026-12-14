<?php declare(strict_types=1);

namespace PaymentGateway\Types\User;

class Notifications {
	public ?MerchantNotifications $merchant;
	public ?object $partner;
	public ?object $admin;
}
