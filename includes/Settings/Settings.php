<?php declare(strict_types=1);

namespace FpPmGwWc\Settings;

defined( 'ABSPATH' ) || exit;

use FpPmGwWc\Constants;

class Settings
{
    private const GENERAL_OPTION     = Constants::PLUGIN_ID . '_settings_general';
    private const CARD_OPTION        = Constants::PLUGIN_ID . '_settings_card';
    private const ACH_OPTION         = Constants::PLUGIN_ID . '_settings_ach';
    private const OPTIONS            = [ self::GENERAL_OPTION, self::CARD_OPTION, self::ACH_OPTION ];
    private const GENERAL_YES_NO     = [ 'enabled', 'sandbox_mode', 'debug_log', 'fee_calculation_with_shipping' ];
    private const GENERAL_URLS       = [ 'sandbox_api_url', 'production_api_url' ];
    private const GENERAL_TEXT       = [
        'sandbox_public_key', 'production_public_key',
        'sandbox_merchant_id', 'production_merchant_id',
        'production_webhook', 'sandbox_webhook',
    ];
    private const GENERAL_FINGERPRINT = [
        'sandbox_fingerprint_public_key', 'production_fingerprint_public_key',
    ];
    private const GENERAL_API_KEYS   = [ 'sandbox_api_key', 'production_api_key' ];
    private const GENERAL_SIGNATURES = [ 'production_webhook_signature', 'sandbox_webhook_signature' ];
    private const WEBHOOK_FIELDS     = [ 'production_webhook', 'production_webhook_signature', 'sandbox_webhook', 'sandbox_webhook_signature' ];
    private const METHOD_YES_NO      = [ 'enabled', 'enable_saving_methods' ];
    private const METHOD_TEXT        = [ 'title', 'description', 'active_processor' ];

    private static bool $saving_internally = false;

    public function __construct()
    {
        add_action( 'init', [ $this, 'register_custom_settings' ] );
        add_action( 'rest_api_init', [ $this, 'register_routes' ] );
    }

    public function register_custom_settings(): void
    {
        register_setting( 'options', self::GENERAL_OPTION, [
            'type'              => 'string',
            'default'           => '',
            'sanitize_callback' => [ $this, 'sanitize_general_settings' ],
        ] );

        register_setting( 'options', self::CARD_OPTION, [
            'type'              => 'string',
            'default'           => '',
            'sanitize_callback' => [ $this, 'sanitize_card_settings' ],
        ] );

        register_setting( 'options', self::ACH_OPTION, [
            'type'              => 'string',
            'default'           => '',
            'sanitize_callback' => [ $this, 'sanitize_ach_settings' ],
        ] );
    }

    public function register_routes(): void
    {
        register_rest_route( Constants::REST_NAMESPACE, '/settings', [
            [
                'methods'             => \WP_REST_Server::READABLE,
                'callback'            => [ $this, 'get_settings' ],
                'permission_callback' => [ $this, 'can_manage' ],
            ],
            [
                'methods'             => \WP_REST_Server::EDITABLE,
                'callback'            => [ $this, 'update_settings' ],
                'permission_callback' => [ $this, 'can_manage' ],
                'args'                => array_fill_keys( self::OPTIONS, [ 'type' => 'string' ] ),
            ],
        ] );
    }

    public function can_manage(): bool
    {
        return current_user_can( Constants::ADMIN_CAPABILITY );
    }

    public function get_settings(): \WP_REST_Response
    {
        return new \WP_REST_Response( [
            self::GENERAL_OPTION => self::redacted_general_settings(),
            self::CARD_OPTION    => (string) get_option( self::CARD_OPTION, '' ),
            self::ACH_OPTION     => (string) get_option( self::ACH_OPTION, '' ),
        ], 200 );
    }

    public function update_settings( \WP_REST_Request $request ): \WP_REST_Response
    {
        foreach ( self::OPTIONS as $option ) {
            if ( is_string( $request->get_param( $option ) ) ) {
                update_option( $option, $request->get_param( $option ) );
            }
        }

        return $this->get_settings();
    }

    private static function redacted_general_settings(): string
    {
        $data = self::get_general_settings();
        if ( ! $data ) {
            return (string) get_option( self::GENERAL_OPTION, '' );
        }

        $data = array_diff_key( $data, array_flip( self::GENERAL_SIGNATURES ) );
        foreach ( self::GENERAL_API_KEYS as $key ) {
            if ( ! empty( $data[ $key ] ) ) {
                $data[ $key ] = self::mask_secret( (string) $data[ $key ] );
            }
        }

        return wp_json_encode( $data );
    }

    // Saves without sanitizing or re-provisioning webhooks - for values the plugin itself built.
    public static function save_general_settings( array $data ): void
    {
        self::$saving_internally = true;
        update_option( self::GENERAL_OPTION, wp_json_encode( $data ) );
        self::$saving_internally = false;
    }

    public static function is_saving_internally(): bool
    {
        return self::$saving_internally;
    }

    public function sanitize_general_settings( $value ) {
        if ( self::$saving_internally ) {
            return $value;
        }

        $existing = self::get_general_settings();
        $data     = json_decode( (string) $value, true );

        if ( ! is_array( $data ) ) {
            return wp_json_encode( $existing );
        }

        $out = self::pick( $data, self::GENERAL_YES_NO, self::yes_no( ... ) )
            + self::pick( $data, self::GENERAL_URLS, fn( $v ) => esc_url_raw( (string) $v ) )
            + self::pick( $data, self::GENERAL_TEXT, self::text( ... ) )
            + self::pick( $data, self::GENERAL_FINGERPRINT, self::textarea( ... ) );

        // An empty or still-masked secret keeps the stored one.
        foreach ( array_merge( self::GENERAL_API_KEYS, self::GENERAL_SIGNATURES ) as $key ) {
            $incoming = (string) ( $data[ $key ] ?? '' );
            $stored   = (string) ( $existing[ $key ] ?? '' );

            if ( $stored !== '' && ( $incoming === '' || $incoming === self::mask_secret( $stored ) ) ) {
                $out[ $key ] = $stored;
            } elseif ( $incoming !== '' ) {
                $out[ $key ] = sanitize_text_field( $incoming );
            }
        }

        return wp_json_encode( self::preserve_webhook_fields( $out, $existing ) );
    }

    public function sanitize_card_settings( $value ) {
        return $this->sanitize_method_settings( $value, [ 'sale', 'authorize' ], '_settings_card' );
    }

    public function sanitize_ach_settings( $value ) {
        return $this->sanitize_method_settings( $value, [ 'sale' ], '_settings_ach' );
    }

    private function sanitize_method_settings( $value, array $allowed_types, string $suffix ): string {
        $data = json_decode( (string) $value, true );

        if ( ! is_array( $data ) ) {
            return wp_json_encode( self::decode_option( $suffix ) );
        }

        $out = self::pick( $data, self::METHOD_YES_NO, self::yes_no( ... ) )
            + self::pick( $data, self::METHOD_TEXT, self::text( ... ) );

        if ( array_key_exists( 'transaction_type', $data ) ) {
            $type = self::text( $data['transaction_type'] );
            $out['transaction_type'] = in_array( $type, $allowed_types, true ) ? $type : $allowed_types[0];
        }

        return wp_json_encode( $out );
    }

    public static function preserve_webhook_fields( array $data, array $existing ): array {
        foreach ( self::WEBHOOK_FIELDS as $key ) {
            if ( empty( $data[ $key ] ) && ! empty( $existing[ $key ] ) ) {
                $data[ $key ] = $existing[ $key ];
            }
        }

        return $data;
    }

    private static function pick( array $data, array $keys, callable $sanitizer ): array {
        return array_map( $sanitizer, array_intersect_key( $data, array_flip( $keys ) ) );
    }

    private static function yes_no( $value ): string {
        return $value === 'yes' ? 'yes' : 'no';
    }

    private static function text( $value ): string {
        return sanitize_text_field( (string) $value );
    }

    private static function textarea( $value ): string {
        return sanitize_textarea_field( (string) $value );
    }

    public static function mask_secret( string $secret ): string {
        $len = strlen( $secret );
        if ( $len <= 4 ) {
            return str_repeat( '•', $len );
        }

        return str_repeat( '•', max( 8, $len - 4 ) ) . substr( $secret, -4 );
    }

    private static function decode_option( string $suffix ): array {
        $data = json_decode( (string) get_option( Constants::PLUGIN_ID . $suffix, '' ), true );

        return is_array( $data ) ? $data : [];
    }

    // Through update_option(), so the sanitize callback and webhook provisioning still run.
    public static function merge_settings( string $suffix, array $changes ): void {
        update_option( Constants::PLUGIN_ID . $suffix, wp_json_encode( array_merge( self::decode_option( $suffix ), $changes ) ) );
    }

    public static function get_general_settings(): array {
        return self::decode_option( '_settings_general' );
    }

    public static function get_card_settings(): array {
        return self::decode_option( '_settings_card' );
    }

    public static function get_ach_settings(): array {
        return self::decode_option( '_settings_ach' );
    }

    public static function get_environment(): string {
        return ( self::get_general_settings()['sandbox_mode'] ?? '' ) === 'yes' ? 'sandbox' : 'production';
    }

    public static function environment_for( ?string $sandbox_mode ): string {
        if ( $sandbox_mode === null ) {
            return self::get_environment();
        }

        return $sandbox_mode === 'yes' ? 'sandbox' : 'production';
    }

    public static function get_merchant_id( ?string $environment = null ): string {
        if ( $environment !== 'sandbox' && $environment !== 'production' ) {
            $environment = self::get_environment();
        }

        return (string) ( self::get_general_settings()[ "{$environment}_merchant_id" ] ?? '' );
    }

    public static function remember_merchant_id( string $environment, string $merchant_id ): void {
        $general = self::get_general_settings();

        if ( $merchant_id === '' || ( $general[ "{$environment}_merchant_id" ] ?? '' ) === $merchant_id ) {
            return;
        }

        $general[ "{$environment}_merchant_id" ] = $merchant_id;
        self::save_general_settings( $general );
    }

    /** @param array<int, array{label: string, value: string}> $options */
    public static function remember_active_processor( string $method, array $options ): void {
        $values   = array_column( $options, 'value' );
        $settings = self::decode_option( "_settings_{$method}" );

        if ( ! $values || in_array( $settings['active_processor'] ?? '', $values, true ) ) {
            return;
        }

        $settings['active_processor'] = $values[0];
        update_option( Constants::PLUGIN_ID . "_settings_{$method}", wp_json_encode( $settings ) );
    }

    public static function token_matches_current_account( \WC_Payment_Token $token ): bool {
        return self::token_matches_account( $token, self::get_environment() );
    }

    public static function token_matches_account( \WC_Payment_Token $token, string $environment ): bool {
        $merchant_id = self::get_merchant_id( $environment );

        return $merchant_id !== ''
            && $token->get_meta( Constants::ENVIRONMENT_META ) === $environment
            && $token->get_meta( Constants::MERCHANT_META ) === $merchant_id;
    }

    public static function get_order_environment( \WC_Order $order ): string {
        $environment = $order->get_meta( Constants::ENVIRONMENT_META );

        return $environment === 'sandbox' || $environment === 'production' ? $environment : '';
    }

    /** @return array{environment: string, api_url: string, api_key: string, public_key: string} */
    public static function get_active_credentials( ?string $environment = null ): array {
        if ( $environment !== 'sandbox' && $environment !== 'production' ) {
            $environment = self::get_environment();
        }

        $general = self::get_general_settings();

        return [
            'environment' => $environment,
            'api_url'     => (string) ( $general[ "{$environment}_api_url" ] ?? '' ),
            'api_key'     => (string) ( $general[ "{$environment}_api_key" ] ?? '' ),
            'public_key'  => (string) ( $general[ "{$environment}_public_key" ] ?? '' ),
        ];
    }

    // Host of the configured API URL, else Fluid Pay's default for the environment.
    public static function get_tokenizer_base_url( ?string $environment = null ): string {
        $creds = self::get_active_credentials( $environment );
        $parts = $creds['api_url'] !== '' ? wp_parse_url( $creds['api_url'] ) : false;

        if ( is_array( $parts ) && ! empty( $parts['scheme'] ) && ! empty( $parts['host'] ) ) {
            return $parts['scheme'] . '://' . $parts['host'] . ( isset( $parts['port'] ) ? ':' . $parts['port'] : '' );
        }

        return $creds['environment'] === 'sandbox' ? Constants::SANDBOX_HOST : Constants::PRODUCTION_HOST;
    }

    public static function get_tokenizer_script_url(): string {
        return self::get_tokenizer_base_url() . '/tokenizer/tokenizer.js';
    }

    // SessionTracker is hosted with the tokenizer. The plugin keeps the readable checkout script.
    public static function get_session_tracker_script_url(): string {
        return self::get_tokenizer_base_url() . '/dfp.js';
    }

    public static function register_tokenizer_script(): void {
        // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Fluid Pay serves the tokenizer, an added ?ver would only bust its cache.
        wp_register_script( Constants::TOKENIZER_SCRIPT_HANDLE, self::get_tokenizer_script_url(), [], null, true );
    }

    public static function get_fingerprint_public_key( ?string $environment = null ): string {
        if ( $environment !== 'sandbox' && $environment !== 'production' ) {
            $environment = self::get_environment();
        }

        return (string) ( self::get_general_settings()[ "{$environment}_fingerprint_public_key" ] ?? '' );
    }

    // Hosted SessionTracker, then the checkout script that sends its payload with the payment.
    public static function register_fingerprint_scripts(): void {
        $base = plugin_dir_url( FPPMGWWC_PLUGIN_FILE ) . 'assets/js/';

        wp_register_script(
            Constants::SESSION_TRACKER_SCRIPT_HANDLE,
            self::get_session_tracker_script_url(),
            [],
            null, // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- served by Fluid Pay, like the tokenizer.
            true
        );
        wp_register_script(
            Constants::FINGERPRINT_SCRIPT_HANDLE,
            $base . 'fingerprint.js',
            [ Constants::SESSION_TRACKER_SCRIPT_HANDLE ],
            Constants::PLUGIN_VERSION,
            true
        );
        wp_localize_script(
            Constants::FINGERPRINT_SCRIPT_HANDLE,
            'fppmgwwcFingerprintData',
            [
                'encryption_public_key'    => self::get_fingerprint_public_key(),
                'device_fingerprint_field' => Constants::FINGERPRINT_FIELD,
            ]
        );
    }

    public static function with_fingerprint_script( array $dependencies ): array {
        if ( self::get_fingerprint_public_key() === '' ) {
            return $dependencies;
        }

        self::register_fingerprint_scripts();

        if ( ! in_array( Constants::FINGERPRINT_SCRIPT_HANDLE, $dependencies, true ) ) {
            $dependencies[] = Constants::FINGERPRINT_SCRIPT_HANDLE;
        }

        return $dependencies;
    }

    public static function is_fee_calculation_with_shipping(): bool {
        return ( self::get_general_settings()['fee_calculation_with_shipping'] ?? '' ) === 'yes';
    }

    public static function environment_to_sandbox_mode_flag( string $environment ): string {
        return $environment === 'sandbox' ? 'yes' : 'no';
    }

    public static function is_save_payment_method_enabled( string $payment_method ): bool {
        return ( self::get_method_settings( $payment_method )['enable_saving_methods'] ?? '' ) === 'yes';
    }

    public static function get_transaction_type_for_payment_method( $payment_method ): string {
        return (string) ( self::get_method_settings( (string) $payment_method )['transaction_type'] ?? '' );
    }

    private static function get_method_settings( string $payment_method ): array {
        return $payment_method === 'ach' ? self::get_ach_settings() : self::get_card_settings();
    }
}
