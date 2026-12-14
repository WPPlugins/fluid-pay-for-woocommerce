<?php declare(strict_types=1);

namespace PaymentGateway\Http\Client;

use PaymentGateway\Exceptions\GatewayException;
use PaymentGateway\Gateway;

class Curl {
	const DEFAULT_URL = 'https://sandbox.fluidpay.com';

	public ?string $api_url;
	public ?string $api_key;

	/**
	 * @var string HTTP method
	 */
	public string $method;

	/**
	 * @var string API endpoint path
	 */
	public string $endpoint;


	/**
	 * @var string|null The encoded JSON string
	 */
	public ?string $json;

	/**
	 * @var array|null The encoded form data array
	 */
	public ?array $form_data;

	/**
	 * @var array Headers for the request
	 */
	public array $headers;

	/**
	 * @var int Timeout for the request in seconds
	 */
	public int $timeout;

	//TODO: consider changing parameter list to Options object
	public function __construct( string $endpoint, string $method = 'get', $json_or_form_data = null, array $headers = [], $timeout = 20 ) {
		$this->api_url  = Gateway::$api_url ?: self::DEFAULT_URL;
		$this->api_key  = Gateway::$api_key;
		$this->endpoint = $endpoint;
		$this->method   = $method;
		if (is_array($json_or_form_data)) {
			$this->form_data = $json_or_form_data;
			$this->json = null;
		} else {
			$this->json = $json_or_form_data;
		}
		$this->headers  = $headers;
		if (!is_array($json_or_form_data)) {
			$this->headers[] = 'Content-Type: application/json';
		}
		$this->timeout = $timeout;
	}

	/**
	 * @return string The JSON string
	 * @throws GatewayException
	 */
	public function request( $response_headers = false ): string {
		$ch = curl_init();
		curl_setopt_array( $ch, $this->curl_config() );
		$response_full = curl_exec( $ch );
		if ( $response_full === false ) {
			throw new GatewayException( 'Curl response is not successful. Curl error: ' . curl_error( $ch ) . 'Curl errno: ' . curl_errno( $ch ) . " [$this->method $this->endpoint]" );
		}
		$header_size = curl_getinfo( $ch, CURLINFO_HEADER_SIZE );
		if ( $response_headers ) {
			$header_full  = substr( $response_full, 0, $header_size );
			$headers      = preg_split( '/\r\n?/', $header_full );
			$headers_json = $this->headers_to_json( $headers );
			$response     = substr( $response_full, $header_size );
			$response     = '{' . $headers_json . substr( $response, 1 );
		} else {
			$response = substr( $response_full, $header_size );
		}
		$http_code = curl_getinfo( $ch, CURLINFO_HTTP_CODE );
		curl_close( $ch );
		if ( ! $response ) {
			throw new GatewayException( "Connection could not be established. The URL might be wrong. [$this->method $this->endpoint]" );
		}
		if ( $http_code === 200 && gettype( $response ) === 'string' ) {
			return $response;
		}
		if ( json_decode( $response )->status !== 'success' ) {
			throw new GatewayException( "Request was unsuccessful, reason | $response [$this->method $this->endpoint]", $http_code );
		}
		if ( $http_code < 300 ) {
			return $response;
		}
		throw new GatewayException( "Request was unsuccessful, reason | $response [$this->method $this->endpoint]", $http_code );
	}

	/**
	 * @throws GatewayException
	 */
	public function curl_config(): array {
		$curl_config = [];
		$this->config_curl_method( $curl_config );
		$headers = $this->headers;
		$this->config_headers( $headers );
		$curl_config[ CURLOPT_HTTPHEADER ]     = $headers;
		$curl_config[ CURLOPT_URL ]            = $this->get_api_url() . $this->endpoint;
		$curl_config[ CURLOPT_RETURNTRANSFER ] = true;
		$curl_config[ CURLOPT_HEADER ]         = true;
		if ($this->json !== null) {
			$curl_config[ CURLOPT_POSTFIELDS ]     = $this->json;
		} elseif (!empty($this->form_data)) {
			$curl_config[ CURLOPT_POSTFIELDS ]     = $this->form_data;
		} else{
			$curl_config[ CURLOPT_POSTFIELDS ]     = null;
		}
		$curl_config[ CURLOPT_TIMEOUT ]        = $this->timeout;
		$curl_config[ CURLOPT_CONNECTTIMEOUT ] = 10;
		return $curl_config;
	}

	public function sanitize_url( string $url ): string {
		$parsed = parse_url( $url );
		return $parsed['scheme'] . '://' . $parsed['host'];
	}

	public function get_api_url(): string {
		return $this->api_url ?? self::DEFAULT_URL;
	}

	public function get_api_key(): string {
		return $this->api_key;
	}

	/**
	 * @param string $url
	 */
	public function set_url( string $url ): void {
		$this->api_url = $this->sanitize_url( $url );
	}

	/**
	 * @param string $api_key
	 */
	public function set_api_key( string $api_key ): void {
		$this->api_key = $api_key;
	}

	/**
	 * @throws GatewayException
	 */
	private function config_headers(array &$headers ) {
		if ( ! $this->get_api_key() ) {
			throw new GatewayException( 'Invalid API key' );
		}
		$headers[] = 'Authorization: ' . $this->get_api_key();
		if ($this->json !== null) {
			$this->headers[] = 'Content-Type: application/json';
		}
	}

	/**
	 * @param array $curl_config
	 */
	private function config_curl_method( array &$curl_config ): void {
		switch ( strtolower( $this->method ) ) {
			case 'post':
				$curl_config[ CURLOPT_CUSTOMREQUEST ] = 'POST';
				break;
			case 'put':
				$curl_config[ CURLOPT_CUSTOMREQUEST ] = 'PUT';
				break;
			case 'delete':
				$curl_config[ CURLOPT_CUSTOMREQUEST ] = 'DELETE';
				break;
			default:
				$curl_config[ CURLOPT_CUSTOMREQUEST ] = 'GET';
				break;
		}
	}

	/**
	 * @param array $headers
	 *
	 * @return string
	 */
	private function headers_to_json( array $headers ): string {
		$header_json = '"headers":[';

		$i = 1;
		foreach ( $headers as $h ) {
			// check for empty items
			if ( isset( $h ) && strval( $h ) !== '' ) {
				// create json format
				if ( str_contains( strval( $h ), ': ' ) ) {
					$parts        = explode( ': ', strval( $h ) );
					$header_json .= '{"key":"' . str_replace( '"', "'", $parts[0] ) . '",';
					$header_json .= '"value":"' . str_replace( '"', "'", $parts[1] ) . '"}';
				} else {
					$header_json .= '{"key":"header_item_' . $i . '",';
					$header_json .= '"value":"' . str_replace( '"', "'", strval( $h ) ) . '"}';
				}
				$header_json .= ',';
				$i++;
			}
		}
		$header_json = substr( $header_json, 0, -1 );

		$header_json .= '],';
		return $header_json;
	}
}
