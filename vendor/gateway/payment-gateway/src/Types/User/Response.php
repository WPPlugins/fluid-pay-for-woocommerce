<?php

namespace PaymentGateway\Types\User;

class Response {
	public string $id;
	public string $username;
	public string $name;
	public string $phone;
	public string $email;
	public string $status;
	public string $role;
	public string $account_type;
	public string $account_type_id;
	public object $permissions;
	public Notifications $notifications;
	public object $defaults;
	public AccessRestrictions $access_restrictions;
	public bool $two_factor_enabled;
	public string $created_at;
	public string $updated_at;
}
