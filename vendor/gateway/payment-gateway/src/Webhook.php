<?php declare(strict_types=1);

namespace PaymentGateway;

use JsonMapper_Exception;
use PaymentGateway\Exceptions\GatewayException;
use PaymentGateway\Http\Client\Curl;
use PaymentGateway\Types\Webhook\WrappedResponse;

class Webhook {
	/**
	 * @param string          $merchant_id
	 * @param Types\Webhook\Request $req
	 * @param bool            $response_headers
	 *
	 * @return WrappedResponse
	 * @throws JsonMapper_Exception
	 * @throws GatewayException
	 */
	public function create_merchant_webhook( string $merchant_id, Types\Webhook\Request $req, bool $response_headers = false ): Types\Webhook\WrappedResponse {
		$c = new Curl( '/api/merchant/' . $merchant_id . '/webhook', 'post', $req->to_json() );
		return Types\Webhook\WrappedResponse::from_json( $c->request( $response_headers ) );
	}

	/**
	 * @throws JsonMapper_Exception
	 * @throws GatewayException
	 */
	public function get_merchant_webhook(string $merchant_id, string $webhook_id, bool $response_headers = false ): Types\Webhook\WrappedResponse {
		$c = new Curl( '/api/merchant/' . $merchant_id . '/webhook/' . $webhook_id, 'get' );
		return Types\Webhook\WrappedResponse::from_json( $c->request( $response_headers ) );
	}

	/**
	 * @throws JsonMapper_Exception
	 * @throws GatewayException
	 */
	public function get_merchant_webhooks(string $merchant_id, bool $response_headers = false ): Types\Webhook\WrappedResponseWebhooks {
		$c = new Curl( '/api/merchant/' . $merchant_id . '/webhooks', 'get' );
		return Types\Webhook\WrappedResponseWebhooks::from_json( $c->request( $response_headers ) );
	}

	/**
	 * @param string                $merchant_id
	 * @param string                $webhook_id
	 * @param Types\Webhook\Request $req
	 * @param bool                  $response_headers
	 *
	 * @return WrappedResponse
	 * @throws JsonMapper_Exception
	 * @throws GatewayException
	 */
	public function update_merchant_webhook( string $merchant_id, string $webhook_id, Types\Webhook\Request $req, bool $response_headers = false ): Types\Webhook\WrappedResponse {
		$c = new Curl( '/api/merchant/' . $merchant_id . '/webhook/' . $webhook_id, 'post', $req->to_json() );
		return Types\Webhook\WrappedResponse::from_json( $c->request( $response_headers ) );
	}

	/**
	 * @throws JsonMapper_Exception
	 * @throws GatewayException
	 */
	public function delete_merchant_webhook( string $merchant_id, string $webhook_id, bool $response_headers = false ): Types\WrappedResponse {
		$c = new Curl( '/api/merchant/' . $merchant_id . '/webhook/' . $webhook_id, 'delete' );
		return Types\WrappedResponse::from_json( $c->request( $response_headers ) );
	}

	/**
	 * @param string                    $merchant_id
	 * @param Types\Webhook\TestRequest $req             Either webhook_id, or url and signature_key, must be set.
	 * @param bool                      $response_headers
	 *
	 * @return Types\WrappedResponse
	 * @throws JsonMapper_Exception
	 * @throws GatewayException
	 */
	public function test_merchant_webhook( string $merchant_id, Types\Webhook\TestRequest $req, bool $response_headers = false ): Types\WrappedResponse {
		$c = new Curl( '/api/merchant/' . $merchant_id . '/webhook/test', 'post', $req->to_json() );
		return Types\WrappedResponse::from_json( $c->request( $response_headers ) );
	}
}
