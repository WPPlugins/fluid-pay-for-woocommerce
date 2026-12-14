<?php declare( strict_types=1 );

namespace FpPmGwWc\Gateway;

defined( 'ABSPATH' ) || exit;

use FpPmGwWc\Constants;
use FpPmGwWc\Container;
use FpPmGwWc\Helper\Formatter;
use FpPmGwWc\Settings\Settings;
use JsonMapper_Exception;
use PaymentGateway\Exceptions\GatewayException;
use PaymentGateway\Types\Transaction\Refund\Request;
use PaymentGateway\Types\Transaction\WrappedResponse;
use WC_Order;

class Transaction {

	private Container $c;

	public function __construct( Container $c ) {
		$this->c = $c;
	}

	public function transaction( WC_Order $order, \PaymentGateway\Types\Transaction\Request $req, ?string $environment = null ): WrappedResponse {
		$order_id = $order->get_id();

		$this->c->logger->info( "Transaction request: [{$order_id}]: " . self::redact_for_log( $req->to_safe_json() ) );
		try {
            $gateway = $this->c->get_active_gateway( $environment !== null ? Settings::environment_to_sandbox_mode_flag( $environment ) : null );
			switch ( $req->type ) {
				case 'sale':
					$res = $gateway->transaction->sale( $req, true );
					$this->c->logger->info( Formatter::correlation_id_to_log( $res->headers, 'Transaction sale;' ) );
					break;
				case 'authorize':
					$res = $gateway->transaction->auth( $req, true );
					$this->c->logger->info( Formatter::correlation_id_to_log( $res->headers, 'Transaction authorize;' ) );
					break;
				default:
					throw new GatewayException( __( 'Gateway exception. Please contact the site administrator.', 'fluid-pay-for-woocommerce' ) );
			}
		} catch ( JsonMapper_Exception | GatewayException $e ) {
			$this->c->logger->error( $e->getMessage() );
			throw $e;
		}
		$this->c->logger->info( "Transaction response: [{$order_id}]: " . self::redact_for_log( $res->to_safe_json() ) );

		return $res;
	}

	private const LOG_REDACTED_FIELDS = [ 'billing_address', 'shipping_address', 'email_address', 'email', 'ip_address' ];

	public static function redact_for_log( string $json ): string {
		$data = json_decode( $json, true );

		if ( ! is_array( $data ) ) {
			return $json;
		}

		$redact = static function ( array $value ) use ( &$redact ): array {
			foreach ( $value as $key => $item ) {
				if ( in_array( $key, self::LOG_REDACTED_FIELDS, true ) && $item !== null && $item !== '' ) {
					$value[ $key ] = '[redacted]';
				} elseif ( is_array( $item ) ) {
					$value[ $key ] = $redact( $item );
				}
			}

			return $value;
		};

		return (string) wp_json_encode( $redact( $data ) );
	}

	public function refund( Request $req, string $order_id, ?string $environment = null ): WrappedResponse {
		$gateway = $this->c->get_active_gateway( $environment !== null ? Settings::environment_to_sandbox_mode_flag( $environment ) : null );
		$res     = $gateway->transaction->refund( $req, $order_id, true );
		$this->c->logger->info( Formatter::correlation_id_to_log( $res->headers, 'Transaction refund;' ) );

		return $res;
	}

	public function void( string $order_id, ?string $environment = null ): WrappedResponse {
		$gateway = $this->c->get_active_gateway( $environment !== null ? Settings::environment_to_sandbox_mode_flag( $environment ) : null );
		$res     = $gateway->transaction->void( $order_id, true );
		$this->c->logger->info( Formatter::correlation_id_to_log( $res->headers, 'Transaction void;' ) );

		return $res;
	}

	// 100-199 are approvals. 0 and 99 are not declines either, but need a manual check.
	public static function is_success( WrappedResponse $res ): bool {
		$code = $res->data->response_code ?? null;

		if ( $code === 0 ) {
			return ( $res->data->id ?? '' ) !== '';
		}

		return $code === 99 || ( $code >= 100 && $code < 200 );
	}

	public static function needs_review( WrappedResponse $res ): bool {
		return in_array( $res->data->response_code ?? null, Constants::REVIEW_RESPONSE_CODES, true );
	}

	/**
	 * Needs review → on-hold + note; authorize → on-hold + transaction id; sale → payment_complete (+ optional note).
	 */
	public static function apply_success( WC_Order $order, \PaymentGateway\Types\Transaction\Request $req, WrappedResponse $res, string $authorize_note, string $sale_note = '' ): void {
		$transaction_id = $res->data->id ?? '';

		if ( self::needs_review( $res ) ) {
			if ( $res->data->response_code === 110 ) {
				$order->update_meta_data( Constants::PARTIAL_APPROVAL_META, 'yes' );
			}
			$order->set_transaction_id( $transaction_id );
			$order->update_status( 'on-hold', self::review_note( $order, $res ) );
			return;
		}

		if ( $req->type === 'authorize' ) {
			$order->set_transaction_id( $transaction_id );
			$order->update_status( 'on-hold', $authorize_note );
			return;
		}

		$order->payment_complete( $transaction_id );
		if ( $sale_note !== '' ) {
			$order->add_order_note( $sale_note );
		}
	}

	private static function review_note( WC_Order $order, WrappedResponse $res ): string {
		$note = sprintf(
			/* translators: 1: gateway response code, 2: gateway response text */
			__( 'Gateway returned response code %1$d (%2$s). Check the transaction in the gateway before fulfilling this order.', 'fluid-pay-for-woocommerce' ),
			$res->data->response_code,
			esc_html( (string) ( $res->data->response ?? '' ) )
		);

		if ( $res->data->response_code === 110 ) {
			$note .= ' ' . sprintf(
				/* translators: %s: authorized amount */
				__( 'Partially approved: only %s was authorized.', 'fluid-pay-for-woocommerce' ),
				wc_price( Formatter::denormalize_amount( $res->data->amount_authorized ?? 0 ), [ 'currency' => $order->get_currency() ] )
			);
		}

		return $note;
	}
}
