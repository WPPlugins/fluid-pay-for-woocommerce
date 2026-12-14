<?php declare( strict_types=1 );

namespace FpPmGwWc\PaymentMethod;

defined( 'ABSPATH' ) || exit;

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;
use FpPmGwWc\Constants;
use FpPmGwWc\Settings\Settings;

abstract class AbstractBlocksMethod extends AbstractPaymentMethodType {
    protected $settings = [];

    abstract protected function load_settings(): array;

    public function initialize() {
        $this->settings = $this->load_settings();
    }

    public function is_active(): bool {
        $general = Settings::get_general_settings();

        return ( $general['enabled'] ?? '' ) === 'yes'
            && ( $this->settings['enabled'] ?? '' ) === 'yes';
    }

    public function get_payment_method_script_handles() {
        // dirname(__DIR__) = includes/; plugin_dir_* then resolve to the plugin root.
        $includes_dir     = dirname( __DIR__ );
        $plugin_root_path = plugin_dir_path( $includes_dir );
        $plugin_root_url  = plugin_dir_url( $includes_dir );
        $asset_file       = $plugin_root_path . 'build/checkout_blocks.asset.php';
        $assets           = file_exists( $asset_file )
            ? require $asset_file
            : [ 'dependencies' => [], 'version' => '1.0.0' ];

        Settings::register_tokenizer_script();

        $dependencies = Settings::with_fingerprint_script( $assets['dependencies'] );
        if ( ! in_array( Constants::TOKENIZER_SCRIPT_HANDLE, $dependencies, true ) ) {
            $dependencies[] = Constants::TOKENIZER_SCRIPT_HANDLE;
        }

        wp_register_script(
            Constants::BLOCKS_SCRIPT_HANDLE,
            $plugin_root_url . 'build/checkout_blocks.js',
            $dependencies,
            $assets['version'],
            true
        );

        return [ Constants::BLOCKS_SCRIPT_HANDLE ];
    }

    public function get_payment_method_data() {
        $creds = Settings::get_active_credentials();

        return [
            'title'                       => $this->settings['title'] ?: '',
            'description'                 => $this->settings['description'] ?: '',
            'supports'                    => Constants::PAYMENT_SUPPORTS,
            'sandbox_mode'                => Settings::environment_to_sandbox_mode_flag( $creds['environment'] ),
            'public_key'                  => $creds['public_key'],
            'tokenizer_url'               => Settings::get_tokenizer_base_url( $creds['environment'] ),
            'save_payment_method_enabled' => ( $this->settings['enable_saving_methods'] ?? '' ) === 'yes',
        ];
    }
}
