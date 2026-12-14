<?php declare( strict_types=1 );

namespace FpPmGwWc\Gateway;

defined( 'ABSPATH' ) || exit;

use FpPmGwWc\Constants;
use FpPmGwWc\Helper\Formatter;

final class RefundMatcher {

    /**
     * @return bool true if a WC refund already stands for this gateway refund, so none must be created
     */
    public static function link_to_existing_refund( \WC_Order $order, string $gateway_refund_id, ?int $amount_cents ): bool {
        $refunds = self::get_refunds( $order );

        if ( self::find_linked( $refunds, $gateway_refund_id ) ) {
            return true;
        }

        $unlinked = $amount_cents !== null ? self::find_unlinked( $refunds, $amount_cents ) : null;

        if ( ! $unlinked ) {
            return false;
        }

        self::link( $order, $unlinked, $gateway_refund_id );

        return true;
    }

    public static function link( \WC_Order $order, \WC_Order_Refund $refund, string $gateway_refund_id ): void {
        $refund->update_meta_data( Constants::REFUND_ID_META, $gateway_refund_id );
        self::stamp_account( $order, $refund );
    }

    public static function stamp_account( \WC_Order $order, \WC_Order_Refund $refund ): void {
        $refund->update_meta_data( Constants::ENVIRONMENT_META, $order->get_meta( Constants::ENVIRONMENT_META ) );
        $refund->update_meta_data( Constants::MERCHANT_META, $order->get_meta( Constants::MERCHANT_META ) );
        $refund->save();
    }

    private static function find_linked( array $refunds, string $gateway_refund_id ): ?\WC_Order_Refund {
        foreach ( $refunds as $refund ) {
            if ( (string) $refund->get_meta( Constants::REFUND_ID_META ) === $gateway_refund_id ) {
                return $refund;
            }
        }

        return null;
    }

    private static function find_unlinked( array $refunds, int $amount_cents ): ?\WC_Order_Refund {
        foreach ( $refunds as $refund ) {
            if ( (string) $refund->get_meta( Constants::REFUND_ID_META ) === '' && Formatter::format_amount( $refund->get_amount() ) === $amount_cents ) {
                return $refund;
            }
        }

        return null;
    }

    // Not $order->get_refunds(): its cache can miss a refund saved moments ago by another request.
    private static function get_refunds( \WC_Order $order ): array {
        return wc_get_orders( [
            'type'    => 'shop_order_refund',
            'parent'  => $order->get_id(),
            'limit'   => -1,
            'orderby' => 'ID',
            'order'   => 'DESC',
        ] );
    }
}
