<?php declare( strict_types=1 );

namespace FpPmGwWc;

defined( 'ABSPATH' ) || exit;

use FpPmGwWc\AmountCalculation\AmountCalculation;
use FpPmGwWc\AmountCalculation\OrderFees;
use FpPmGwWc\Gateway\AmountMismatchException;
use FpPmGwWc\Gateway\TransactionRequest;
use FpPmGwWc\Helper\Formatter;
use FpPmGwWc\Settings\Processors;
use FpPmGwWc\Settings\Settings;
use PaymentGateway\Exceptions\GatewayException;
use PaymentGateway\Types\Address\Address;
use PaymentGateway\Types\Calculate\Response;
use PaymentGateway\Types\LineItem\LineItem;
use PaymentGateway\Types\Transaction\Request;
use WC_Order;
use function str_replace;

class Builder {
	private Container $c;

	public function __construct( Container $c ) {
		$this->c = $c;
	}

    public function build_transaction_address( WC_Order $order, bool $shipping = false ): Address {
        $a = new Address();
        if ( $shipping ) {
            $a->first_name     = $order->get_shipping_first_name();
            $a->last_name      = $order->get_shipping_last_name();
            $a->company        = $order->get_shipping_company();
            $a->address_line_1 = $order->get_shipping_address_1();
            $a->address_line_2 = $order->get_shipping_address_2();
            $a->city           = $order->get_shipping_city();
            $a->state          = $order->get_shipping_state();
            $a->postal_code    = $order->get_shipping_postcode();
            $a->country        = $order->get_shipping_country();
            $a->phone          = $order->get_shipping_phone();
            $a->email          = $order->get_billing_email() ?: '';
        } else {
            $a->first_name     = $order->get_billing_first_name();
            $a->last_name      = $order->get_billing_last_name();
            $a->company        = $order->get_billing_company();
            $a->address_line_1 = $order->get_billing_address_1();
            $a->address_line_2 = $order->get_billing_address_2();
            $a->city           = $order->get_billing_city();
            $a->state          = $order->get_billing_state();
            $a->postal_code    = $order->get_billing_postcode();
            $a->country        = $order->get_billing_country();
            $a->phone          = $order->get_billing_phone();
            $a->email          = $order->get_billing_email();
        }

        return $a;
    }

	/**
	 * @param bool $replace_own_fees rewrite fee lines our calculation already put on the order
	 *                               (renewals) - see OrderFees::apply_to_order()
	 */
	public function build_transaction_request( WC_Order $order, ?\PaymentGateway\Types\Transaction\PaymentMethod\Request $pm_req = null, bool $create_vault_record = false, ?string $environment = null, bool $replace_own_fees = false ): Request {
		$r           = new TransactionRequest();
		$order_id    = $order->get_id();
        $payment_method = str_replace( Constants::PLUGIN_ID.'_', '', $order->get_payment_method() );
        $r->type = Settings::get_transaction_type_for_payment_method($payment_method);

		$r->currency            = $order->get_currency();
		$r->order_id            = Formatter::format_numeric_id_to_string( $order_id );
		$r->po_number           = Formatter::format_numeric_id_to_string( $order_id );
		$r->email_receipt       = false;
		$r->create_vault_record = $create_vault_record;
		if ( $pm_req ) {
			$r->payment_method = $pm_req;
		}

		$r->billing_address = $this->build_transaction_address( $order );
		if ( $order->has_shipping_address() ) {
			$r->shipping_address = $this->build_transaction_address( $order, true );
		}

        $line_items = [];
        foreach ($order->get_items() as $order_item ) {
            $line_item = $this->map_order_item_to_line_item($order_item);
            $line_items[] = $line_item;
        }

        $r->line_items = $line_items;

        $r->processor_id     = Processors::get_active_processor_id($payment_method);

        $amounts = $this->build_transaction_amounts($order, $r, $pm_req, $environment);

        if ( $amounts === null ) {
            throw new GatewayException( 'Unable to calculate transaction amounts.' );
        }

        $r->amounts = $amounts;

        OrderFees::apply_to_order( $order, $amounts, $replace_own_fees );
        self::assert_total_matches_order( $amounts, $order );
        self::apply_device_fingerprint( $r );

		return $r;
	}

    // Checkout posts the encrypted payload collected by assets/js/fingerprint.js. Renewals have no
    // browser session, so this stays empty and the field is left off the request.
    public static function apply_device_fingerprint( Request $request ): void {
        $payload = self::device_fingerprint_from_request();

        if ( $payload === null || ! property_exists( $request, 'device_fingerprint_payload' ) ) {
            return;
        }

        $request->device_fingerprint_payload = $payload;
    }

    /** @return array<string, mixed>|null */
    public static function device_fingerprint_from_request(): ?array {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce verifies the checkout nonce before process_payment().
        if ( ! isset( $_POST[ Constants::FINGERPRINT_FIELD ] ) ) {
            return null;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- same checkout request; sanitized after decoding.
        $raw = wp_unslash( $_POST[ Constants::FINGERPRINT_FIELD ] );

        if ( is_array( $raw ) ) {
            return self::sanitize_fingerprint( $raw );
        }

        if ( ! is_string( $raw ) || $raw === '' ) {
            return null;
        }

        $decoded = json_decode( $raw, true );

        if ( json_last_error() !== JSON_ERROR_NONE || ! is_array( $decoded ) ) {
            return null;
        }

        return self::sanitize_fingerprint( $decoded );
    }

    private static function sanitize_fingerprint( array $payload ): array {
        $clean = [];

        foreach ( $payload as $key => $value ) {
            $key = is_int( $key ) ? $key : preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $key );

            if ( $key !== '' ) {
                $clean[ $key ] = match ( true ) {
                    is_array( $value )  => self::sanitize_fingerprint( $value ),
                    is_string( $value ) => sanitize_text_field( $value ),
                    default             => $value,
                };
            }
        }

        return $clean;
    }

    public function build_transaction_amounts(WC_Order $order, Request $r, ?\PaymentGateway\Types\Transaction\PaymentMethod\Request $pm_req = null, ?string $environment = null): ?Response
    {
        $calculate_request = self::build_calculate_request($order, $r, $pm_req);

        $calculate = new Gateway\Calculate($this->c);
        $result    = $calculate->calculate( $calculate_request, $environment );

        if ($result !== null) {
            self::fold_excluded_shipping_into_total($result, $calculate_request);
            self::fold_amount_into_total($result, self::get_external_fees_total($order));
        }

        return $result;
    }

    // Fees added by other plugins/the merchant (not our own surcharge/service fee/cash discount,
    // which the gateway recalculates itself), in cents excluding tax - their tax is already part
    // of the order's total tax.
    public static function get_external_fees_total(WC_Order $order): int
    {
        $total = 0;

        foreach ($order->get_fees() as $fee) {
            if (! AmountCalculation::is_own_fee_item($fee)) {
                $total += Formatter::format_amount($fee->get_total());
            }
        }

        return $total;
    }

    public static function fold_amount_into_total(Response $result, int $amount): void
    {
        if ($amount === 0) {
            return;
        }

        $result->amount = ($result->amount ?? 0) + $amount;
        $result->total  = ($result->total ?? 0) + $amount;
    }

    // Refuses to charge when the gateway's total and the order total disagree (e.g. the surcharge
    // shown at checkout was calculated for a different card than the one being charged).
    public static function assert_total_matches_order(Response $amounts, WC_Order $order): void
    {
        $expected = Formatter::format_amount($order->get_total());
        $actual   = (int) ($amounts->total ?? 0);

        if (abs($expected - $actual) > 1) {
            throw new AmountMismatchException(esc_html(sprintf(
                'Gateway total %d does not match order total %d (order %d).',
                $actual,
                $expected,
                $order->get_id()
            )));
        }
    }

    public static function fold_excluded_shipping_into_total(Response $result, \PaymentGateway\Types\Calculate\Request $calculate_request): void
    {
        $shipping = $calculate_request->shipping_amount->value ?? 0;

        if ($shipping <= 0 || $calculate_request->shipping_amount->include) {
            return;
        }

        $result->amount = ($result->amount ?? 0) + $shipping;
        $result->total  = ($result->total ?? 0) + $shipping;

        if (isset($result->included_amounts)) {
            $result->included_amounts->shipping_amount = $shipping;
        }
    }

    // Builds the request without dispatching it, so the wiring can be unit tested without a live call.
    public static function build_calculate_request(WC_Order $order, Request $r, ?\PaymentGateway\Types\Transaction\PaymentMethod\Request $pm_req = null): \PaymentGateway\Types\Calculate\Request
    {
        $calculate_request = AmountCalculation::build_order_calculate_request(
            $order,
            str_replace( Constants::PLUGIN_ID.'_', '', $order->get_payment_method() ),
            (string) $r->billing_address->state
        );

        // Same BIN the cart fee preview used. Prefer it over vault ids: sending customer_id to
        // calculate fails hard ("unable to find customer") even when the BIN alone would return
        // the matching surcharge - and the transaction still uses the CustomerToken separately.
        if ( function_exists( 'WC' ) && WC()->session ) {
            $cc_bin = WC()->session->get( Constants::CC_BIN_SESSION );
            if ( is_string( $cc_bin ) && $cc_bin !== '' ) {
                $calculate_request->cc_bin = $cc_bin;
            }
        }

        if ( ! empty( $calculate_request->cc_bin ) ) {
            return $calculate_request;
        }

        // No BIN (ACH, or a saved card without one stored): fall back to vault/token identifiers.
        // Flat fields - Calculate\Request has no nested `customer` like the transaction request.
        if ( isset( $pm_req->customer ) ) {
            $calculate_request->customer_id       = $pm_req->customer->get_id();
            $calculate_request->payment_method_id = $pm_req->customer->get_payment_method_id();
        } elseif ( isset( $pm_req->token ) ) {
            $calculate_request->token = $pm_req->token;
        }

        return $calculate_request;
    }

    public static function map_order_item_to_line_item( \WC_Order_Item $wc_item ): LineItem
    {
        $line_item = new LineItem();
        $product   = $wc_item->get_product();

        $line_item->id          = (string) $wc_item->get_id();
        $line_item->status      = 'pending';

        $is_sub = false;
        if ( $product ) {
            if ( ( class_exists( 'WC_Product_Subscription' ) && $product instanceof \WC_Product_Subscription ) ||
                $product->is_type( 'subscription' ) ||
                $product->is_type( 'variable-subscription' ) ) {
                $is_sub = true;
            }
        }
        $line_item->type        = $is_sub ? 'subscription' : 'product';
        $line_item->name        = mb_substr( $wc_item->get_name(), 0, 255 );
        $line_item->description = $product ? $product->get_short_description() : '';

        $line_item->quantity = (float) $wc_item->get_quantity();

        $line_item->product_code = $product ? substr( (string) preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $product->get_sku() ), 0, 50 ) : '';

        $tax_data = $wc_item->get_taxes();
        $is_taxable = ! empty( $tax_data['total'] );
        $line_item->taxable = $is_taxable;
        $line_item->tax_amount   = Formatter::format_amount( $wc_item->get_total_tax() );

        $subtotal_float = (float) $wc_item->get_subtotal();
        $total_float    = (float) $wc_item->get_total();
        $discount_float = $subtotal_float - $total_float;

        $line_item->discount_amount = Formatter::format_amount( $discount_float );

        $quantity = $line_item->quantity > 0 ? $line_item->quantity : 1;
        $unit_price_float = $subtotal_float / $quantity;

        $line_item->unit_price      = Formatter::format_amount( $unit_price_float );
        $line_item->subtotal        = Formatter::format_amount( $subtotal_float );
        $line_item->amount          = Formatter::format_amount( $total_float );

        return $line_item;
    }
}
