<?php declare( strict_types=1 );

namespace FpPmGwWc\PaymentMethod;

defined( 'ABSPATH' ) || exit;

use FpPmGwWc\Builder;
use FpPmGwWc\Constants;
use FpPmGwWc\Container;
use FpPmGwWc\Gateway\AmountMismatchException;
use FpPmGwWc\Gateway\RefundMatcher;
use FpPmGwWc\Gateway\Transaction;
use FpPmGwWc\Helper\Formatter;
use FpPmGwWc\Settings\Settings;
use PaymentGateway\Exceptions\GatewayException;
use PaymentGateway\Types\Transaction\PaymentMethod\Request;
use PaymentGateway\Types\Transaction\Response;
use WC_Payment_Gateway;
use function wc_add_notice;

abstract class AbstractPaymentMethod extends WC_Payment_Gateway {

    protected Container $c;
    public string $save_method = 'no';
    private ?PaymentTokens $payment_tokens = null;

    public function __construct( Container $c, string $title ) {
        $this->c            = $c;
        $this->id           = $this->get_method_id();
        $this->has_fields   = true;
        $this->title        = $title;
        $this->method_title = Constants::PLUGIN_TITLE;
        $this->supports     = Constants::PAYMENT_SUPPORTS;

        $this->init_form_fields();
        $this->init_settings();
        $this->apply_enabled_setting();
        $this->description = $this->get_option( 'description', __( 'Accept payments on your WooCommerce store securely.', 'fluid-pay-for-woocommerce' ) );

        add_action( 'wp_enqueue_scripts', [ $this, 'payment_scripts' ] );
    }

    public function is_available(): bool {
        return ! $this->is_legacy_checkout_page() && $this->is_gateway_enabled_in_settings();
    }

    protected function apply_enabled_setting(): void {
        $this->enabled = $this->is_gateway_enabled_in_settings() ? 'yes' : 'no';
        $this->settings['enabled'] = $this->enabled;
    }

    public function init_form_fields(): void {
        $this->form_fields = [
            'enabled'     => [
                'title'   => __( 'Enable/Disable', 'fluid-pay-for-woocommerce' ),
                'type'    => 'checkbox',
                'label'   => __( 'Enable this payment method', 'fluid-pay-for-woocommerce' ),
                'default' => 'no',
            ],
            'description' => [
                'title'   => __( 'Description', 'fluid-pay-for-woocommerce' ),
                'type'    => 'textarea',
                'default' => '',
            ],
        ];
    }

    private function is_gateway_enabled_in_settings(): bool {
        if ( ( Settings::get_general_settings()['enabled'] ?? '' ) !== 'yes' ) {
            return false;
        }

        $method_settings = $this->get_transaction_type() === 'ach' ? Settings::get_ach_settings() : Settings::get_card_settings();

        return ( $method_settings['enabled'] ?? '' ) === 'yes';
    }

    protected function is_legacy_checkout_page(): bool {
        if ( is_checkout_pay_page( true ) || is_add_payment_method_page() ) {
            return false;
        }

        if ( doing_action( 'wc_ajax_update_order_review' ) || doing_action( 'wc_ajax_checkout' ) ) {
            return true;
        }

        global $post;

        if ( ! is_checkout() || ! $post ) {
            return false;
        }

        return ! has_block( 'woocommerce/checkout', $post );
    }

    public function process_payment( $order_id ) {
        $order = \wc_get_order( $order_id );

        if ( ! $order ) {
            return [ 'result' => 'failure', 'redirect' => '' ];
        }

        if ( $order instanceof \WC_Subscription ) {
            return $this->process_change_payment_method( $order );
        }

        // Guards against a double submit / retry charging an order that already went through.
        if ( $order->is_paid() || ( $order->get_transaction_id() !== '' && $order->has_status( 'on-hold' ) ) ) {
            $this->c->logger->info( sprintf( 'Order %d is already paid, skipping a second charge.', $order->get_id() ) );

            return [
                'result'   => 'success',
                'redirect' => $this->get_return_url( $order ),
            ];
        }

        $b = new Builder( $this->c );

        $creds = Settings::get_active_credentials();

        if ( $creds['api_url'] === '' || $creds['api_key'] === '' ) {
            /* translators: %s: plugin title */
            return $this->failure( sprintf( __( '%s configuration error. Please contact the shop owner.', 'fluid-pay-for-woocommerce' ), Constants::PLUGIN_TITLE ) );
        }

        $transaction = new Transaction($this->c);

        $save_payment_method = $this->get_save_payment_method();
        $this->save_method   = $save_payment_method ? 'yes' : 'no';

        $payment_method_request = new Request();

        $saved_token_id = $this->get_saved_payment_method_id();
        $wc_token       = null;

        if ( $saved_token_id !== '' ) {
            $wc_token       = \WC_Payment_Tokens::get( $saved_token_id );
            $customer_token = $this->tokens()->customer_token_for( $saved_token_id, $order );

            if ( ! $customer_token ) {
                return $this->failure( __( 'The selected saved payment method is no longer valid.', 'fluid-pay-for-woocommerce' ) );
            }

            $payment_method_request->customer = $customer_token;
            $this->seed_session_bin_from_token( $wc_token );
        } else {
            $payment_method_request->token = $this->get_tokenizer_value();
            $this->seed_session_bin_from_payment_data();
        }

        try {
            // Order-pay has no cart fee preview baked into the order - replace our fee lines with
            // whatever calculate returns so the total the shopper just saw is what gets charged.
            // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WC verified the pay nonce.
            $replace_own_fees = isset( $_POST['woocommerce_pay'] );

            $transaction_request = $b->build_transaction_request(
                $order,
                $payment_method_request,
                $save_payment_method,
                null,
                $replace_own_fees
            );

            // Only here, where the shopper is present - renewals run without one.
            $ip_address = \WC_Geolocation::get_ip_address();
            if ( $ip_address !== '' ) {
                $transaction_request->ip_address = $ip_address;
            }

            $res = $transaction->transaction( $order, $transaction_request );
            if ( Transaction::is_success( $res ) && $this->charged_card_differs_from_fee_card( $res->data ) ) {
                return $this->reverse_mismatched_charge( $order, $res->data, $transaction );
            }

            if ( Transaction::is_success( $res ) ) {
                Transaction::apply_success(
                    $order,
                    $transaction_request,
                    $res,
                    __( 'Payment authorized via API endpoint. Awaiting capture.', 'fluid-pay-for-woocommerce' ),
                    __( 'Payment successfully processed via API endpoint.', 'fluid-pay-for-woocommerce' )
                );

                if ( $save_payment_method && $saved_token_id === '' ) {
                    $wc_token = $this->tokens()->save_from_transaction( $res->data, $order );
                }

                $this->store_payment_meta_for_order( $order, $wc_token );
                WC()->cart->empty_cart();

                return [
                    'result'   => 'success',
                    'redirect' => $this->get_return_url( $order ),
                ];
            }

            $this->c->logger->error( sprintf(
                'Transaction declined for order %d: %s',
                $order->get_id(),
                $this->describe_decline_reason( $res->data )
            ) );

            return $this->failure( __( 'Transaction declined by payment processor.', 'fluid-pay-for-woocommerce' ) );
        } catch ( AmountMismatchException $e ) {
            $this->c->logger->error( sprintf( 'Order %d not charged: %s', $order->get_id(), $e->getMessage() ) );

            return $this->failure( __( 'The order total changed while processing your payment. Please review your order and try again.', 'fluid-pay-for-woocommerce' ) );
        } catch ( GatewayException | \JsonMapper_Exception $e ) {
            // The raw gateway message stays in the log - customers only get a generic notice.
            $this->c->logger->error( sprintf( 'Payment failed for order %d: %s', $order->get_id(), $e->getMessage() ) );

            return $this->failure( __( 'We could not process your payment. Please check your payment details and try again.', 'fluid-pay-for-woocommerce' ) );
        }
    }

    private function describe_decline_reason( Response $data ): string {
        $parts = [
            'response_code' => $data->response_code ?? null,
            'response'      => $data->response ?? null,
        ];

        $method_response = $this->get_transaction_type() === 'ach'
            ? ( $data->response_body->ach ?? null )
            : ( $data->response_body->card ?? null );

        if ( $method_response ) {
            $parts['processor_response_code'] = $method_response->processor_response_code ?? null;
            $parts['processor_response_text'] = $method_response->processor_response_text ?? null;

            if ( $this->get_transaction_type() !== 'ach' ) {
                $parts['avs_response_code'] = $method_response->avs_response_code ?? null;
                $parts['cvv_response_code'] = $method_response->cvv_response_code ?? null;
            }
        }

        $parts = array_filter( $parts, static function ( $value ) {
            return $value !== null && $value !== '';
        } );

        if ( empty( $parts ) ) {
            return 'no decline detail returned by processor';
        }

        $formatted = [];
        foreach ( $parts as $key => $value ) {
            $formatted[] = "{$key}={$value}";
        }

        return implode( ', ', $formatted );
    }

    public function payment_fields(): void {
        $this->render_classic_payment_form();
    }

    /**
     * @param int        $order_id
     * @param float|null $amount
     * @param string     $reason
     *
     * @return bool|\WP_Error
     */
    public function process_refund( $order_id, $amount = null, $reason = '' ) {
        $order = \wc_get_order( $order_id );

        if ( ! $order ) {
            return new \WP_Error( 'invalid_order', __( 'Invalid order.', 'fluid-pay-for-woocommerce' ) );
        }

        $transaction_id = $order->get_transaction_id();

        if ( empty( $transaction_id ) ) {
            return new \WP_Error( 'missing_transaction_id', __( 'This order has no gateway transaction ID to refund.', 'fluid-pay-for-woocommerce' ) );
        }

        $refund_amount = $amount !== null ? (float) $amount : (float) $order->get_total();

        $refund_request         = new \PaymentGateway\Types\Transaction\Refund\Request();
        $refund_request->amount = Formatter::format_amount( $refund_amount );

        $environment    = Settings::get_order_environment( $order ) ?: Settings::get_environment();
        $order_merchant = (string) $order->get_meta( Constants::MERCHANT_META );
        $merchant_id    = Settings::get_merchant_id( $environment );

        if ( $order_merchant !== '' && $order_merchant !== $merchant_id ) {
            return new \WP_Error( 'merchant_mismatch', sprintf(
                /* translators: 1: merchant ID the order was paid to, 2: merchant ID the plugin is connected to */
                __( 'This order was paid to merchant %1$s, but the plugin is now connected to merchant %2$s. Refund it from that merchant in the gateway.', 'fluid-pay-for-woocommerce' ),
                $order_merchant,
                $merchant_id !== '' ? $merchant_id : '-'
            ) );
        }

        try {
            $transaction = new Transaction( $this->c );
            $res         = $transaction->refund( $refund_request, $transaction_id, $environment );

            // Links the WC refund being processed to the gateway refund, so its webhook skips it.
            if ( ! empty( $res->data->id ) ) {
                RefundMatcher::link_to_existing_refund( $order, (string) $res->data->id, Formatter::format_amount( $refund_amount ) );
            }

            $note = sprintf(
                /* translators: 1: refunded amount, 2: gateway transaction ID */
                __( 'Refunded %1$s via API endpoint (transaction ID: %2$s).', 'fluid-pay-for-woocommerce' ),
                wc_price( $refund_amount ),
                esc_html( $transaction_id )
            );

            if ( $reason !== '' ) {
                /* translators: %s: refund reason */
                $note .= ' ' . sprintf( __( 'Reason: %s', 'fluid-pay-for-woocommerce' ), esc_html( $reason ) );
            }

            $order->add_order_note( $note );

            return true;
        } catch ( GatewayException | \JsonMapper_Exception $e ) {
            $this->c->logger->error( 'Refund failed for order ' . $order_id . ': ' . $e->getMessage() );

            return new \WP_Error( 'refund_failed', __( 'The refund could not be processed by the payment gateway. See the plugin log for details.', 'fluid-pay-for-woocommerce' ) );
        }
    }

    public function payment_scripts(): void {
        $is_relevant_page = is_checkout_pay_page( true ) || is_add_payment_method_page();

        if ( ! $is_relevant_page || ! $this->is_available() ) {
            return;
        }

        Settings::register_tokenizer_script();
        wp_enqueue_script( Constants::TOKENIZER_SCRIPT_HANDLE );

        $plugin_root_path = plugin_dir_path( dirname( dirname( __FILE__ ) ) );
        $plugin_root_url  = plugin_dir_url( dirname( dirname( __FILE__ ) ) );
        $asset_file       = $plugin_root_path . 'build/classic_payment.asset.php';
        $assets           = file_exists( $asset_file ) ? require $asset_file : [ 'dependencies' => [], 'version' => '1.0.0' ];

        wp_register_script(
            Constants::CLASSIC_SCRIPT_HANDLE,
            $plugin_root_url . 'build/classic_payment.js',
            Settings::with_fingerprint_script( array_merge( $assets['dependencies'], [ Constants::TOKENIZER_SCRIPT_HANDLE ] ) ),
            $assets['version'],
            true
        );
        wp_enqueue_script( Constants::CLASSIC_SCRIPT_HANDLE );

        $creds = Settings::get_active_credentials();

        $config = [
            'gatewayId'       => $this->id,
            'transactionType' => $this->get_transaction_type(),
            'containerId'     => $this->get_tokenizer_container_id(),
            'hiddenInputId'   => $this->get_tokenizer_input_id(),
            'binInputId'      => $this->get_tokenizer_bin_input_id(),
            'publicKey'       => $creds['public_key'],
            'tokenizerUrl'    => Settings::get_tokenizer_base_url( $creds['environment'] ),
            'enableFees'      => is_checkout_pay_page( true ),
            'tokenBins'       => $this->get_saved_token_bins(),
        ];

        if ( $config['enableFees'] ) {
            $config = array_merge( $config, $this->get_order_pay_fee_config() );
        }

        wp_add_inline_script(
            Constants::CLASSIC_SCRIPT_HANDLE,
            'window.fppmgwwcClassicConfigs = window.fppmgwwcClassicConfigs || []; window.fppmgwwcClassicConfigs.push(' . wp_json_encode( $config ) . ');',
            'after'
        );
    }

    private function get_order_pay_fee_config(): array {
        global $wp;

        return [
            'orderId'   => absint( $wp->query_vars['order-pay'] ?? 0 ),
            'restUrl'   => esc_url_raw( rest_url( Constants::REST_NAMESPACE . '/order-fees' ) ),
            'restNonce' => wp_create_nonce( 'wp_rest' ),
            'feeError'  => __( "We couldn't calculate the transaction fees. Please try again.", 'fluid-pay-for-woocommerce' ),
        ];
    }

    /** @return array<string, string> token id => BIN */
    private function get_saved_token_bins(): array {
        if ( ! is_user_logged_in() ) {
            return [];
        }

        $bins = [];

        foreach ( \WC_Payment_Tokens::get_customer_tokens( get_current_user_id(), $this->id ) as $token ) {
            if ( ! Settings::token_matches_current_account( $token ) ) {
                continue;
            }

            $bin = (string) $token->get_meta( Constants::BIN_META );
            if ( $bin !== '' ) {
                $bins[ (string) $token->get_id() ] = $bin;
            }
        }

        return $bins;
    }

    protected function get_tokenizer_container_id(): string {
        return $this->id . '-tokenizer-container';
    }

    protected function get_tokenizer_input_id(): string {
        return $this->id . '-tokenizer-value';
    }

    protected function get_tokenizer_bin_input_id(): string {
        return $this->id . '-cc-bin';
    }

    protected function get_tokenizer_value(): string {
        $classic_value = (string) $this->get_payment_data_value( $this->get_tokenizer_input_id(), '' );

        if ( $classic_value !== '' ) {
            return $classic_value;
        }

        return (string) $this->get_payment_data_value( Constants::PAYMENT_TOKEN_ID, '' );
    }

    protected function render_classic_payment_form(): void {
        if ( $this->supports( 'tokenization' ) && is_user_logged_in() ) {
            echo '<div class="fppmgwwc-classic-saved-tokens">';
            $this->saved_payment_methods();
            echo '</div>';
        }

        printf(
            '<div id="%1$s" class="fppmgwwc-classic-tokenizer-container" style="margin-top:10px;"></div><input type="hidden" id="%2$s" name="%2$s" value="" /><input type="hidden" id="%3$s" name="%4$s" value="" />',
            esc_attr( $this->get_tokenizer_container_id() ),
            esc_attr( $this->get_tokenizer_input_id() ),
            esc_attr( $this->get_tokenizer_bin_input_id() ),
            esc_attr( Constants::CC_BIN_FIELD )
        );
    }

    protected function process_change_payment_method( \WC_Subscription $subscription ): array {
        $saved_token_id = $this->get_saved_payment_method_id();

        if ( $saved_token_id !== '' ) {
            if ( ! $this->tokens()->customer_token_for( $saved_token_id, $subscription ) ) {
                return $this->failure( __( 'The selected saved payment method is no longer valid.', 'fluid-pay-for-woocommerce' ) );
            }

            $token = \WC_Payment_Tokens::get( $saved_token_id );
        } else {
            $token = $this->vault_entered_payment_method( (int) $subscription->get_customer_id() );

            if ( is_array( $token ) ) {
                return $token;
            }
        }

        $this->store_payment_meta( $subscription, $token );

        return [
            'result'   => 'success',
            'redirect' => $this->get_return_url( $subscription ),
        ];
    }

    public function add_payment_method() {
        if ( $this->get_saved_payment_method_id() !== '' ) {
            return $this->failure( __( 'That payment method is already saved to your account.', 'fluid-pay-for-woocommerce' ) );
        }

        $token = $this->vault_entered_payment_method( get_current_user_id() );

        if ( is_array( $token ) ) {
            return $token;
        }

        return [
            'result'   => 'success',
            'redirect' => wc_get_endpoint_url( 'payment-methods', '', wc_get_page_permalink( 'myaccount' ) ),
        ];
    }

    /** @return \WC_Payment_Token|array the saved token, or the failure response to return */
    private function vault_entered_payment_method( int $user_id ) {
        $tokenizer_token = $this->get_tokenizer_value();

        if ( $tokenizer_token === '' ) {
            return $this->failure( __( 'Please enter your payment details.', 'fluid-pay-for-woocommerce' ) );
        }

        return $this->tokens()->save_from_tokenizer( $tokenizer_token, $user_id )
            ?? $this->failure( __( 'We could not verify that payment method. Please check the details and try again.', 'fluid-pay-for-woocommerce' ) );
    }

    // The order and its subscriptions get the environment (for refunds/renewals) and the charged token.
    protected function store_payment_meta_for_order( \WC_Order $order, ?\WC_Payment_Token $token ): void {
        $this->store_payment_meta( $order, $token );

        foreach ( function_exists( 'wcs_get_subscriptions_for_order' ) ? wcs_get_subscriptions_for_order( $order, [ 'order_type' => 'any' ] ) : [] as $subscription ) {
            $this->store_payment_meta( $subscription, $token );
        }
    }

    private function store_payment_meta( \WC_Order $order, ?\WC_Payment_Token $token ): void {
        $order->update_meta_data( Constants::ENVIRONMENT_META, Settings::get_environment() );
        $order->update_meta_data( Constants::MERCHANT_META, Settings::get_merchant_id() );
        $order->save();
        $this->tokens()->attach( $order, $token );
    }

    private function charged_card_differs_from_fee_card( Response $data ): bool {
        $fee_bin     = function_exists( 'WC' ) && WC()->session ? (string) WC()->session->get( Constants::CC_BIN_SESSION ) : '';
        $charged_bin = (string) ( $data->response_body->card->first_six ?? '' );

        if ( $fee_bin === '' || $charged_bin === '' ) {
            return false;
        }

        return strncmp( $fee_bin, $charged_bin, min( strlen( $fee_bin ), strlen( $charged_bin ) ) ) !== 0;
    }

    private function reverse_mismatched_charge( \WC_Order $order, Response $data, Transaction $transaction ): array {
        $transaction_id = (string) ( $data->id ?? '' );

        try {
            $transaction->void( $transaction_id );
        } catch ( GatewayException | \JsonMapper_Exception $e ) {
            $this->c->logger->error( sprintf( 'Order %d: void of %s failed after a card BIN mismatch: %s', $order->get_id(), $transaction_id, $e->getMessage() ) );
            $order->set_transaction_id( $transaction_id );
            $this->store_payment_meta( $order, null );
            $order->update_status( 'on-hold', __( 'The card charged differs from the card the fees were calculated for, and voiding the transaction failed. Check the transaction in the gateway before fulfilling this order.', 'fluid-pay-for-woocommerce' ) );

            return [
                'result'   => 'success',
                'redirect' => $this->get_return_url( $order ),
            ];
        }

        $this->c->logger->error( sprintf( 'Order %d: voided %s, the charged card BIN differs from the BIN the fees were calculated for.', $order->get_id(), $transaction_id ) );
        $order->add_order_note( __( 'Payment voided: the card charged differs from the card the fees were calculated for.', 'fluid-pay-for-woocommerce' ) );

        return $this->failure( __( 'The card you paid with does not match the card the fees were calculated for. Please re-enter your card details and try again.', 'fluid-pay-for-woocommerce' ) );
    }

    private function failure( string $notice ): array {
        wc_add_notice( $notice, 'error' );

        return [ 'result' => 'failure', 'redirect' => '' ];
    }

    private function tokens(): PaymentTokens {
        return $this->payment_tokens ??= new PaymentTokens( $this->c, $this->id, $this->get_transaction_type() );
    }

    protected function get_payment_data_value( string $key, $default = null ) {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WC verifies the checkout nonce.
        return isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : $default;
    }

    protected function get_save_payment_method(): bool {
        if ( ! Settings::is_save_payment_method_enabled( $this->get_transaction_type() ) ) {
            return false;
        }

        return (bool) $this->get_payment_data_value( 'wc-' . $this->id . '-new-payment-method', false );
    }

    protected function get_saved_payment_method_id(): string {
        $token_id = (string) $this->get_payment_data_value( 'wc-' . $this->id . '-payment-token', '' );

        return ( $token_id !== '' && $token_id !== 'new' ) ? $token_id : '';
    }

    // Ensures charge-time calculate uses the same BIN the cart fee was previewed with.
    private function seed_session_bin_from_token( ?\WC_Payment_Token $token ): void {
        if ( ! $token || ! function_exists( 'WC' ) || ! WC()->session ) {
            return;
        }

        $bin = (string) $token->get_meta( Constants::BIN_META );
        if ( $bin !== '' ) {
            WC()->session->set( Constants::CC_BIN_SESSION, $bin );
        }
    }

    private function seed_session_bin_from_payment_data(): void {
        if ( ! function_exists( 'WC' ) || ! WC()->session ) {
            return;
        }

        $bin = (string) $this->get_payment_data_value( Constants::CC_BIN_FIELD, '' );
        if ( $bin !== '' ) {
            WC()->session->set( Constants::CC_BIN_SESSION, $bin );
        }
    }

    abstract public function get_method_id(): string;

    abstract public function get_transaction_type(): string;
}