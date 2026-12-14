<?php
namespace FpPmGwWc;

defined( 'ABSPATH' ) || exit;

class Constants
{
    public const PLUGIN_TITLE = 'Fluid Pay';
    public const PLUGIN_ID = 'fppmgwwc';
    public const PLUGIN_SLUG = 'fppmgwwc';
    public const PLUGIN_VERSION = '1.0.0';
    public const ADMIN_CAPABILITY = 'manage_woocommerce';
    public const DB_VERSION_KEY = Constants::PLUGIN_ID.'_db_version';
    public const  REST_NAMESPACE = Constants::PLUGIN_SLUG.'/v1';
    public const  ADMIN_SETTINGS_ROOT_ID = Constants::PLUGIN_SLUG.'-settings-root';

    public const  CARD_GATEWAY_ID = Constants::PLUGIN_ID.'_card';
    public const  ACH_GATEWAY_ID  = Constants::PLUGIN_ID.'_ach';
    public const  PRODUCTION_HOST         = 'https://app.fluidpay.com';
    public const  SANDBOX_HOST            = 'https://sandbox.fluidpay.com';
    // Unknown, pending payment, approved pending customer approval, partial approval.
    public const  REVIEW_RESPONSE_CODES   = [ 0, 99, 101, 110 ];
    public const  TOKENIZER_SCRIPT_HANDLE = Constants::PLUGIN_ID.'_tokenizer_js';
    public const  SESSION_TRACKER_SCRIPT_HANDLE = Constants::PLUGIN_ID.'_session_tracker_js';
    public const  FINGERPRINT_SCRIPT_HANDLE = Constants::PLUGIN_ID.'_device_fingerprint_js';
    public const  FINGERPRINT_FIELD = Constants::PLUGIN_ID.'_device_fingerprint';
    public const  CC_BIN_FIELD = Constants::PLUGIN_ID.'_cc_bin_field';
    public const  BLOCKS_SCRIPT_HANDLE    = Constants::PLUGIN_ID.'_blocks_js';
    public const  CLASSIC_SCRIPT_HANDLE   = Constants::PLUGIN_ID.'_classic_js';
    public const  ADMIN_SCRIPT_HANDLE     = Constants::PLUGIN_SLUG.'-admin-js';
    public const  ADMIN_STYLE_HANDLE      = Constants::PLUGIN_SLUG.'-admin-css';
    public const  PAYMENT_TOKEN_ID = Constants::PLUGIN_ID.'_token';
    public const  CRON_SECRET_OPTION     = Constants::PLUGIN_ID.'_cron_secret';
    public const  WEBHOOK_SECRET_OPTION  = Constants::PLUGIN_ID.'_webhook_secret';
    public const  ENVIRONMENT_META = '_'.Constants::PLUGIN_ID.'_environment';
    public const  MERCHANT_META = '_'.Constants::PLUGIN_ID.'_merchant_id';
    public const  PARTIAL_APPROVAL_META = '_'.Constants::PLUGIN_ID.'_partial_approval';
    public const  BIN_META = '_'.Constants::PLUGIN_ID.'_bin';
    public const  REFUND_ID_META = '_'.Constants::PLUGIN_ID.'_refund_id';
    public const  FEE_ITEM_META = '_'.Constants::PLUGIN_ID.'_fee';
    public const  CC_BIN_SESSION = Constants::PLUGIN_ID.'_cc_bin';
    public const  PAYMENT_METHOD_SESSION = Constants::PLUGIN_ID.'_payment_method';
    public const PAYMENT_SUPPORTS = array(
        'products',
        'default_credit_card_form',
        'refunds',
        'tokenization',
        'subscriptions',
        'subscription_cancellation',
        'subscription_payment_method_change',
        'subscription_payment_method_change_customer',
        'multiple_subscriptions',
        'subscription_amount_changes',
        'subscription_date_changes',
        'default_store_api',
        'subscription_suspension',
        'subscription_reactivation',
    );
}
