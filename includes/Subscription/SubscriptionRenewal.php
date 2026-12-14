<?php declare( strict_types=1 );

namespace FpPmGwWc\Subscription;

defined( 'ABSPATH' ) || exit;

use FpPmGwWc\Builder;
use FpPmGwWc\Constants;
use FpPmGwWc\Container;
use FpPmGwWc\Gateway\Transaction;
use FpPmGwWc\Settings\Settings;
use PaymentGateway\Exceptions\GatewayException;
use PaymentGateway\Types\Transaction\PaymentMethod\CustomerToken\CustomerToken;
use PaymentGateway\Types\Transaction\PaymentMethod\Request as PaymentMethodRequest;
use WC_Order;
use WC_Payment_Token;
use WC_Payment_Tokens;

// Charges the saved payment method when WooCommerce Subscriptions fires
// `woocommerce_scheduled_subscription_payment_{gateway_id}` for a due renewal.
final class SubscriptionRenewal {

    private Container $c;

    public function __construct( Container $c ) {
        $this->c = $c;

        add_action( 'woocommerce_scheduled_subscription_payment_' . Constants::CARD_GATEWAY_ID, [ $this, 'process_card_renewal' ], 10, 2 );
        add_action( 'woocommerce_scheduled_subscription_payment_' . Constants::ACH_GATEWAY_ID, [ $this, 'process_ach_renewal' ], 10, 2 );
        add_action( 'rest_api_init', [ $this, 'register_routes' ] );
    }

    // Lets an external cron service force Action Scheduler to run its due queue, since WP-Cron's
    // own trigger relies on site visitors.
    public function register_routes(): void {
        register_rest_route(
            Constants::REST_NAMESPACE,
            '/cron',
            [
                'methods'             => 'GET',
                'callback'            => [ $this, 'handle_cron_webhook' ],
                'permission_callback' => [ $this, 'validate_cron_secret' ],
                'args'                => [
                    'key' => [
                        'type'     => 'string',
                        'required' => true,
                    ],
                ],
            ]
        );
    }

    public function validate_cron_secret( \WP_REST_Request $request ): bool {
        $provided_key = sanitize_text_field( (string) $request->get_param( 'key' ) );

        if ( $provided_key === '' ) {
            return false;
        }

        return hash_equals( $this->get_cron_secret(), $provided_key );
    }

    public function handle_cron_webhook( \WP_REST_Request $request ): \WP_REST_Response {
        if ( ! function_exists( 'as_schedule_single_action' ) ) {
            return new \WP_REST_Response( [
                'success' => false,
                'message' => __( 'Action Scheduler is not available.', 'fluid-pay-for-woocommerce' ),
            ], 500 );
        }

        do_action( 'action_scheduler_run_queue', Constants::PLUGIN_TITLE . ' external cron webhook' );

        return new \WP_REST_Response( [ 'success' => true ], 200 );
    }

    // Generated once and stored, so the cron webhook URL keeps working.
    private function get_cron_secret(): string {
        $secret = get_option( Constants::CRON_SECRET_OPTION );

        if ( ! $secret ) {
            $secret = wp_generate_password( 32, false );
            update_option( Constants::CRON_SECRET_OPTION, $secret );
        }

        return $secret;
    }

    public function process_card_renewal( $amount_to_charge, WC_Order $renewal_order ): void {
        $this->process_renewal( $renewal_order, 'card' );
    }

    public function process_ach_renewal( $amount_to_charge, WC_Order $renewal_order ): void {
        $this->process_renewal( $renewal_order, 'ach' );
    }

    private function process_renewal( WC_Order $renewal_order, string $transaction_type ): void {
        $gateway_id  = Constants::PLUGIN_ID . '_' . $transaction_type;
        $environment = $this->get_subscription_environment( $renewal_order );
        $token       = $this->find_renewal_token( $renewal_order, $gateway_id, $environment );

        if ( ! $token ) {
            $renewal_order->update_status( 'failed', __( 'No valid saved payment method found for automatic renewal.', 'fluid-pay-for-woocommerce' ) );
            return;
        }

        $data = json_decode( $token->get_token(), true );

        if ( empty( $data['customer_id'] ) || empty( $data['payment_method_id'] ) ) {
            $renewal_order->update_status( 'failed', __( 'Saved payment method is missing vault details.', 'fluid-pay-for-woocommerce' ) );
            return;
        }

        $customer_token = new CustomerToken();
        $customer_token->set_id( $data['customer_id'] );
        $customer_token->set_payment_method_id( $data['payment_method_id'] );
        $customer_token->payment_method_type = $data['payment_method_type'] ?? $transaction_type;

        $payment_method_request            = new PaymentMethodRequest();
        $payment_method_request->customer  = $customer_token;

        $builder = new Builder( $this->c );

        try {
            $transaction_request = $builder->build_transaction_request( $renewal_order, $payment_method_request, false, $environment, true );
            $transaction         = new Transaction( $this->c );
            $res                 = $transaction->transaction( $renewal_order, $transaction_request, $environment );

            if ( Transaction::is_success( $res ) ) {
                Transaction::apply_success(
                    $renewal_order,
                    $transaction_request,
                    $res,
                    __( 'Automatic renewal payment authorized. Awaiting capture.', 'fluid-pay-for-woocommerce' )
                );

                $renewal_order->update_meta_data( Constants::ENVIRONMENT_META, $environment );
                $renewal_order->update_meta_data( Constants::MERCHANT_META, Settings::get_merchant_id( $environment ) );
                $renewal_order->save();
            } else {
                $renewal_order->update_status( 'failed', __( 'Automatic renewal payment declined by payment processor.', 'fluid-pay-for-woocommerce' ) );
            }
        } catch ( GatewayException | \JsonMapper_Exception $e ) {
            $this->c->logger->error( 'Subscription renewal payment failed: ' . $e->getMessage() );
            $renewal_order->update_status( 'failed', __( 'Automatic renewal payment failed due to a gateway error.', 'fluid-pay-for-woocommerce' ) );
        }
    }

    // Must use the environment the subscription was vaulted under (stored meta), not the store's
    // current toggle - otherwise flipping production/sandbox later misdirects or breaks renewals.
    private function get_subscription_environment( WC_Order $renewal_order ): string {
        if ( function_exists( 'wcs_get_subscriptions_for_renewal_order' ) ) {
            foreach ( wcs_get_subscriptions_for_renewal_order( $renewal_order ) as $subscription ) {
                $environment = Settings::get_order_environment( $subscription );

                if ( $environment !== '' ) {
                    return $environment;
                }
            }
        }

        // Pre-existing subscriptions with no stored meta: fall back to today's setting.
        return Settings::get_environment();
    }

    private function find_renewal_token( WC_Order $renewal_order, string $gateway_id, string $environment ): ?WC_Payment_Token {
        $candidates = [];

        foreach ( array_reverse( $renewal_order->get_payment_tokens() ) as $token_id ) {
            $token = WC_Payment_Tokens::get( $token_id );
            if ( $token ) {
                $candidates[] = $token;
            }
        }

        if ( empty( $candidates ) && function_exists( 'wcs_get_subscriptions_for_renewal_order' ) ) {
            foreach ( wcs_get_subscriptions_for_renewal_order( $renewal_order ) as $subscription ) {
                foreach ( array_reverse( $subscription->get_payment_tokens() ) as $token_id ) {
                    $token = WC_Payment_Tokens::get( $token_id );
                    if ( $token ) {
                        $candidates[] = $token;
                    }
                }
                if ( ! empty( $candidates ) ) {
                    break;
                }
            }
        }

        $customer_id = $renewal_order->get_customer_id();

        if ( empty( $candidates ) && $customer_id ) {
            $candidates = WC_Payment_Tokens::get_customer_tokens( $customer_id, $gateway_id );
        }

        foreach ( $candidates as $token ) {
            if ( $token->get_gateway_id() !== $gateway_id || (int) $token->get_user_id() !== (int) $customer_id ) {
                continue;
            }

            if ( Settings::token_matches_account( $token, $environment ) ) {
                return $token;
            }
        }

        return null;
    }
}
