<?php declare(strict_types=1);

namespace FpPmGwWc\Gateway;

defined( 'ABSPATH' ) || exit;

use FpPmGwWc\Constants;
use FpPmGwWc\Container;
use FpPmGwWc\Settings\Settings;

/**
 * Receives webhook calls from the gateway (provisioned after settings save / reset).
 * Publicly reachable, since the gateway's servers call it, not a logged-in admin.
 */
class Webhook
{
    private const STATUS_MAP = [
        'pending'            => 'pending',
        'pending settlement' => 'processing',
        'settled'            => 'completed',
        'voided'             => 'cancelled',
        'refunded'           => 'refunded',
        'declined'           => 'failed',
    ];

    // Current statuses a webhook must not move an order out of, per target status - stops a late
    // or out-of-order event (e.g. "pending settlement" after "settled") from regressing the order.
    private const BLOCKED_TRANSITIONS = [
        'pending'    => [ 'on-hold', 'processing', 'completed', 'refunded', 'cancelled', 'failed' ],
        'processing' => [ 'completed', 'refunded', 'cancelled' ],
        'completed'  => [ 'refunded', 'cancelled' ],
        'failed'     => [ 'processing', 'completed', 'refunded', 'cancelled' ],
        'cancelled'  => [ 'refunded' ],
    ];

    private $c;

    public function __construct( $c )
    {
        $this->c = $c;
        add_action( 'rest_api_init', [ $this, 'register_routes' ] );
    }

    public function register_routes(): void
    {
        register_rest_route( Constants::REST_NAMESPACE, '/webhook', [
            'methods'             => \WP_REST_Server::CREATABLE,
            'callback'            => [ $this, 'handle_webhook' ],
            'permission_callback' => [ $this, 'validate_webhook_secret' ],
            'args'                => [
                'key' => [
                    'type'     => 'string',
                    'required' => true,
                ],
            ],
        ]);
    }

    public function validate_webhook_secret( \WP_REST_Request $request ): bool
    {
        $provided_key = sanitize_text_field( (string) $request->get_param( 'key' ) );

        if ( $provided_key === '' ) {
            return false;
        }

        return hash_equals( self::get_secret(), $provided_key );
    }

    public function handle_webhook( \WP_REST_Request $request ): \WP_REST_Response
    {
        $body    = $request->get_body();
        $payload = json_decode( $body, true );

        if ( ! is_array( $payload ) ) {
            return new \WP_REST_Response( [ 'success' => true ], 200 );
        }

        $payload = map_deep( $payload, static fn( $value ) => is_string( $value ) ? sanitize_text_field( $value ) : $value );

        $type = (string) ( $payload['type'] ?? '' );

        // Only the event's identifiers - the payload carries customer billing/contact details.
        if ( isset( $this->c->logger ) ) {
            $this->c->logger->info( sprintf(
                '%s webhook received: type=%s, transaction=%s, data.type=%s, data.status=%s',
                Constants::PLUGIN_TITLE,
                $type,
                (string) ( $payload['transaction_id'] ?? $payload['data']['id'] ?? '' ),
                (string) ( $payload['data']['type'] ?? '' ),
                (string) ( $payload['data']['status'] ?? '' )
            ) );
        }

        // "test" events (sent when the webhook is registered/tested) are unsigned, so they are only
        // acknowledged - never applied to an order.
        if ( $type === 'test' ) {
            return new \WP_REST_Response( [ 'success' => true ], 200 );
        }

        if ( ! $this->is_signature_valid( $request, $body ) ) {
            if ( isset( $this->c->logger ) ) {
                $this->c->logger->error( Constants::PLUGIN_TITLE . ' webhook signature mismatch, ignoring payload.' );
            }
            return new \WP_REST_Response( [ 'success' => true ], 200 );
        }

        $data           = is_array( $payload['data'] ?? null ) ? $payload['data'] : null;
        $transaction_id = $this->resolve_transaction_id( $payload, $data );
        $status         = $this->resolve_transaction_status( $type, $data );

        if ( $transaction_id !== '' && $status !== '' ) {
            $this->apply_transaction_status( $transaction_id, $status, $data );
        }

        return new \WP_REST_Response( [ 'success' => true ], 200 );
    }

    private function resolve_transaction_id( array $payload, ?array $data ): string
    {
        if ( is_array( $data ) && ! empty( $data['referenced_transaction_id'] ) ) {
            return (string) $data['referenced_transaction_id'];
        }

        return (string) ( $payload['transaction_id'] ?? $data['id'] ?? '' );
    }

    private function resolve_transaction_status( string $type, ?array $data ): string
    {
        if ( is_array( $data ) && ( $data['type'] ?? '' ) === 'refund' ) {
            return 'refunded';
        }

        if ( $type === 'transaction_create' ) {
            return '';
        }

        if ( is_array( $data ) && ! empty( $data['status'] ) ) {
            return (string) $data['status'];
        }

        $type_implies_status = [
            'transaction_void' => 'voided',
        ];

        return $type_implies_status[ $type ] ?? '';
    }

    private function is_signature_valid( \WP_REST_Request $request, string $body ): bool
    {
        $general = Settings::get_general_settings();
        $secrets = array_filter( [
            $general['production_webhook_signature'] ?? '',
            $general['sandbox_webhook_signature'] ?? '',
        ] );
        $provided = $request->get_header( 'signature' );

        // Fail closed when secrets or the Signature header are missing.
        if ( empty( $secrets ) || ! $provided ) {
            return false;
        }

        foreach ( $secrets as $secret ) {
            if ( hash_equals( self::compute_signature( $body, $secret ), $provided ) ) {
                return true;
            }
        }

        return false;
    }

    // base64url-encoded HMAC-SHA256 of the raw body, without padding.
    public static function compute_signature( string $body, string $secret ): string
    {
        return rtrim( strtr( base64_encode( hash_hmac( 'sha256', $body, $secret, true ) ), '+/', '-_' ), '=' );
    }

    private function apply_transaction_status( string $transaction_id, string $status, ?array $data ): void
    {
        $normalized_status = strtolower( str_replace( '_', ' ', trim( $status ) ) );
        $is_partial_refund  = $normalized_status === 'partially refunded';
        $new_status         = self::STATUS_MAP[ $normalized_status ] ?? null;

        if ( ( $new_status === null && ! $is_partial_refund ) || ! function_exists( 'wc_get_orders' ) ) {
            return;
        }

        $orders = wc_get_orders( [ 'transaction_id' => $transaction_id, 'limit' => 1 ] );
        $order  = $orders[0] ?? null;

        if ( ! $order instanceof \WC_Order ) {
            if ( isset( $this->c->logger ) ) {
                $this->c->logger->info( Constants::PLUGIN_TITLE . " webhook: no order found for transaction {$transaction_id}, status={$status}" );
            }
            return;
        }

        if ( ! in_array( $order->get_payment_method(), [ Constants::CARD_GATEWAY_ID, Constants::ACH_GATEWAY_ID ], true ) ) {
            return;
        }

        $order_merchant   = (string) $order->get_meta( Constants::MERCHANT_META );
        $payload_merchant = is_array( $data ) ? (string) ( $data['merchant_id'] ?? '' ) : '';

        if ( $order_merchant !== '' && $payload_merchant !== '' && $order_merchant !== $payload_merchant ) {
            if ( isset( $this->c->logger ) ) {
                $this->c->logger->error( Constants::PLUGIN_TITLE . " webhook: transaction {$transaction_id} belongs to merchant {$payload_merchant}, but order {$order->get_id()} was paid to {$order_merchant}. Ignoring." );
            }
            return;
        }

        if ( $is_partial_refund ) {
            $this->apply_partial_refund( $order, $data, $transaction_id );
            return;
        }

        if ( $new_status === 'refunded' ) {
            $this->apply_full_refund( $order, $data, $transaction_id );
            return;
        }

        if ( $order->get_status() === $new_status
            || in_array( $order->get_status(), self::BLOCKED_TRANSITIONS[ $new_status ] ?? [], true )
        ) {
            return;
        }

        // Settling a partial approval only means the partial amount came in - keep it for review.
        if ( in_array( $new_status, [ 'processing', 'completed' ], true ) && $order->get_meta( Constants::PARTIAL_APPROVAL_META ) === 'yes' ) {
            $order->add_order_note( sprintf(
                /* translators: 1: plugin title, 2: gateway transaction status */
                __( '%1$s webhook reported status %2$s, but this order was only partially approved. Left on hold for review.', 'fluid-pay-for-woocommerce' ),
                Constants::PLUGIN_TITLE,
                esc_html( $status )
            ) );
            return;
        }

        $order->update_status(
            $new_status,
            sprintf(
                /* translators: 1: plugin title, 2: gateway transaction status */
                __( 'Updated via %1$s webhook (status: %2$s).', 'fluid-pay-for-woocommerce' ),
                Constants::PLUGIN_TITLE,
                esc_html( $status )
            )
        );
    }

    // data.amount is this refund transaction's own amount, preferred over get_remaining_refund_amount()
    // since a "refund" event can itself be partial. Falls back when the payload has no amount.
    // A refund event's data.id is the gateway refund's own transaction ID - used to skip a refund
    // that is already recorded (see RefundMatcher).
    private function apply_full_refund( \WC_Order $order, ?array $data, string $transaction_id ): void
    {
        $has_amount = is_array( $data ) && isset( $data['amount'] );
        $refund_id  = is_array( $data ) && ( $data['type'] ?? '' ) === 'refund' ? (string) ( $data['id'] ?? '' ) : '';

        if ( $refund_id !== '' && RefundMatcher::link_to_existing_refund( $order, $refund_id, $has_amount ? (int) $data['amount'] : null ) ) {
            return;
        }

        if ( $order->get_status() === 'refunded' ) {
            return;
        }

        $amount = $has_amount
            ? round( ( (float) $data['amount'] ) / 100, 2 )
            : (float) $order->get_remaining_refund_amount();

        $refund = $this->create_refund(
            $order,
            $amount,
            $transaction_id,
            __( 'Refunded', 'fluid-pay-for-woocommerce' )
        );

        if ( $refund && $refund_id !== '' ) {
            RefundMatcher::link( $order, $refund, $refund_id );
        }
    }

    // amount_refunded is a running cumulative total, not this event's delta - only the portion not
    // yet recorded is refunded, so a duplicate/repeat event doesn't double-refund. The refund is
    // left unlinked, so the matching refund event can still claim it instead of adding another.
    private function apply_partial_refund( \WC_Order $order, ?array $data, string $transaction_id ): void
    {
        if ( ! is_array( $data ) || ! isset( $data['amount_refunded'] ) ) {
            return;
        }

        $reported = round( ( (float) $data['amount_refunded'] ) / 100, 2 );
        $delta    = round( $reported - (float) $order->get_total_refunded(), 2 );

        $this->create_refund(
            $order,
            $delta,
            $transaction_id,
            __( 'Partially refunded', 'fluid-pay-for-woocommerce' )
        );
    }

    // Caps at what's still refundable and ignores amounts within half a cent of zero (float rounding).
    private function create_refund( \WC_Order $order, float $amount, string $transaction_id, string $label ): ?\WC_Order_Refund
    {
        $amount = min( $amount, (float) $order->get_remaining_refund_amount() );

        if ( $amount <= 0.005 ) {
            return null;
        }

        $result = wc_create_refund( [
            'order_id'       => $order->get_id(),
            'amount'         => $amount,
            'reason'         => sprintf(
                /* translators: 1: refund label (Refunded / Partially refunded), 2: plugin title, 3: transaction id */
                __( '%1$s via %2$s webhook (transaction %3$s).', 'fluid-pay-for-woocommerce' ),
                $label,
                Constants::PLUGIN_TITLE,
                $transaction_id
            ),
            'refund_payment' => false,
        ] );

        if ( is_wp_error( $result ) ) {
            if ( isset( $this->c->logger ) ) {
                $this->c->logger->error( Constants::PLUGIN_TITLE . " webhook: refund creation failed for transaction {$transaction_id}: " . $result->get_error_message() );
            }
            return null;
        }

        RefundMatcher::stamp_account( $order, $result );

        return $result;
    }

    public static function get_callback_url(): string
    {
        return add_query_arg( 'key', self::get_secret(), rest_url( Constants::REST_NAMESPACE . '/webhook' ) );
    }

    private static function get_secret(): string
    {
        $secret = get_option( Constants::WEBHOOK_SECRET_OPTION );

        if ( ! $secret ) {
            $secret = wp_generate_password( 32, false );
            update_option( Constants::WEBHOOK_SECRET_OPTION, $secret );
        }

        return $secret;
    }
}
