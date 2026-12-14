<?php declare(strict_types=1);

namespace PaymentGateway;

use JsonMapper_Exception;
use PaymentGateway\Exceptions\GatewayException;
use PaymentGateway\Http\Client\Curl;
use PaymentGateway\Types\Recurring\Discount\CreateRequest;
use PaymentGateway\Types\Recurring\Plan\Request;
use PaymentGateway\Types\Recurring\Plan\WrappedResponse;
use PaymentGateway\Types\Recurring\Plan\WrappedResponsePlans;
use PaymentGateway\Types\Recurring\Subscription\UpdateRequest;

class Recurring {
	/**
	 * @param Request $req
	 * @param bool    $response_headers
	 *
	 * @return WrappedResponse
	 * @throws JsonMapper_Exception
	 * @throws GatewayException
	 */
	public function create_plan( Types\Recurring\Plan\Request $req, bool $response_headers = false ): WrappedResponse {
		$c = new Curl( '/api/recurring/plan', 'post', $req->to_json() );
		return WrappedResponse::from_json( $c->request( $response_headers ) );
	}

	/**
	 * @param bool $response_headers
	 *
	 * @return WrappedResponsePlans
	 * @throws JsonMapper_Exception
	 * @throws GatewayException
	 */
	public function get_plans( bool $response_headers = false ): WrappedResponsePlans {
		$c = new Curl( '/api/recurring/plans' );
		return WrappedResponsePlans::from_json( $c->request( $response_headers ) );
	}

	/**
	 * @param string $id
	 * @param bool   $response_headers
	 *
	 * @return WrappedResponsePlans
	 * @throws JsonMapper_Exception
	 * @throws GatewayException
	 */
	public function get_plan( string $id, bool $response_headers = false ): WrappedResponsePlans {
		$c = new Curl( '/api/recurring/plan/' . $id );
		return WrappedResponsePlans::from_json( $c->request( $response_headers ) );
	}

	/**
	 * @param string $id
	 * @param bool   $response_headers
	 *
	 * @return Types\Recurring\Subscription\WrappedResponse
	 * @throws JsonMapper_Exception
	 * @throws GatewayException
	 */
	public function get_subscription( string $id, bool $response_headers = false ): Types\Recurring\Subscription\WrappedResponse {
		$c = new Curl( '/api/recurring/subscription/' . $id );
		return Types\Recurring\Subscription\WrappedResponse::from_json( $c->request( $response_headers ) );
	}

	/**
	 * @param Types\Recurring\Subscription\Request $req
	 * @param bool                                 $response_headers
	 *
	 * @return Types\Recurring\Subscription\WrappedResponse
	 * @throws JsonMapper_Exception
	 * @throws GatewayException
	 */
	public function create_subscription( Types\Recurring\Subscription\Request $req, bool $response_headers = false ): Types\Recurring\Subscription\WrappedResponse {
		$c = new Curl( '/api/recurring/subscription', 'post', $req->to_json() );
		return Types\Recurring\Subscription\WrappedResponse::from_json( $c->request( $response_headers ) );
	}

	/**
	 * @param string        $id
	 * @param UpdateRequest $req
	 * @param bool          $response_headers
	 *
	 * @return Types\Recurring\Subscription\WrappedResponse
	 * @throws JsonMapper_Exception
	 * @throws GatewayException
	 */
	public function update_subscription( string $id, Types\Recurring\Subscription\UpdateRequest $req, bool $response_headers = false ): Types\Recurring\Subscription\WrappedResponse {
		$c = new Curl( '/api/recurring/subscription/' . $id, 'post', $req->to_json() );
		return Types\Recurring\Subscription\WrappedResponse::from_json( $c->request( $response_headers ) );
	}

	/**
	 * @param string $id
	 * @param string $status 'active','failing','failed','completed','paused','past_due','cancelled','stopped'
	 * @param bool   $response_headers
	 *
	 * @return Types\Recurring\Subscription\WrappedResponse
	 * @throws JsonMapper_Exception
	 * @throws GatewayException
	 */
	public function update_subscription_status( string $id, string $status, bool $response_headers = false ): Types\Recurring\Subscription\WrappedResponse {
		$c = new Curl( '/api/recurring/subscription/' . $id . '/status/' . $status, 'get' );
		return Types\Recurring\Subscription\WrappedResponse::from_json( $c->request( $response_headers ) );
	}

	/**
	 * @throws JsonMapper_Exception
	 * @throws GatewayException
	 */
	public function list_next_bill_dates(Types\Recurring\Subscription\SubscriptionNextBillDatesRequest $req, bool $response_headers = false ): Types\Recurring\Subscription\SubscriptionNextBillDatesWrappedResponse {
		$c = new Curl( '/api/recurring/subscription/bill-dates', 'post', $req->to_json() );
		return Types\Recurring\Subscription\SubscriptionNextBillDatesWrappedResponse::from_json( $c->request( $response_headers ) );
	}

	/**
	 * @throws JsonMapper_Exception
	 * @throws GatewayException
	 */
	public function create_discount(CreateRequest $req, bool $response_headers = false ): Types\Recurring\Discount\WrappedResponse {
		$c = new Curl( '/api/recurring/discount', 'post', $req->to_json() );
		return Types\Recurring\Discount\WrappedResponse::from_json( $c->request( $response_headers ) );
	}

	/**
	 * @throws JsonMapper_Exception
	 * @throws GatewayException
	 */
	public function get_discount(string $id, bool $response_headers = false ): Types\Recurring\Discount\WrappedResponseDiscounts {
		$c = new Curl( '/api/recurring/discount/' . $id, 'get' );
		return Types\Recurring\Discount\WrappedResponseDiscounts::from_json( $c->request( $response_headers ) );
	}
}
