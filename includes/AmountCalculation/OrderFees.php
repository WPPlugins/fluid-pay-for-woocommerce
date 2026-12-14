<?php declare(strict_types=1);

namespace FpPmGwWc\AmountCalculation;

defined( 'ABSPATH' ) || exit;

use FpPmGwWc\Builder;
use FpPmGwWc\Constants;
use FpPmGwWc\Gateway\Calculate;
use FpPmGwWc\Helper\Formatter;
use PaymentGateway\Types\Calculate\Response;

// Our fees on orders: fee lines before charging, and the order-pay page preview (no cart there).
class OrderFees
{
    private $c;

    public function __construct($c)
    {
        $this->c = $c;

        add_action('rest_api_init', [$this, 'register_routes']);
        add_filter('woocommerce_get_order_item_totals', [$this, 'hide_own_fees_on_order_pay'], 10, 2);
    }

    /**
     * Writes the calculated fees onto the order so its total matches the charge. An order that already
     * has our fees (block checkout - the shopper saw them) is kept unless $replace_existing (renewals).
     *
     * @return bool whether the order was changed
     */
    public static function apply_to_order(\WC_Order $order, Response $result, bool $replace_existing): bool
    {
        $existing = array_filter($order->get_fees(), [AmountCalculation::class, 'is_own_fee_item']);

        if ($existing && ! $replace_existing) {
            return false;
        }

        $wanted = AmountCalculation::own_fee_amounts($result);

        if (self::fee_lines_match($existing, $wanted)) {
            return false;
        }

        foreach (array_keys($existing) as $item_id) {
            $order->remove_item($item_id);
        }

        foreach ($wanted as $id => $amount) {
            $label = AmountCalculation::own_fees()[ $id ];

            $item = new \WC_Order_Item_Fee();
            $item->set_name($label);
            $item->set_amount((string) $amount);
            $item->set_total((string) $amount);
            $item->set_tax_status('none');
            $item->add_meta_data(Constants::FEE_ITEM_META, 'yes', true);
            $order->add_item($item);

            $order->add_order_note(sprintf(
                /* translators: 1: fee label, 2: fee amount, 3: plugin title */
                __('%1$s of %2$s added to the order as calculated by %3$s.', 'fluid-pay-for-woocommerce'),
                $label,
                wc_price($amount, ['currency' => $order->get_currency()]),
                Constants::PLUGIN_TITLE
            ));
        }

        $order->calculate_totals(false);
        $order->save();

        return true;
    }

    private static function fee_lines_match(array $existing, array $wanted): bool
    {
        $have = [];
        foreach ($existing as $fee) {
            $have[ $fee->get_name() ] = Formatter::format_amount($fee->get_total());
        }

        $want = [];
        foreach ($wanted as $id => $amount) {
            $want[ AmountCalculation::own_fees()[ $id ] ] = Formatter::format_amount($amount);
        }

        ksort($have);
        ksort($want);

        return $have === $want;
    }

    // Fee lines left from a failed attempt are hidden on the order-pay page so the JS preview can show the current ones.
    public function hide_own_fees_on_order_pay(array $totals, $order): array
    {
        if (! function_exists('is_checkout_pay_page') || ! is_checkout_pay_page() || ! $order instanceof \WC_Order) {
            return $totals;
        }

        $own_fee_total = 0.0;

        foreach (array_filter($order->get_fees(), [AmountCalculation::class, 'is_own_fee_item']) as $item_id => $fee) {
            unset($totals[ 'fee_' . $item_id ]);
            $own_fee_total += (float) $fee->get_total();
        }

        if ($own_fee_total != 0.0 && isset($totals['order_total'])) {
            $totals['order_total']['value'] = $this->price((float) $order->get_total() - $own_fee_total, $order);
        }

        return $totals;
    }

    public function register_routes(): void
    {
        $text = ['type' => 'string', 'sanitize_callback' => 'sanitize_text_field'];

        register_rest_route(Constants::REST_NAMESPACE, '/order-fees', [
            'methods'             => 'POST',
            'callback'            => [$this, 'calculate_order_fees'],
            'permission_callback' => [$this, 'can_preview_order_fees'],
            'args'                => [
                'order_id'       => ['type' => 'integer', 'required' => true, 'sanitize_callback' => 'absint'],
                'key'            => $text + ['required' => false],
                'cc_bin'         => $text + ['required' => false],
                'payment_method' => $text + ['required' => true],
            ],
        ]);
    }

    public function can_preview_order_fees(\WP_REST_Request $request): bool
    {
        $nonce = (string) $request->get_header('X-WP-Nonce');

        if ($nonce === '' || ! wp_verify_nonce($nonce, 'wp_rest')) {
            return false;
        }

        $order = wc_get_order((int) $request['order_id']);

        if (! $order instanceof \WC_Order || ! $order->needs_payment()) {
            return false;
        }

        $key = (string) ($request['key'] ?? '');

        if ($key !== '' && hash_equals($order->get_order_key(), $key)) {
            return true;
        }

        return current_user_can('pay_for_order', $order->get_id());
    }

    public function calculate_order_fees(\WP_REST_Request $request): \WP_REST_Response
    {
        $order          = wc_get_order((int) $request['order_id']);
        $cc_bin         = (string) ($request['cc_bin'] ?? '');
        $payment_method = (string) $request['payment_method'];

        if (! $order instanceof \WC_Order) {
            return new \WP_REST_Response(['success' => false, 'message' => 'Invalid order.'], 400);
        }

        if (! AmountCalculation::remember_selection($cc_bin, $payment_method)) {
            return $this->fees_response([], (float) $order->get_total(), $order->get_formatted_order_total());
        }

        $calculate_request         = AmountCalculation::build_order_calculate_request($order, $payment_method, (string) $order->get_billing_state());
        $calculate_request->cc_bin = $cc_bin;
        $result                    = (new Calculate($this->c))->calculate($calculate_request);

        if (! $result) {
            return new \WP_REST_Response([
                'success' => false,
                'message' => __("We couldn't calculate the transaction fees. Please try again.", 'fluid-pay-for-woocommerce'),
            ], 502);
        }

        Builder::fold_excluded_shipping_into_total($result, $calculate_request);
        Builder::fold_amount_into_total($result, Builder::get_external_fees_total($order));

        $fees = [];

        foreach (AmountCalculation::own_fee_amounts($result) as $id => $amount) {
            $fees[] = [
                'id'          => $id,
                'label'       => AmountCalculation::own_fees()[ $id ],
                'amount'      => $amount,
                'amount_html' => $this->price($amount, $order),
            ];
        }

        $total = Formatter::denormalize_amount($result->total ?? 0);

        return $this->fees_response($fees, $total, $this->price($total, $order));
    }

    private function fees_response(array $fees, float $total, string $total_html): \WP_REST_Response
    {
        return new \WP_REST_Response([
            'success'    => true,
            'fees'       => $fees,
            'total'      => $total,
            'total_html' => $total_html,
        ], 200);
    }

    private function price(float $amount, \WC_Order $order): string
    {
        return wc_price($amount, ['currency' => $order->get_currency()]);
    }
}
