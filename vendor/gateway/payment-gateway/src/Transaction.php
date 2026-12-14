<?php declare(strict_types=1);

namespace PaymentGateway;

use JsonMapper_Exception;
use PaymentGateway\Exceptions\GatewayException;
use PaymentGateway\Http\Client\Curl;
use PaymentGateway\Types\Transaction\Request;
use PaymentGateway\Types\Transaction\WrappedResponse;

class Transaction {
	/**
	 * @param Request $req
	 * @param bool    $response_headers
	 *
	 * @return WrappedResponse
	 * @throws JsonMapper_Exception
	 * @throws GatewayException
	 */
	public function auth( Request $req, bool $response_headers = false ): WrappedResponse {
		$req->type = 'authorize';
		return $this->transaction( $req, $response_headers );
	}

	/**
	 * @param Request $req
	 * @param bool    $response_headers
	 *
	 * @return WrappedResponse
	 * @throws JsonMapper_Exception
	 * @throws GatewayException
	 */
	public function sale( Request $req, bool $response_headers = false ): WrappedResponse {
		$req->type = 'sale';
		return $this->transaction( $req, $response_headers );
	}

	/**
	 * @param string $id
	 * @param bool   $response_headers
	 *
	 * @return WrappedResponse
	 * @throws JsonMapper_Exception
	 * @throws GatewayException
	 */
	public function get( string $id, bool $response_headers = false ): WrappedResponse {
		$c = new Curl( '/api/transaction/' . $id );
		return WrappedResponse::from_json( $c->request( $response_headers ) );
	}

	/**
	 * @param string $id
	 * @param bool   $response_headers
	 *
	 * @return WrappedResponse
	 * @throws JsonMapper_Exception
	 * @throws GatewayException
	 */
	public function void( string $id, bool $response_headers = false ): WrappedResponse {
		$c = new Curl( '/api/transaction/' . $id . '/void', 'post' );
		return WrappedResponse::from_json( $c->request( $response_headers ) );
	}

	/**
	 * @param Types\Transaction\Refund\Request $req
	 * @param string                           $id
	 * @param bool                             $response_headers
	 *
	 * @return WrappedResponse
	 * @throws JsonMapper_Exception
	 * @throws GatewayException
	 */
	public function refund( Types\Transaction\Refund\Request $req, string $id, bool $response_headers = false ): WrappedResponse {
		$c = new Curl( '/api/transaction/' . $id . '/refund', 'post', $req->to_json() );
		return WrappedResponse::from_json( $c->request( $response_headers ) );
	}

	/**
	 * @param Types\Transaction\Search\Request $req
	 * @param bool                             $response_headers
	 *
	 * @return Types\Transaction\Search\WrappedResponse
	 * @throws JsonMapper_Exception
	 * @throws GatewayException
	 */
	public function search( Types\Transaction\Search\Request $req, bool $response_headers = false ): Types\Transaction\Search\WrappedResponse {
		$c = new Curl( '/api/transaction/search', 'post', $req->to_json() );
		return Types\Transaction\Search\WrappedResponse::from_json( $c->request( $response_headers ) );
	}

	/**
	 * @param Types\Transaction\Checkout\Request $req
	 * @param bool                               $response_headers
	 *
	 * @return Types\Transaction\Checkout\WrappedResponse
	 * @throws JsonMapper_Exception
	 * @throws GatewayException
	 */
	public function checkout( Types\Transaction\Checkout\Request $req, bool $response_headers = false ): Types\Transaction\Checkout\WrappedResponse {
		$c = new Curl( '/api/transaction/checkout', 'post', $req->to_json() );
		return Types\Transaction\Checkout\WrappedResponse::from_json( $c->request( $response_headers ) );
	}

	/**
	 * @param Request $req
	 * @param bool    $response_headers
	 *
	 * @return WrappedResponse
	 * @throws JsonMapper_Exception
	 * @throws GatewayException
	 */
	private function transaction( Request $req, bool $response_headers = false ): WrappedResponse {
		$c = new Curl( '/api/transaction', 'post', $req->to_json() );
		return WrappedResponse::from_json( $c->request( $response_headers ) );
	}
}
