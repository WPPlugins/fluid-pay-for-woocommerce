<?php declare(strict_types=1);

namespace PaymentGateway;

use CURLFile;
use JsonMapper_Exception;
use PaymentGateway\Exceptions\GatewayException;
use PaymentGateway\Http\Client\Curl;
use PaymentGateway\Types\Support\Request;
use PaymentGateway\Types\Support\WrappedResponse;

class Support {
	/**
	 * @param Request $req
	 * @param bool    $response_headers
	 *
	 * @return WrappedResponse
	 * @throws JsonMapper_Exception
	 * @throws GatewayException
	 */
	public function support_woocommerce( Request $req, bool $response_headers = false ): WrappedResponse {
		$form_data = $this->request_to_form_data( $req );
		$c = new Curl( '/api/integration-support/woocommerce', 'post', $form_data, [] );
		return WrappedResponse::from_json( $c->request( $response_headers ) );
	}

	/**
	 * @param Request $req
	 * @param bool    $response_headers
	 *
	 * @return WrappedResponse
	 * @throws JsonMapper_Exception
	 * @throws GatewayException
	 */
	public function support_gravity_forms( Request $req, bool $response_headers = false ): WrappedResponse {
		$form_data = $this->request_to_form_data( $req );
		$c = new Curl( '/api/integration-support/gravity_forms', 'post', $form_data, [] );
		return WrappedResponse::from_json( $c->request( $response_headers ) );
	}

	public function request_to_form_data( Request $req ): array {
		$form_data = $req->data;
		foreach ($req->files as $i => $file_path) {
			$form_data["files[$i]"] = new CURLFile(
				$file_path,
				mime_content_type($file_path),
				basename($file_path)
			);
		}
		return $form_data;
	}
}
