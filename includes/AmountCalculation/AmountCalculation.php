<?php declare(strict_types=1);

namespace FpPmGwWc\AmountCalculation;

defined( 'ABSPATH' ) || exit;

use FpPmGwWc\Constants;
use FpPmGwWc\Gateway\Calculate;
use FpPmGwWc\Helper\Formatter;
use FpPmGwWc\Settings\Processors;
use FpPmGwWc\Settings\Settings;
use PaymentGateway\Types\Calculate\Request;
use PaymentGateway\Types\Calculate\Response;
use PaymentGateway\Types\Calculate\TypedValue;

class AmountCalculation
{
    private const GATEWAY_PAYMENT_METHODS = [
        Constants::CARD_GATEWAY_ID => 'card',
        Constants::ACH_GATEWAY_ID  => 'ach',
    ];

    private $c;

    public function __construct($c)
    {
        $this->c = $c;

        if (did_action('woocommerce_blocks_loaded')) {
            $this->register_store_api_extension();
        } else {
            add_action('woocommerce_blocks_loaded', [$this, 'register_store_api_extension']);
        }

        add_action('woocommerce_cart_calculate_fees', [$this, 'add_custom_fee'], 20, 1);
        add_action('woocommerce_checkout_create_order_fee_item', [$this, 'mark_own_fee_item'], 10, 2);
        add_action('woocommerce_store_api_checkout_update_customer_from_request', [$this, 'sync_with_blocks_checkout_payment_method'], 10, 2);
        add_action('woocommerce_checkout_process', [$this, 'sync_with_classic_checkout_payment_method']);
    }

    public function register_store_api_extension(): void
    {
        if (function_exists('woocommerce_store_api_register_update_callback')) {
            woocommerce_store_api_register_update_callback([
                'namespace' => Constants::PLUGIN_ID,
                'callback'  => [$this, 'store_api_update_callback'],
            ]);
        }
    }

    public function store_api_update_callback($data): void
    {
        $this->remember_selection(
            sanitize_text_field((string) ($data['cc_bin'] ?? '')),
            sanitize_text_field((string) ($data['payment_method'] ?? ''))
        );
    }

    public function sync_with_blocks_checkout_payment_method($customer, $request): void
    {
        if (! isset(self::GATEWAY_PAYMENT_METHODS[ sanitize_key((string) $request['payment_method']) ])) {
            self::forget_selection();
        }
    }

    public function sync_with_classic_checkout_payment_method(): void
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WC verified the checkout nonce already.
        $gateway_id = isset($_POST['payment_method']) ? sanitize_text_field(wp_unslash($_POST['payment_method'])) : '';

        if (! isset(self::GATEWAY_PAYMENT_METHODS[ $gateway_id ])) {
            self::forget_selection();
        }
    }

    public function add_custom_fee($cart): void
    {
        $session = self::session();

        if ((is_admin() && ! defined('REST_REQUEST')) || ! $session || ! WC()->cart) {
            return;
        }

        $payment_method = (string) $session->get(Constants::PAYMENT_METHOD_SESSION);

        if ($payment_method === '') {
            return;
        }

        $state   = WC()->customer ? WC()->customer->get_billing_state() : '';
        $request = self::build_calculate_request(WC()->cart, $session->get(Constants::CC_BIN_SESSION), $payment_method, $state);
        $result  = (new Calculate($this->c))->calculate($request);

        foreach ($result ? self::own_fee_amounts($result) : [] as $id => $amount) {
            $cart->fees_api()->add_fee([
                'id'     => $id,
                'name'   => self::own_fees()[ $id ],
                'amount' => $amount,
            ]);
        }
    }

    public function mark_own_fee_item($item, $fee_key): void
    {
        if (array_key_exists((string) $fee_key, self::own_fees())) {
            $item->add_meta_data(Constants::FEE_ITEM_META, 'yes', true);
        }
    }

    /**
     * Stores the shopper's choice for the cart fee, or clears it when it isn't one of our methods.
     *
     * @return bool whether the payment method is ours
     */
    public static function remember_selection(string $cc_bin, string $payment_method): bool
    {
        if (! in_array($payment_method, self::GATEWAY_PAYMENT_METHODS, true)) {
            self::forget_selection();
            return false;
        }

        if ($session = self::session()) {
            $session->set(Constants::CC_BIN_SESSION, $cc_bin);
            $session->set(Constants::PAYMENT_METHOD_SESSION, $payment_method);
        }

        return true;
    }

    public static function forget_selection(): void
    {
        if ($session = self::session()) {
            $session->__unset(Constants::CC_BIN_SESSION);
            $session->__unset(Constants::PAYMENT_METHOD_SESSION);
        }
    }

    private static function session()
    {
        return function_exists('WC') ? WC()->session : null;
    }

    /** @return array<string, string> fee id => label */
    public static function own_fees(): array
    {
        return [
            Constants::PLUGIN_ID . '_surcharge'     => __('Surcharge', 'fluid-pay-for-woocommerce'),
            Constants::PLUGIN_ID . '_service_fee'   => __('Service Fee', 'fluid-pay-for-woocommerce'),
            Constants::PLUGIN_ID . '_cash_discount' => __('Cash Discount', 'fluid-pay-for-woocommerce'),
        ];
    }

    // Untagged fee lines (orders from before tagging) are matched by label.
    public static function is_own_fee_item($fee_item): bool
    {
        return $fee_item->get_meta(Constants::FEE_ITEM_META) === 'yes'
            || in_array($fee_item->get_name(), self::own_fees(), true);
    }

    /** @return array<string, float> fee id => amount, non-zero only */
    public static function own_fee_amounts(Response $result): array
    {
        $amounts = [
            Constants::PLUGIN_ID . '_surcharge'     => max(0.0, Formatter::denormalize_amount($result->surcharge ?? 0)),
            Constants::PLUGIN_ID . '_service_fee'   => max(0.0, Formatter::denormalize_amount($result->service_fee ?? 0)),
            // Not a declared SDK property - JsonMapper sets it dynamically.
            Constants::PLUGIN_ID . '_cash_discount' => -max(0.0, Formatter::denormalize_amount($result->cash_discount ?? 0)),
        ];

        return array_filter($amounts, static fn(float $amount): bool => $amount != 0);
    }

    public static function build_calculate_request(\WC_Cart $cart, $cc_bin, $payment_method, string $state): Request
    {
        $request = self::new_calculate_request(
            Formatter::format_amount($cart->get_subtotal()),
            Formatter::format_amount($cart->get_subtotal_tax() - $cart->get_discount_tax()),
            Formatter::format_amount($cart->get_shipping_total() + $cart->get_shipping_tax()),
            Formatter::format_amount($cart->get_discount_total()),
            (string) $payment_method,
            $state
        );

        $request->cc_bin = $cc_bin;

        return $request;
    }

    // Order tax also covers taxable fees, which the cart preview doesn't have yet.
    public static function build_order_calculate_request(\WC_Order $order, string $payment_method, string $state): Request
    {
        return self::new_calculate_request(
            Formatter::format_amount($order->get_subtotal()),
            Formatter::format_amount($order->get_total_tax()) - Formatter::format_amount($order->get_shipping_tax()),
            Formatter::format_amount($order->get_shipping_total()) + Formatter::format_amount($order->get_shipping_tax()),
            Formatter::format_amount($order->get_discount_total()),
            $payment_method,
            $state
        );
    }

    // The subtotal is the fee base: tax and discount are included, shipping only if the merchant opted in. Cents.
    public static function new_calculate_request(int $subtotal, int $tax, int $shipping, int $discount, string $payment_method, string $state): Request
    {
        $request = new Request();

        $request->amount           = $subtotal;
        $request->subtotal         = $subtotal;
        $request->transaction_type = 'sale';
        $request->payment_method   = $payment_method;
        $request->source           = 'woocommerce';
        $request->shipping_amount  = self::flat_amount($shipping, Settings::is_fee_calculation_with_shipping());
        $request->tax_amount       = self::flat_amount($tax, true);
        $request->discount_amount  = [self::flat_amount($discount, true)];
        $request->processor_id     = Processors::get_active_processor_id($payment_method);
        $request->state            = $state;

        return $request;
    }

    private static function flat_amount(int $value, bool $include): TypedValue
    {
        $amount          = new TypedValue();
        $amount->value   = $value;
        $amount->type    = 'flat';
        $amount->include = $include;

        return $amount;
    }
}
