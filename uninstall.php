<?php declare( strict_types=1 );

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require __DIR__ . '/autoload.php';

use FpPmGwWc\Constants;

( static function (): void {
    $options = [
        Constants::PLUGIN_ID . '_settings_general',
        Constants::PLUGIN_ID . '_settings_card',
        Constants::PLUGIN_ID . '_settings_ach',
        Constants::PLUGIN_ID . '_updating',
        Constants::DB_VERSION_KEY,
        Constants::CRON_SECRET_OPTION,
        Constants::WEBHOOK_SECRET_OPTION,
        'woocommerce_' . Constants::CARD_GATEWAY_ID . '_settings',
        'woocommerce_' . Constants::ACH_GATEWAY_ID . '_settings',
    ];

    $site_ids = is_multisite() ? get_sites( [ 'fields' => 'ids', 'number' => 0 ] ) : [ get_current_blog_id() ];

    foreach ( $site_ids as $site_id ) {
        if ( is_multisite() ) {
            switch_to_blog( (int) $site_id );
        }

        foreach ( $options as $option ) {
            delete_option( $option );
        }

        if ( is_multisite() ) {
            restore_current_blog();
        }
    }
} )();
