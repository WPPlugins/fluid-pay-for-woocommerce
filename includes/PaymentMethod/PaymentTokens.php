<?php declare( strict_types=1 );

namespace FpPmGwWc\PaymentMethod;

defined( 'ABSPATH' ) || exit;

use FpPmGwWc\Constants;
use FpPmGwWc\Container;
use FpPmGwWc\Settings\Settings;
use PaymentGateway\Exceptions\GatewayException;
use PaymentGateway\Types\Transaction\PaymentMethod\CustomerToken\CustomerToken;
use PaymentGateway\Types\Transaction\Response;

// WooCommerce payment tokens backed by Fluid Pay vault records, for one gateway (card or ACH).
final class PaymentTokens {

    private Container $c;
    private string $gateway_id;
    private string $type;

    public function __construct( Container $c, string $gateway_id, string $type ) {
        $this->c          = $c;
        $this->gateway_id = $gateway_id;
        $this->type       = $type;
    }

    public function customer_token_for( string $token_id, \WC_Order $order ): ?CustomerToken {
        $wc_token = \WC_Payment_Tokens::get( $token_id );

        if ( ! $wc_token
            || $wc_token->get_gateway_id() !== $this->gateway_id
            || (int) $wc_token->get_user_id() !== (int) $order->get_customer_id()
            || ! Settings::token_matches_current_account( $wc_token )
        ) {
            return null;
        }

        $data = json_decode( $wc_token->get_token(), true );

        if ( empty( $data['customer_id'] ) || empty( $data['payment_method_id'] ) ) {
            return null;
        }

        $customer_token = new CustomerToken();
        $customer_token->set_id( $data['customer_id'] );
        $customer_token->set_payment_method_id( $data['payment_method_id'] );
        $customer_token->payment_method_type = $data['payment_method_type'] ?? $this->type;

        return $customer_token;
    }

    // Links the token to the order, so renewals charge the method the customer actually picked.
    public function attach( \WC_Order $order, ?\WC_Payment_Token $token ): void {
        if ( ! $token || ! $token->get_id() || $token->get_gateway_id() !== $this->gateway_id ) {
            return;
        }

        if ( ! in_array( $token->get_id(), array_map( 'intval', $order->get_payment_tokens() ), true ) ) {
            $order->add_payment_token( $token );
        }
    }

    public function save_from_transaction( Response $data, \WC_Order $order ): ?\WC_Payment_Token {
        if ( $this->type === 'ach' ) {
            $ach     = $data->response_body->ach ?? null;
            $details = [ 'last4' => $ach && $ach->masked_account_number ? substr( $ach->masked_account_number, -4 ) : '' ];
        } else {
            $card    = $data->response_body->card ?? null;
            $details = [
                'last4'      => $card->last_four ?? '',
                'card_type'  => $card->card_type ?? '',
                'expiration' => $card ? (string) $card->get_expiration_date() : '',
                'bin'        => $card->first_six ?? '',
            ];
        }

        return $this->save(
            (int) $order->get_customer_id(),
            (string) $data->get_customer_id(),
            (string) $data->customer_payment_id,
            $details,
            'order ' . $order->get_id()
        );
    }

    // Vaults a tokenizer token under the user's existing vault customer (or a new one) and saves it.
    public function save_from_tokenizer( string $tokenizer_token, int $user_id ): ?\WC_Payment_Token {
        $gateway     = $this->c->get_active_gateway();
        $customer_id = $this->find_vault_customer_id( $user_id );

        try {
            if ( $customer_id ) {
                $token_request        = new \PaymentGateway\Types\Vault\PaymentMethod\Token();
                $token_request->token = $tokenizer_token;

                $res = $gateway->vault->create_payment_method( $customer_id, 'token', $token_request, true, true );
            } else {
                $customer_create                        = new \PaymentGateway\Types\Vault\Customer\Create();
                $customer_create->default_payment        = new \PaymentGateway\Types\Vault\PaymentMethod\Create();
                $customer_create->default_payment->token = $tokenizer_token;

                $res         = $gateway->vault->create_customer( $customer_create, true, true );
                $customer_id = $res->data->get_id();
            }
        } catch ( GatewayException | \JsonMapper_Exception $e ) {
            $this->c->logger->error( 'Vault payment method creation failed: ' . $e->getMessage() );
            return null;
        }

        $payments = $res->data->data->customer->payments;
        $methods  = ( $this->type === 'ach' ? $payments->ach ?? [] : $payments->cards ?? [] ) ?: [];
        $method   = end( $methods );

        if ( ! $method ) {
            return null;
        }

        $masked_number = (string) ( $method->masked_number ?? '' );
        $details       = $this->type === 'ach'
            ? [ 'last4' => substr( (string) ( $method->masked_account_number ?? '' ), -4 ) ]
            : [
                'last4'      => substr( $masked_number, -4 ),
                'card_type'  => $method->card_type ?? '',
                'expiration' => (string) $method->get_expiration_date(),
                'bin'        => substr( $masked_number, 0, 6 ),
            ];

        return $this->save( $user_id, (string) $customer_id, (string) $method->get_id(), $details, 'vaulted' );
    }

    private function find_vault_customer_id( int $user_id ): ?string {
        if ( ! $user_id ) {
            return null;
        }

        foreach ( [ Constants::CARD_GATEWAY_ID, Constants::ACH_GATEWAY_ID ] as $gateway_id ) {
            foreach ( \WC_Payment_Tokens::get_customer_tokens( $user_id, $gateway_id ) as $token ) {
                $data = json_decode( $token->get_token(), true );

                if ( Settings::token_matches_current_account( $token ) && ! empty( $data['customer_id'] ) ) {
                    return $data['customer_id'];
                }
            }
        }

        return null;
    }

    /** @param array{last4: string, card_type?: string, expiration?: string, bin?: string} $details expiration is "MM/YY" */
    private function save( int $user_id, string $customer_id, string $payment_method_id, array $details, string $source ): ?\WC_Payment_Token {
        if ( ! $user_id || $customer_id === '' || $payment_method_id === '' ) {
            return null;
        }

        $environment = Settings::get_environment();
        $bin         = $this->type === 'ach' ? '' : (string) ( $details['bin'] ?? '' );

        if ( $this->type === 'ach' ) {
            $token = new \WC_Payment_Token_ECheck();
        } else {
            [ $expiry_month, $expiry_year ] = array_pad( explode( '/', $details['expiration'] ?? '' ), 2, '' );

            $token = new \WC_Payment_Token_CC();
            $token->set_card_type( $details['card_type'] ?? '' );
            $token->set_expiry_month( $expiry_month );
            $token->set_expiry_year( $expiry_year !== '' ? '20' . $expiry_year : '' );
        }

        $token->set_last4( $details['last4'] );
        $token->set_token( wp_json_encode( [
            'customer_id'         => $customer_id,
            'payment_method_id'   => $payment_method_id,
            'payment_method_type' => $this->type,
        ] ) );
        $token->set_gateway_id( $this->gateway_id );
        $token->set_user_id( $user_id );
        $token->add_meta_data( Constants::ENVIRONMENT_META, $environment, true );
        $token->add_meta_data( Constants::MERCHANT_META, Settings::get_merchant_id( $environment ), true );

        if ( $bin !== '' ) {
            $token->add_meta_data( Constants::BIN_META, $bin, true );
        }

        if ( ! $token->validate() ) {
            $this->c->logger->error( sprintf( 'Failed to validate %s payment token (%s) for saving.', $this->type, $source ) );
            return null;
        }

        $token->save();
        $this->c->logger->info( sprintf( 'Saved %s token %d (%s) for user %d under environment "%s".', $this->type, $token->get_id(), $source, $user_id, $environment ) );

        return $token;
    }
}
