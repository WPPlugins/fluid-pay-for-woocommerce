<?php declare(strict_types=1);

namespace PaymentGateway\Types\Transaction\Search;

class QueryAddress {
	public QuerySearchParamString $address_id;
	public QuerySearchParamString $first_name;
	public QuerySearchParamString $last_name;
	public QuerySearchParamString $company;
	public QuerySearchParamString $address_line_1;
	public QuerySearchParamString $address_line_2;
	public QuerySearchParamString $city;
	public QuerySearchParamString $state;
	public QuerySearchParamString $postal_code;
	public QuerySearchParamString $country;
	public QuerySearchParamString $email;
	public QuerySearchParamString $phone;
	public QuerySearchParamString $fax;
}
