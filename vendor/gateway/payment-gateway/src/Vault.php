<?php declare(strict_types=1);

namespace PaymentGateway;

use JsonMapper_Exception;
use PaymentGateway\Exceptions\GatewayException;
use PaymentGateway\Http\Client\Curl;
use PaymentGateway\Types\Vault\Customer\Create;
use PaymentGateway\Types\Vault\PaymentMethod\ACH;
use PaymentGateway\Types\Vault\PaymentMethod\Card;
use PaymentGateway\Types\Vault\PaymentMethod\Token;
use PaymentGateway\Types\Vault\WrappedResponse;

class Vault {

	/**
	 * @param string $customer_id The vault record id
	 * @param bool   $response_headers
	 *
	 * @return WrappedResponse
	 * @throws JsonMapper_Exception
	 * @throws GatewayException
	 */
	public function get_customer( string $customer_id, bool $response_headers = false ): WrappedResponse {
		$c = new Curl( '/api/vault/' . $customer_id );
		return WrappedResponse::from_json( $c->request( $response_headers ) );
	}

	/**
	 * @param Create $req
	 * @param bool   $validate
	 * @param bool   $bypass_rule_engine
	 * @param bool   $response_headers
	 *
	 * @return WrappedResponse
	 * @throws JsonMapper_Exception
	 * @throws GatewayException
	 */
	public function create_customer( Create $req, bool $validate = true, bool $bypass_rule_engine = false, bool $response_headers = false ): WrappedResponse {
		$endpoint  = '/api/vault/customer';
		$query = [];
		$validate && $query[] = 'validate=true';
		$bypass_rule_engine && $query[] = 'bypass_rule_engine=true';
		$endpoint .= !empty($query) ? '?' . implode('&', $query) : '';
		$c         = new Curl( $endpoint, 'post', $req->to_json() );
		return WrappedResponse::from_json( $c->request( $response_headers ) );
	}

	/**
	 * @param string         $customer_id The vault record id
	 * @param string         $pm_type     'card', 'ach', or 'token'
	 * @param Card|ACH|Token $req
	 * @param bool           $validate
	 * @param bool           $bypass_rule_engine
	 * @param bool           $response_headers
	 *
	 * @return WrappedResponse
	 * @throws JsonMapper_Exception
	 * @throws GatewayException
	 */
	public function create_payment_method( string $customer_id, string $pm_type, $req, bool $validate = true, bool $bypass_rule_engine = false, bool $response_headers = false ): WrappedResponse {
		$this->validate_payment_type( $pm_type );
		$endpoint  = '/api/vault/customer/' . $customer_id . '/' . $pm_type;
		$query = [];
		$validate && $query[] = 'validate=true';
		$bypass_rule_engine && $query[] = 'bypass_rule_engine=true';
		$endpoint .= !empty($query) ? '?' . implode('&', $query) : '';
		$c         = new Curl( $endpoint, 'post', $req->to_json() );
		return WrappedResponse::from_json( $c->request( $response_headers ) );
	}

	/**
	 * @param string $customer_id The vault record id
	 * @param string $pm_type     'card', 'ach', or 'token'
	 * @param string $pm_id
	 * @param bool   $response_headers
	 *
	 * @return Types\WrappedResponse
	 * @throws JsonMapper_Exception
	 * @throws GatewayException
	 */
	public function delete_payment_method( string $customer_id, string $pm_type, string $pm_id, bool $response_headers = false ): Types\WrappedResponse {
		$this->validate_payment_type( $pm_type );
		$c = new Curl( '/api/vault/customer/' . $customer_id . '/' . $pm_type . '/' . $pm_id, 'delete' );
		return Types\WrappedResponse::from_json( $c->request( $response_headers ) );
	}

	/**
	 * @param string $pm_type 'card', 'ach', or 'token'
	 *
	 * @throws GatewayException
	 */
	private function validate_payment_type( string $pm_type ): void {
		if ( ! in_array( $pm_type, [ 'card', 'ach', 'token' ], true ) ) {
			throw new GatewayException( 'Invalid payment type.' );
		}
	}
}
