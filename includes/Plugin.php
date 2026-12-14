<?php declare( strict_types=1 );

namespace FpPmGwWc;

defined( 'ABSPATH' ) || exit;

use Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry;
use FpPmGwWc\AmountCalculation\AmountCalculation;
use FpPmGwWc\AmountCalculation\OrderFees;
use FpPmGwWc\Gateway\Webhook;
use FpPmGwWc\Logger\Logger;
use FpPmGwWc\PaymentMethod\Card;
use FpPmGwWc\PaymentMethod\ACH;
use FpPmGwWc\PaymentMethod\Card_Blocks;
use FpPmGwWc\PaymentMethod\ACH_Blocks;
use FpPmGwWc\Settings\Processors;
use FpPmGwWc\Settings\Settings;
use FpPmGwWc\Settings\Support;
use FpPmGwWc\Settings\WebhookProvisioner;
use FpPmGwWc\Subscription\SubscriptionRenewal;

class Plugin {
    private const NATIVE_CARD_OPTION = 'woocommerce_' . Constants::CARD_GATEWAY_ID . '_settings';

    private static bool $syncing_enabled_state = false;

    private Container $c;

    public function __construct( Container $c ) {
        $this->c = $c;
    }

    public function init(): void {
        add_action( 'plugins_loaded', array( $this, 'hooks' ) );
    }

    public function hooks(): void {
        $this->c->logger = new Logger();
        $this->c->logger->set_debug( ( Settings::get_general_settings()['debug_log'] ?? '' ) === 'yes' );

        add_filter( 'woocommerce_payment_gateways', array( $this, 'add_gateways_show_once' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );
        add_action( 'admin_init', array( $this, 'run_pending_updates' ) );
        if ( did_action( 'woocommerce_blocks_loaded' ) ) {
            $this->register_blocks_integration();
        } else {
            add_action( 'woocommerce_blocks_loaded', array( $this, 'register_blocks_integration' ) );
        }
        add_filter( 'woocommerce_get_customer_payment_tokens', array( $this, 'filter_saved_payment_tokens_by_account' ), 10, 3 );
        add_action( 'woocommerce_admin_order_data_after_order_details', array( $this, 'render_payment_account_details' ), 20 );
        add_filter( 'woocommerce_subscription_payment_method_to_display', array( $this, 'add_token_to_subscription_payment_method' ), 10, 2 );
        add_filter( 'woocommerce_payment_methods_list_item', array( $this, 'add_bin_to_saved_payment_method_item' ), 20, 2 );

        foreach ( [ 'add_option_', 'update_option_' ] as $hook ) {
            add_action( $hook . self::NATIVE_CARD_OPTION, array( $this, 'sync_native_enabled_toggle' ), 10, 2 );
            add_action( $hook . Constants::PLUGIN_ID . '_settings_general', array( $this, 'sync_general_enabled_to_native' ), 10, 2 );
        }

        new Processors( $this->c );
        new Settings();
        new WebhookProvisioner( $this->c );
        new Support( $this->c );
        new Webhook( $this->c );
        new AmountCalculation( $this->c );
        new OrderFees( $this->c );

        if ( function_exists( 'wcs_get_subscriptions_for_renewal_order' ) ) {
            new SubscriptionRenewal( $this->c );
        }
    }

    public function add_gateways_show_once( array $methods ): array {
        $methods[] = new Card( $this->c );

        $request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
        $is_store_api = defined( 'REST_REQUEST' ) && REST_REQUEST && strpos( $request_uri, 'wc/store' ) !== false;
        $is_react_admin_api = defined( 'REST_REQUEST' ) && REST_REQUEST && ( strpos( $request_uri, 'wc-admin' ) !== false || strpos( $request_uri, 'wc/v3' ) !== false );
        $is_classic_admin = is_admin() && ! defined( 'DOING_AJAX' );

        if ( $is_react_admin_api || $is_classic_admin ) {
            return $methods;
        }

        $methods[] = new ACH( $this->c );

        return $methods;
    }

    public function run_pending_updates(): void {
        if ( wp_doing_ajax() || ! current_user_can( Constants::ADMIN_CAPABILITY ) ) {
            return;
        }

        ( new Install( $this->c ) )->run_updates();
    }

    public function register_blocks_integration(): void {
        if ( ! class_exists( '\Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry' ) ) {
            return;
        }
        add_action( 'woocommerce_blocks_payment_method_type_registration', function( PaymentMethodRegistry $registry ) {
            $registry->register( new Card_Blocks() );
            $registry->register( new ACH_Blocks() );
        } );
    }

    public function enqueue_admin_scripts( string $hook ): void {
        global $current_tab, $current_section;

        if ( $hook !== 'woocommerce_page_wc-settings' || $current_tab !== 'checkout' || $current_section !== Constants::CARD_GATEWAY_ID ) {
            return;
        }
        $plugin_root_path = dirname( plugin_dir_path( __FILE__ ) ) . '/';
        $plugin_root_url  = dirname( plugins_url( '', __FILE__ ) ) . '/';
        $asset_file = $plugin_root_path . 'build/admin.asset.php';
        $assets     = file_exists( $asset_file ) ? require $asset_file : [ 'dependencies' => [], 'version' => '1.0.0' ];

        wp_enqueue_style( 'wp-components' );
        wp_enqueue_script( Constants::ADMIN_SCRIPT_HANDLE, $plugin_root_url . 'build/admin.js', $assets['dependencies'], $assets['version'], true );

        $style_file = $plugin_root_path . 'build/admin.css';
        if ( file_exists( $style_file ) ) {
            wp_enqueue_style( Constants::ADMIN_STYLE_HANDLE, $plugin_root_url . 'build/admin.css', [], $assets['version'] );
            wp_style_add_data( Constants::ADMIN_STYLE_HANDLE, 'rtl', 'replace' );
        }

        wp_localize_script( Constants::ADMIN_SCRIPT_HANDLE, 'fppmgwwcAdminData', [
            'plugin_id'         => Constants::PLUGIN_ID,
            'plugin_title'      => Constants::PLUGIN_TITLE,
            'plugin_url'        => $plugin_root_url,
            'root_id'           => Constants::ADMIN_SETTINGS_ROOT_ID,
            'payments_list_url' => admin_url( 'admin.php?page=wc-settings&tab=checkout' ),
        ]);
    }

    /**
     * @param \WC_Payment_Token[] $tokens
     * @param int                 $customer_id
     * @param string              $gateway_id
     *
     * @return \WC_Payment_Token[]
     */
    public function filter_saved_payment_tokens_by_account( array $tokens, $customer_id, $gateway_id ): array {
        $our_gateway_ids     = [ Constants::CARD_GATEWAY_ID, Constants::ACH_GATEWAY_ID ];
        $current_environment = Settings::get_environment();
        $current_merchant_id = Settings::get_merchant_id();

        $filtered = array_filter( $tokens, function ( \WC_Payment_Token $token ) use ( $our_gateway_ids, $current_environment, $current_merchant_id, $customer_id ) {
            if ( ! in_array( $token->get_gateway_id(), $our_gateway_ids, true ) ) {
                return true;
            }

            $matches = Settings::token_matches_current_account( $token );

            if ( ! $matches && isset( $this->c->logger ) ) {
                $this->c->logger->info( sprintf(
                    'Hiding saved token %d (gateway %s) for customer %s: stored environment "%s" / merchant "%s" does not match the gateway\'s current environment "%s" / merchant "%s".',
                    $token->get_id(),
                    $token->get_gateway_id(),
                    $customer_id,
                    $token->get_meta( Constants::ENVIRONMENT_META ),
                    $token->get_meta( Constants::MERCHANT_META ),
                    $current_environment,
                    $current_merchant_id
                ) );
            }

            return $matches;
        } );

        return array_values( $filtered );
    }

    public function render_payment_account_details( $order ): void {
        if ( ! $order instanceof \WC_Order ) {
            return;
        }

        $environment = Settings::get_order_environment( $order );
        if ( $environment === '' ) {
            return;
        }

        $merchant_id = (string) $order->get_meta( Constants::MERCHANT_META );

        $fields = [
            /* translators: %s: payment gateway name */
            sprintf( __( '%s environment:', 'fluid-pay-for-woocommerce' ), Constants::PLUGIN_TITLE ) => ucfirst( $environment ),
            /* translators: %s: payment gateway name */
            sprintf( __( '%s merchant ID:', 'fluid-pay-for-woocommerce' ), Constants::PLUGIN_TITLE ) => $merchant_id !== '' ? $merchant_id : '-',
        ];

        foreach ( $fields as $label => $value ) {
            echo '<p class="form-field form-field-wide"><label>' . esc_html( $label ) . '</label>' . esc_html( $value ) . '</p>';
        }
    }

    public function add_token_to_subscription_payment_method( $label, $subscription ) {
        if ( ! $subscription instanceof \WC_Order
            || ! in_array( $subscription->get_payment_method(), [ Constants::CARD_GATEWAY_ID, Constants::ACH_GATEWAY_ID ], true )
        ) {
            return $label;
        }

        $token_ids = $subscription->get_payment_tokens();
        $token     = $token_ids ? \WC_Payment_Tokens::get( end( $token_ids ) ) : null;

        if ( ! $token
            || $token->get_gateway_id() !== $subscription->get_payment_method()
            || ! Settings::token_matches_account( $token, Settings::get_order_environment( $subscription ) ?: Settings::get_environment() )
        ) {
            return $label;
        }

        return $label . ' - ' . $token->get_display_name();
    }

    public function add_bin_to_saved_payment_method_item( array $item, \WC_Payment_Token $token ): array {
        if ( $token->get_gateway_id() !== Constants::CARD_GATEWAY_ID ) {
            return $item;
        }

        $bin = $token->get_meta( Constants::BIN_META );

        if ( $bin !== '' ) {
            $item['method']['bin'] = $bin;
        }

        return $item;
    }

    // Both option hooks pass the saved value last (add: $option, $value - update: $old_value, $value).
    public function sync_native_enabled_toggle( $_unused, $value ): void {
        if ( self::$syncing_enabled_state || ! is_array( $value ) || ! isset( $value['enabled'] ) ) {
            return;
        }

        $enabled = $value['enabled'] === 'yes' ? 'yes' : 'no';

        self::$syncing_enabled_state = true;

        Settings::merge_settings( '_settings_general', [ 'enabled' => $enabled ] );

        if ( $enabled === 'yes' ) {
            Settings::merge_settings( '_settings_card', [ 'enabled' => 'yes' ] );
        }

        self::$syncing_enabled_state = false;
    }

    public function sync_general_enabled_to_native( $_unused, $value ): void {
        $data = is_array( $value ) ? $value : json_decode( (string) $value, true );

        if ( self::$syncing_enabled_state || ! is_array( $data ) || ! isset( $data['enabled'] ) ) {
            return;
        }

        $enabled = $data['enabled'] === 'yes' ? 'yes' : 'no';
        $native  = get_option( self::NATIVE_CARD_OPTION, [] );
        $native  = is_array( $native ) ? $native : [];

        if ( ( $native['enabled'] ?? null ) === $enabled ) {
            return;
        }

        self::$syncing_enabled_state = true;
        $native['enabled']           = $enabled;
        update_option( self::NATIVE_CARD_OPTION, $native );
        self::$syncing_enabled_state = false;
    }
}
