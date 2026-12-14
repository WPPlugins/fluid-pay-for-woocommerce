<?php declare( strict_types=1 );

namespace FpPmGwWc\PaymentMethod;

defined( 'ABSPATH' ) || exit;

use FpPmGwWc\Constants;
use FpPmGwWc\Container;

final class Card extends AbstractPaymentMethod {

    private const LOGO = 'assets/images/logo.svg';

    public function __construct( Container $c ) {
        parent::__construct( $c, __( 'Credit / Debit Card', 'fluid-pay-for-woocommerce' ) );

        if ( file_exists( plugin_dir_path( FPPMGWWC_PLUGIN_FILE ) . self::LOGO ) ) {
            $this->icon = plugins_url( self::LOGO, FPPMGWWC_PLUGIN_FILE );
        }
    }

    public function get_icon() {
        return '';
    }

    public function get_method_id(): string {
        return Constants::CARD_GATEWAY_ID;
    }

    public function get_transaction_type(): string {
        return 'card';
    }

    // The settings page is the React admin app, mounted here.
    public function admin_options(): void {
        printf( '<div id="%s"></div>', esc_attr( Constants::ADMIN_SETTINGS_ROOT_ID ) );
    }
}
