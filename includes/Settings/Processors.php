<?php declare(strict_types=1);

namespace FpPmGwWc\Settings;

defined( 'ABSPATH' ) || exit;

use FpPmGwWc\Constants;

class Processors
{
    private $c;

    public function __construct( $c )
    {
        $this->c = $c;
        add_action( 'rest_api_init', [ $this, 'register_routes' ] );
    }

    public function register_routes(): void
    {
        register_rest_route( Constants::REST_NAMESPACE, '/processors', [
            'methods'             => \WP_REST_Server::READABLE,
            'callback'            => [ $this, 'get_processors' ],
            'permission_callback' => [ $this, 'check_admin_permission' ],
            'args'                => [
                'sandbox_mode' => [ 'type' => 'string', 'enum' => [ 'yes', 'no' ] ],
            ],
        ]);
    }

    public function check_admin_permission(): bool
    {
        return current_user_can( Constants::ADMIN_CAPABILITY );
    }

    public function get_processors( \WP_REST_Request $request ): \WP_REST_Response
    {
        $card_processors = [];
        $ach_processors  = [];
        // Plain data - the admin app renders it, so no markup crosses the API.
        $fee_programs    = [];
        $fee_error       = false;
        $merchant_id     = '';

        $query_sandbox_mode = $request->get_param('sandbox_mode');
        $gateway            = $this->c->get_active_gateway( $query_sandbox_mode );

        $connected = false;

        try {
            $gateway->user->get();
            $connected = true;
        } catch ( \Exception $e ) {
            $connected = false;
            if ( isset( $this->c->logger ) ) {
                $this->c->logger->error( Constants::PLUGIN_TITLE . ' API connection check failed: ' . $e->getMessage() );
            }
        }

        try {
            $environment             = Settings::environment_for( $query_sandbox_mode );
            $merchant                = $gateway->user->merchant()->data;
            $merchant_id             = $merchant->id;
            $surcharge_active        = $merchant->permissions->allow_surcharge || ($merchant->flags->surcharge_enabled ?? false);
            $cash_discount_active    = $merchant->flags->cash_discount_enabled ?? false;
            $processors              = $gateway->merchant->get_processors( $merchant->id );

            Settings::remember_merchant_id( $environment, (string) $merchant_id );

            // Prefer the processors selected in plugin settings - those are what checkout
            // actually charges with. Fall back to Fluid Pay's default_card / default_ach.
            $active_card_id = self::get_active_processor_id( 'card' );
            $active_ach_id  = self::get_active_processor_id( 'ach' );
            $card_processor = null;
            $ach_processor  = null;
            $default_card   = null;
            $default_ach    = null;

            foreach ( $processors->data as $processor ) {
                if ( empty( $processor->id ) ) {
                    continue;
                }

                $label = ! empty( $processor->name ) ? $processor->name : $processor->id;
                $processor_data = [ 'label' => $label, 'value' => $processor->id ];

                if ( $processor->supported_payment_methods !== null && in_array( 'card', $processor->supported_payment_methods, true ) ) {
                    $card_processors[] = $processor_data;
                }
                if ( $processor->supported_payment_methods !== null && in_array( 'ach', $processor->supported_payment_methods, true ) ) {
                    $ach_processors[] = $processor_data;
                }

                if ( $processor->id === $active_card_id ) {
                    $card_processor = $processor;
                }
                if ( $processor->id === $active_ach_id ) {
                    $ach_processor = $processor;
                }
                if ( $processor->default_card ) {
                    $default_card = $processor;
                }
                if ( $processor->default_ach ) {
                    $default_ach = $processor;
                }
            }

            if ( $card_processors && $default_card ) {
                array_unshift( $card_processors, self::default_option( $default_card ) );
            }
            if ( $ach_processors && $default_ach ) {
                array_unshift( $ach_processors, self::default_option( $default_ach ) );
            }

            if ( $environment === Settings::get_environment() ) {
                Settings::remember_active_processor( 'card', $card_processors );
                Settings::remember_active_processor( 'ach', $ach_processors );
            }

            $card_processor = $card_processor ?? $default_card;
            $ach_processor  = $ach_processor ?? $default_ach;

            $card_payment_adj        = $card_processor
                ? $this->get_fee_value_as_text( $card_processor->payment_adj_type, $card_processor->payment_adj_val )
                : '';
            $card_payment_adj_amount = $card_processor->payment_adj_val ?? 0;
            $ach_payment_adj         = $ach_processor
                ? $this->get_fee_value_as_text( $ach_processor->payment_adj_type, $ach_processor->payment_adj_val )
                : '';
            $ach_payment_adj_amount  = $ach_processor->payment_adj_val ?? 0;

            if ( $surcharge_active && $card_payment_adj_amount > 0 ) {
                $fee_programs[] = [ 'label' => 'Card surcharge', 'configuration' => $card_payment_adj ];
            } elseif ( $card_payment_adj_amount > 0 ) {
                $fee_programs[] = [ 'label' => 'Card service fee', 'configuration' => $card_payment_adj ];
            }

            if ( $ach_payment_adj_amount > 0 ) {
                $fee_programs[] = [ 'label' => 'ACH service fee', 'configuration' => $ach_payment_adj ];
            }

            if ( $cash_discount_active ) {
                $fee_programs[] = [ 'label' => 'ACH cash discount', 'configuration' => $ach_payment_adj ];
            }

        } catch ( \Exception $e ) {
            $fee_programs = [];
            $fee_error    = true;
            $merchant_id = '';
            $card_processors = [];
            $ach_processors = [];
            if ( isset( $this->c->logger ) ) {
                $this->c->logger->error( Constants::PLUGIN_TITLE . ' API error: ' . $e->getMessage() );
            }
        }

        $webhook_connected = false;

        try {
            $general_settings = Settings::get_general_settings();
            $is_sandbox_mode   = $query_sandbox_mode !== null
                ? ( $query_sandbox_mode === 'yes' )
                : ( ( $general_settings['sandbox_mode'] ?? '' ) === 'yes' );
            $webhook_id = $is_sandbox_mode
                ? ( $general_settings['sandbox_webhook'] ?? '' )
                : ( $general_settings['production_webhook'] ?? '' );

            if ( $merchant_id !== '' && $webhook_id !== '' ) {
                $webhook_res       = $gateway->webhook->get_merchant_webhook( $merchant_id, $webhook_id );
                $webhook_connected = $webhook_res->status === 'success' && ( $webhook_res->data->status ?? '' ) === 'active';
            }
        } catch ( \Exception $e ) {
            $webhook_connected = false;
            if ( isset( $this->c->logger ) ) {
                $this->c->logger->error( Constants::PLUGIN_TITLE . ' webhook status check failed: ' . $e->getMessage() );
            }
        }

        return new \WP_REST_Response([
            'merchant_id' => $merchant_id,
            'card_processors' => $card_processors,
            'ach_processors'  => $ach_processors,
            'fee_programs'    => $fee_programs,
            'fee_error'       => $fee_error,
            'connected'       => $connected,
            'webhook_connected' => $webhook_connected,
        ], 200);
    }

    private function get_fee_value_as_text($type, $val): string
    {
        if ( $type === 'percentage' ) {
            return number_format((float) $val / 1000, 3, '.', '') . '%';
        }

        return '$' . number_format((float) $val / 100, 2, '.', '');
    }

    public static function get_active_processor_id($payment_method){
        $processor_id = '';
        $card_settings = Settings::get_card_settings();
        if ( $payment_method === 'card' && ( $card_settings['active_processor'] ?? '' ) !== '' ) {
            $processor_id = $card_settings['active_processor'];
        }
        $ach_settings = Settings::get_ach_settings();
        if ( $payment_method === 'ach' && ( $ach_settings['active_processor'] ?? '' ) !== '' ) {
            $processor_id = $ach_settings['active_processor'];
        }
        return $processor_id;
    }

    private static function default_option( $default_processor ): array {
        $name = ! empty( $default_processor->name ) ? $default_processor->name : $default_processor->id;

        return [ 'label' => Constants::PLUGIN_TITLE . ' default (currently: ' . $name . ')', 'value' => '' ];
    }
}