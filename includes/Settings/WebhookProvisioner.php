<?php declare(strict_types=1);

namespace FpPmGwWc\Settings;

defined( 'ABSPATH' ) || exit;

use FpPmGwWc\Constants;
use FpPmGwWc\Gateway\Webhook;
use PaymentGateway\Gateway;
use PaymentGateway\Types\Webhook\AvailableSubtypes;
use PaymentGateway\Types\Webhook\Request as WebhookRequest;
use PaymentGateway\Types\Webhook\TestRequest as WebhookTestRequest;

// Registers, tests and cleans up this site's Fluid Pay webhooks, per environment.
class WebhookProvisioner
{
    private const ENVIRONMENTS = [ 'production', 'sandbox' ];

    private $c;

    public function __construct( $c = null )
    {
        $this->c = $c;

        $general_option = Constants::PLUGIN_ID . '_settings_general';
        add_action( 'add_option_' . $general_option, [ $this, 'provision_after_save' ], 10, 2 );
        add_action( 'update_option_' . $general_option, [ $this, 'provision_after_save' ], 10, 2 );
        add_action( 'rest_api_init', [ $this, 'register_routes' ] );
    }

    public function register_routes(): void
    {
        foreach ( [ 'reset' => 'reset_webhooks', 'test' => 'test_webhooks' ] as $route => $method ) {
            register_rest_route( Constants::REST_NAMESPACE, '/webhook/' . $route, [
                'methods'             => \WP_REST_Server::CREATABLE,
                'callback'            => fn() => new \WP_REST_Response( $this->$method(), 200 ),
                'permission_callback' => fn() => current_user_can( Constants::ADMIN_CAPABILITY ),
            ] );
        }
    }

    // Both hooks pass the saved value last (add: $option, $value - update: $old_value, $value).
    public function provision_after_save( $_unused, $value ): void
    {
        if ( Settings::is_saving_internally() ) {
            return;
        }

        $raw    = is_string( $value ) ? $value : wp_json_encode( $value );
        $before = json_decode( (string) $raw, true );
        $after  = json_decode( (string) $this->ensure_webhooks( $raw ), true );

        if ( is_array( $before ) && is_array( $after ) && $before != $after ) {
            Settings::save_general_settings( $after );
        }
    }

    // Creates a webhook for every environment that has credentials but no webhook yet.
    public function ensure_webhooks( $value )
    {
        $data = json_decode( (string) $value, true );

        if ( Settings::is_saving_internally() || ! is_array( $data ) ) {
            return $value;
        }

        $data = Settings::preserve_webhook_fields( $data, Settings::get_general_settings() );

        foreach ( self::ENVIRONMENTS as $env ) {
            if ( empty( $data[ "{$env}_webhook" ] ) ) {
                $webhook = $this->resolve_webhook( $data[ "{$env}_api_key" ] ?? '', $data[ "{$env}_api_url" ] ?? '', '' );
                $data    = self::with_webhook( $data, $env, $webhook, false );
            }
        }

        return wp_json_encode( $data );
    }

    /** @return array{production: bool, sandbox: bool} whether each environment now has a webhook */
    public function reset_webhooks(): array
    {
        $data   = json_decode( (string) get_option( Constants::PLUGIN_ID . '_settings_general', '' ), true );
        $result = [ 'production' => false, 'sandbox' => false ];

        if ( ! is_array( $data ) ) {
            return $result;
        }

        foreach ( self::ENVIRONMENTS as $env ) {
            $webhook        = $this->resolve_webhook( $data[ "{$env}_api_key" ] ?? '', $data[ "{$env}_api_url" ] ?? '', $data[ "{$env}_webhook" ] ?? '' );
            $data           = self::with_webhook( $data, $env, $webhook, true );
            $result[ $env ] = $webhook['id'] !== '';
        }

        Settings::save_general_settings( $data );

        return $result;
    }

    /** @return array{production: ?bool, sandbox: ?bool} null where no webhook is registered */
    public function test_webhooks(): array
    {
        $general = Settings::get_general_settings();
        $result  = [ 'production' => null, 'sandbox' => null ];

        foreach ( self::ENVIRONMENTS as $env ) {
            if ( ! empty( $general[ "{$env}_webhook" ] ) ) {
                $result[ $env ] = $this->test_webhook( $general[ "{$env}_api_key" ] ?? '', $general[ "{$env}_api_url" ] ?? '', $general[ "{$env}_webhook" ] );
            }
        }

        return $result;
    }

    private static function with_webhook( array $data, string $env, array $webhook, bool $clear_when_missing ): array
    {
        if ( $webhook['id'] !== '' ) {
            $data[ "{$env}_webhook" ]           = $webhook['id'];
            $data[ "{$env}_webhook_signature" ] = $webhook['signature'];
        } elseif ( $clear_when_missing ) {
            unset( $data[ "{$env}_webhook" ], $data[ "{$env}_webhook_signature" ] );
        }

        return $data;
    }

    private function test_webhook( string $api_key, string $api_url, string $webhook_id ): bool
    {
        if ( $api_key === '' || $api_url === '' ) {
            return false;
        }

        try {
            $gateway     = new Gateway( $api_key, $api_url );
            $merchant_id = $gateway->user->merchant()->data->id ?? '';

            if ( $merchant_id === '' ) {
                return false;
            }

            $req             = new WebhookTestRequest();
            $req->webhook_id = $webhook_id;

            return $gateway->webhook->test_merchant_webhook( $merchant_id, $req )->status === 'success';
        } catch ( \Exception $e ) {
            $this->log_error( 'webhook test failed', $e );
            return false;
        }
    }

    /**
     * Updates the existing webhook in place, else (re)creates it, then removes this site's stale ones.
     *
     * @return array{id: string, signature: string}
     */
    private function resolve_webhook( string $api_key, string $api_url, string $existing_webhook_id ): array
    {
        $empty = [ 'id' => '', 'signature' => '' ];

        if ( $api_key === '' || $api_url === '' ) {
            return $empty;
        }

        try {
            $gateway     = new Gateway( $api_key, $api_url );
            $merchant_id = $gateway->user->merchant()->data->id ?? '';

            if ( $merchant_id === '' ) {
                return $empty;
            }

            $webhook = $this->update_webhook( $gateway, $merchant_id, $existing_webhook_id )
                ?? $this->create_webhook( $gateway, $merchant_id );

            if ( $webhook ) {
                $this->remove_other_webhooks( $gateway, $merchant_id, $webhook['id'] );
            }

            return $webhook ?? $empty;
        } catch ( \Exception $e ) {
            $this->log_error( 'webhook creation failed', $e );
            return $empty;
        }
    }

    private function update_webhook( Gateway $gateway, string $merchant_id, string $webhook_id ): ?array
    {
        if ( $webhook_id === '' ) {
            return null;
        }

        try {
            $res = $gateway->webhook->update_merchant_webhook( $merchant_id, $webhook_id, $this->build_webhook_request() );

            return $this->read_webhook( $gateway, $merchant_id, $webhook_id, $res->data->signature ?? '' );
        } catch ( \Exception $e ) {
            $this->log_error( 'webhook update failed, deleting and creating a new one instead', $e );
            $this->delete_webhook( $gateway, $merchant_id, $webhook_id );
            return null;
        }
    }

    private function create_webhook( Gateway $gateway, string $merchant_id ): ?array
    {
        $res        = $gateway->webhook->create_merchant_webhook( $merchant_id, $this->build_webhook_request() );
        $webhook_id = $res->data->id ?? '';

        return $webhook_id !== '' ? $this->read_webhook( $gateway, $merchant_id, $webhook_id, $res->data->signature ?? '' ) : null;
    }

    // The signature Fluid Pay signs with is the one a fresh read returns, not the create/update response's.
    private function read_webhook( Gateway $gateway, string $merchant_id, string $webhook_id, string $fallback_signature ): array
    {
        $signature = '';

        try {
            $signature = $gateway->webhook->get_merchant_webhook( $merchant_id, $webhook_id )->data->signature ?? '';
        } catch ( \Exception $e ) {
            $this->log_error( 'webhook verification failed', $e );
        }

        return [ 'id' => $webhook_id, 'signature' => $signature !== '' ? (string) $signature : $fallback_signature ];
    }

    // Only webhooks pointing at this site - other sites or integrations on the merchant keep theirs.
    private function remove_other_webhooks( Gateway $gateway, string $merchant_id, string $keep_webhook_id ): void
    {
        try {
            $all = $gateway->webhook->get_merchant_webhooks( $merchant_id );
        } catch ( \Exception $e ) {
            $this->log_error( 'webhook cleanup: failed to list webhooks', $e );
            return;
        }

        $own_endpoint = remove_query_arg( 'key', Webhook::get_callback_url() );

        foreach ( $all->data ?? [] as $webhook ) {
            $webhook_id = $webhook->id ?? '';

            if ( $webhook_id !== '' && $webhook_id !== $keep_webhook_id
                && remove_query_arg( 'key', (string) ( $webhook->url ?? '' ) ) === $own_endpoint
            ) {
                $this->delete_webhook( $gateway, $merchant_id, $webhook_id );
            }
        }
    }

    private function delete_webhook( Gateway $gateway, string $merchant_id, string $webhook_id ): void
    {
        try {
            $gateway->webhook->delete_merchant_webhook( $merchant_id, $webhook_id );
        } catch ( \Exception $e ) {
            $this->log_error( "webhook deletion failed for {$webhook_id}", $e );
        }
    }

    private function build_webhook_request(): WebhookRequest
    {
        $subtypes                                                     = new AvailableSubtypes();
        $subtypes->transaction_create                                 = true;
        $subtypes->transaction_update                                 = true;
        $subtypes->transaction_void                                   = true;
        $subtypes->transaction_capture                                = false;
        $subtypes->transaction_settlement                             = true;
        $subtypes->transaction_automatic_account_updater_vault_update = false;
        $subtypes->transaction_automatic_account_updater_vault_iw     = false;
        $subtypes->settlement_batch                                   = false;

        $req                     = new WebhookRequest();
        $req->type               = 'transaction';
        $req->url                = Webhook::get_callback_url();
        $req->limit_per_second   = 10;
        $req->status             = 'active';
        $req->available_subtypes = $subtypes;

        return $req;
    }

    private function log_error( string $message, \Exception $e ): void
    {
        if ( isset( $this->c->logger ) ) {
            $this->c->logger->error( Constants::PLUGIN_TITLE . " {$message}: " . $e->getMessage() );
        }
    }
}
