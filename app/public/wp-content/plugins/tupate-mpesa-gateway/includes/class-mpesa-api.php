<?php
/**
 * Safaricom Daraja API client.
 *
 * Handles OAuth token retrieval and STK Push (Lipa na M-Pesa Online / Buy Goods).
 */

defined( 'ABSPATH' ) || exit;

class Tupate_Mpesa_Api {

    /** Daraja sandbox base URL. */
    const SANDBOX_URL = 'https://sandbox.safaricom.co.ke';

    /** Daraja production base URL. */
    const PRODUCTION_URL = 'https://api.safaricom.co.ke';

    private string $consumer_key;
    private string $consumer_secret;
    private string $till_number;
    private string $passkey;
    private bool   $sandbox;

    public function __construct(
        string $consumer_key,
        string $consumer_secret,
        string $till_number,
        string $passkey,
        bool   $sandbox = true
    ) {
        $this->consumer_key    = $consumer_key;
        $this->consumer_secret = $consumer_secret;
        $this->till_number     = $till_number;
        $this->passkey         = $passkey;
        $this->sandbox         = $sandbox;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Public API
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Initiate an STK Push (Lipa na M-Pesa Online — Buy Goods).
     *
     * @param string $phone       Customer phone in international format, e.g. 254712345678.
     * @param int    $amount      Amount in KES (whole shillings).
     * @param string $order_id    WooCommerce order ID used as AccountReference.
     * @param string $description Short description shown to customer (max 13 chars recommended).
     * @param string $callback_url Absolute URL Safaricom will POST the result to.
     *
     * @return array{success: bool, checkout_request_id?: string, message?: string, raw?: array}
     */
    public function stk_push(
        string $phone,
        int    $amount,
        string $order_id,
        string $description,
        string $callback_url
    ): array {
        $token = $this->get_access_token();
        if ( ! $token ) {
            return [ 'success' => false, 'message' => 'Could not obtain M-Pesa access token.' ];
        }

        $timestamp = current_time( 'YmdHis' );
        $password  = base64_encode( $this->till_number . $this->passkey . $timestamp );
        $phone     = $this->sanitize_phone( $phone );

        $body = [
            'BusinessShortCode' => $this->till_number,
            'Password'          => $password,
            'Timestamp'         => $timestamp,
            'TransactionType'   => 'CustomerBuyGoodsOnline',
            'Amount'            => $amount,
            'PartyA'            => $phone,
            'PartyB'            => $this->till_number,
            'PhoneNumber'       => $phone,
            'CallBackURL'       => $callback_url,
            'AccountReference'  => 'Order-' . $order_id,
            'TransactionDesc'   => mb_substr( $description, 0, 13 ),
        ];

        $response = $this->post( '/mpesa/stkpush/v1/processrequest', $body, $token );

        if ( is_wp_error( $response ) ) {
            return [ 'success' => false, 'message' => $response->get_error_message() ];
        }

        $data = json_decode( wp_remote_retrieve_body( $response ), true );

        if ( isset( $data['CheckoutRequestID'] ) ) {
            return [
                'success'             => true,
                'checkout_request_id' => $data['CheckoutRequestID'],
                'raw'                 => $data,
            ];
        }

        $error_message = $data['errorMessage'] ?? $data['ResponseDescription'] ?? 'STK Push failed.';
        return [ 'success' => false, 'message' => $error_message, 'raw' => $data ];
    }

    /**
     * Query the status of a previously initiated STK Push.
     *
     * @param string $checkout_request_id Returned by stk_push().
     * @return array{success: bool, result_code?: int, result_desc?: string, raw?: array}
     */
    public function query_stk_status( string $checkout_request_id ): array {
        $token = $this->get_access_token();
        if ( ! $token ) {
            return [ 'success' => false, 'message' => 'Could not obtain M-Pesa access token.' ];
        }

        $timestamp = current_time( 'YmdHis' );
        $password  = base64_encode( $this->till_number . $this->passkey . $timestamp );

        $body = [
            'BusinessShortCode' => $this->till_number,
            'Password'          => $password,
            'Timestamp'         => $timestamp,
            'CheckoutRequestID' => $checkout_request_id,
        ];

        $response = $this->post( '/mpesa/stkpushquery/v1/query', $body, $token );

        if ( is_wp_error( $response ) ) {
            return [ 'success' => false, 'message' => $response->get_error_message() ];
        }

        $data = json_decode( wp_remote_retrieve_body( $response ), true );

        return [
            'success'     => isset( $data['ResultCode'] ),
            'result_code' => (int) ( $data['ResultCode'] ?? -1 ),
            'result_desc' => $data['ResultDesc'] ?? '',
            'raw'         => $data,
        ];
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Internal helpers
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Fetch (or serve from a short-lived transient) a Daraja OAuth token.
     */
    private function get_access_token(): string|false {
        $transient_key = 'tupate_mpesa_token_' . substr( md5( $this->consumer_key ), 0, 8 );
        $cached        = get_transient( $transient_key );
        if ( $cached ) {
            return $cached;
        }

        $credentials = base64_encode( $this->consumer_key . ':' . $this->consumer_secret );

        $response = wp_remote_get(
            $this->base_url() . '/oauth/v1/generate?grant_type=client_credentials',
            [
                'headers' => [
                    'Authorization' => 'Basic ' . $credentials,
                    'Accept'        => 'application/json',
                ],
                'timeout' => 30,
            ]
        );

        if ( is_wp_error( $response ) ) {
            $this->log( 'OAuth error: ' . $response->get_error_message() );
            return false;
        }

        $data  = json_decode( wp_remote_retrieve_body( $response ), true );
        $token = $data['access_token'] ?? false;

        if ( $token ) {
            // Token lifetime is typically 3600 s; cache for 55 minutes to be safe.
            set_transient( $transient_key, $token, 55 * MINUTE_IN_SECONDS );
        }

        return $token;
    }

    /** POST JSON to a Daraja endpoint. */
    private function post( string $endpoint, array $body, string $token ): array|\WP_Error {
        return wp_remote_post(
            $this->base_url() . $endpoint,
            [
                'headers' => [
                    'Authorization' => 'Bearer ' . $token,
                    'Content-Type'  => 'application/json',
                ],
                'body'    => wp_json_encode( $body ),
                'timeout' => 60,
            ]
        );
    }

    private function base_url(): string {
        return $this->sandbox ? self::SANDBOX_URL : self::PRODUCTION_URL;
    }

    /**
     * Normalize a Kenyan phone number to 2547XXXXXXXX format.
     * Accepts: 07XXXXXXXX, +2547XXXXXXXX, 2547XXXXXXXX.
     */
    public static function sanitize_phone( string $phone ): string {
        $phone = preg_replace( '/\D/', '', $phone );
        if ( str_starts_with( $phone, '0' ) ) {
            $phone = '254' . substr( $phone, 1 );
        } elseif ( str_starts_with( $phone, '+' ) ) {
            $phone = ltrim( $phone, '+' );
        }
        return $phone;
    }

    private function log( string $message ): void {
        if ( defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
            // phpcs:ignore WordPress.PHP.DevelopmentFunctions
            error_log( '[Tupate M-Pesa] ' . $message );
        }
        $logger = wc_get_logger();
        $logger->debug( $message, [ 'source' => 'tupate-mpesa' ] );
    }
}
