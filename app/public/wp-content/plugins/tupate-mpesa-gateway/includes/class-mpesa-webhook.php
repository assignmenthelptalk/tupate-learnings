<?php
/**
 * M-Pesa STK Push callback (webhook) handler.
 *
 * Registers a WooCommerce API endpoint  (?wc-api=tupate_mpesa_callback)
 * that Safaricom POSTs the payment result to.
 */

defined( 'ABSPATH' ) || exit;

class Tupate_Mpesa_Webhook {

    public static function init(): void {
        add_action( 'woocommerce_api_tupate_mpesa_callback', [ self::class, 'handle' ] );
    }

    /**
     * Process the Safaricom STK callback payload.
     *
     * Safaricom sends a JSON body; we decode it, find the matching order,
     * and update its status accordingly.
     */
    public static function handle(): void {
        $raw  = file_get_contents( 'php://input' );
        $data = json_decode( $raw, true );

        self::log( 'Callback received: ' . wp_json_encode( $data ) );

        // Always respond 200 so Safaricom does not retry.
        http_response_code( 200 );
        header( 'Content-Type: application/json' );

        if ( empty( $data['Body']['stkCallback'] ) ) {
            echo wp_json_encode( [ 'ResultCode' => 0, 'ResultDesc' => 'Accepted' ] );
            exit;
        }

        $callback    = $data['Body']['stkCallback'];
        $result_code = (int) ( $callback['ResultCode'] ?? -1 );
        $result_desc = sanitize_text_field( $callback['ResultDesc'] ?? '' );
        $checkout_id = sanitize_text_field( $callback['CheckoutRequestID'] ?? '' );

        // Locate the pending order via the stored CheckoutRequestID.
        $order = self::find_order_by_checkout_id( $checkout_id );

        if ( ! $order ) {
            self::log( 'No order found for CheckoutRequestID: ' . $checkout_id );
            echo wp_json_encode( [ 'ResultCode' => 0, 'ResultDesc' => 'Accepted' ] );
            exit;
        }

        if ( $result_code === 0 ) {
            // Payment successful.
            $meta = self::extract_metadata( $callback['CallbackMetadata']['Item'] ?? [] );

            $mpesa_receipt = sanitize_text_field( $meta['MpesaReceiptNumber'] ?? '' );
            $phone         = sanitize_text_field( $meta['PhoneNumber'] ?? '' );
            $amount        = (float) ( $meta['Amount'] ?? 0 );

            $order->payment_complete( $mpesa_receipt );
            $order->add_order_note(
                sprintf(
                    /* translators: 1: M-Pesa receipt, 2: amount, 3: phone */
                    __( 'M-Pesa payment confirmed. Receipt: %1$s | Amount: KES %2$s | Phone: %3$s', 'tupate-mpesa' ),
                    $mpesa_receipt,
                    number_format( $amount, 2 ),
                    $phone
                )
            );

            $order->update_meta_data( '_mpesa_receipt_number', $mpesa_receipt );
            $order->update_meta_data( '_mpesa_phone', $phone );
            $order->update_meta_data( '_mpesa_amount_paid', $amount );
            $order->save();

            self::log( "Order #{$order->get_id()} marked complete. Receipt: {$mpesa_receipt}" );

        } else {
            // Payment failed or cancelled.
            $order->update_status(
                'failed',
                sprintf(
                    /* translators: 1: result code, 2: description */
                    __( 'M-Pesa payment failed (code %1$d): %2$s', 'tupate-mpesa' ),
                    $result_code,
                    $result_desc
                )
            );

            self::log( "Order #{$order->get_id()} failed. Code: {$result_code} | {$result_desc}" );
        }

        echo wp_json_encode( [ 'ResultCode' => 0, 'ResultDesc' => 'Accepted' ] );
        exit;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Helpers
    // ─────────────────────────────────────────────────────────────────────────

    /** Find a WooCommerce order by the CheckoutRequestID stored as order meta. */
    private static function find_order_by_checkout_id( string $checkout_id ): \WC_Order|false {
        if ( empty( $checkout_id ) ) {
            return false;
        }

        $orders = wc_get_orders( [
            'limit'      => 1,
            'meta_key'   => '_mpesa_checkout_request_id',
            'meta_value' => $checkout_id,
        ] );

        return ! empty( $orders ) ? $orders[0] : false;
    }

    /**
     * Convert Safaricom's CallbackMetadata Item array to a key→value map.
     *
     * Safaricom returns: [ ['Name'=>'Amount','Value'=>100], … ]
     */
    private static function extract_metadata( array $items ): array {
        $map = [];
        foreach ( $items as $item ) {
            if ( isset( $item['Name'] ) ) {
                $map[ $item['Name'] ] = $item['Value'] ?? null;
            }
        }
        return $map;
    }

    private static function log( string $message ): void {
        $logger = wc_get_logger();
        $logger->debug( $message, [ 'source' => 'tupate-mpesa' ] );
    }
}
