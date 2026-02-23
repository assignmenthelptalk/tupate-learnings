<?php
/**
 * WooCommerce M-Pesa Payment Gateway.
 *
 * Extends WC_Payment_Gateway to provide Lipa na M-Pesa (Buy Goods)
 * checkout via Safaricom Daraja STK Push.
 */

defined( 'ABSPATH' ) || exit;

class Tupate_WC_Gateway_Mpesa extends WC_Payment_Gateway {

    public function __construct() {
        $this->id                 = 'tupate_mpesa';
        $this->icon               = TUPATE_MPESA_URL . 'assets/images/mpesa-logo.png';
        $this->has_fields         = true;
        $this->method_title       = __( 'M-Pesa (Lipa na M-Pesa)', 'tupate-mpesa' );
        $this->method_description = __( 'Accept payments via Safaricom M-Pesa Buy Goods (Till). Customers receive an STK push prompt on their phone.', 'tupate-mpesa' );
        $this->supports           = [ 'products' ];

        $this->init_form_fields();
        $this->init_settings();

        // Read settings into properties.
        $this->title            = $this->get_option( 'title' );
        $this->description      = $this->get_option( 'description' );
        $this->enabled          = $this->get_option( 'enabled' );

        add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, [ $this, 'process_admin_options' ] );
        add_action( 'woocommerce_thankyou_' . $this->id, [ $this, 'thankyou_page' ] );
        add_action( 'woocommerce_email_before_order_table', [ $this, 'email_instructions' ], 10, 3 );
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Settings
    // ─────────────────────────────────────────────────────────────────────────

    public function init_form_fields(): void {
        $this->form_fields = [

            'enabled' => [
                'title'   => __( 'Enable / Disable', 'tupate-mpesa' ),
                'type'    => 'checkbox',
                'label'   => __( 'Enable M-Pesa payment gateway', 'tupate-mpesa' ),
                'default' => 'no',
            ],

            'title' => [
                'title'       => __( 'Title', 'tupate-mpesa' ),
                'type'        => 'text',
                'description' => __( 'Payment method title shown to the customer at checkout.', 'tupate-mpesa' ),
                'default'     => __( 'M-Pesa', 'tupate-mpesa' ),
                'desc_tip'    => true,
            ],

            'description' => [
                'title'       => __( 'Description', 'tupate-mpesa' ),
                'type'        => 'textarea',
                'description' => __( 'Description shown at checkout beneath the payment method title.', 'tupate-mpesa' ),
                'default'     => __( 'Pay securely using M-Pesa. You will receive a payment prompt on your phone.', 'tupate-mpesa' ),
                'desc_tip'    => true,
            ],

            'environment' => [
                'title'       => __( 'Environment', 'tupate-mpesa' ),
                'type'        => 'select',
                'description' => __( 'Use Sandbox for testing. Switch to Production when ready to go live.', 'tupate-mpesa' ),
                'default'     => 'sandbox',
                'desc_tip'    => true,
                'options'     => [
                    'sandbox'    => __( 'Sandbox (testing)', 'tupate-mpesa' ),
                    'production' => __( 'Production (live)', 'tupate-mpesa' ),
                ],
            ],

            'till_number' => [
                'title'       => __( 'Till Number (Buy Goods)', 'tupate-mpesa' ),
                'type'        => 'text',
                'description' => __( 'Your Safaricom M-Pesa Buy Goods Till Number.', 'tupate-mpesa' ),
                'default'     => '323253',
                'desc_tip'    => true,
            ],

            'consumer_key' => [
                'title'       => __( 'Consumer Key', 'tupate-mpesa' ),
                'type'        => 'text',
                'description' => __( 'Daraja API Consumer Key from Safaricom Developer Portal.', 'tupate-mpesa' ),
                'default'     => '',
                'desc_tip'    => true,
            ],

            'consumer_secret' => [
                'title'       => __( 'Consumer Secret', 'tupate-mpesa' ),
                'type'        => 'password',
                'description' => __( 'Daraja API Consumer Secret from Safaricom Developer Portal.', 'tupate-mpesa' ),
                'default'     => '',
                'desc_tip'    => true,
            ],

            'passkey' => [
                'title'       => __( 'Lipa na M-Pesa Passkey', 'tupate-mpesa' ),
                'type'        => 'password',
                'description' => __( 'Online Passkey provided in the Safaricom Developer Portal for STK Push.', 'tupate-mpesa' ),
                'default'     => '',
                'desc_tip'    => true,
            ],

            'instructions' => [
                'title'       => __( 'Thank-you Page Instructions', 'tupate-mpesa' ),
                'type'        => 'textarea',
                'description' => __( 'Instructions displayed on the order confirmation page and in the confirmation email.', 'tupate-mpesa' ),
                'default'     => __( 'Thank you! Your M-Pesa payment is being processed. You will receive an SMS confirmation shortly. Save your M-Pesa receipt number for reference.', 'tupate-mpesa' ),
                'desc_tip'    => true,
            ],

            'debug' => [
                'title'       => __( 'Debug Log', 'tupate-mpesa' ),
                'type'        => 'checkbox',
                'label'       => __( 'Enable debug logging', 'tupate-mpesa' ),
                'default'     => 'no',
                'description' => sprintf(
                    /* translators: link to WooCommerce log page */
                    __( 'Log M-Pesa events to the <a href="%s">WooCommerce log</a>.', 'tupate-mpesa' ),
                    esc_url( admin_url( 'admin.php?page=wc-status&tab=logs' ) )
                ),
            ],
        ];
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Checkout payment fields
    // ─────────────────────────────────────────────────────────────────────────

    /** Render the phone number field at checkout. */
    public function payment_fields(): void {
        if ( $this->description ) {
            echo '<p>' . wp_kses_post( $this->description ) . '</p>';
        }
        ?>
        <fieldset id="tupate-mpesa-fields" style="margin-top:10px;">
            <p class="form-row form-row-wide">
                <label for="mpesa_phone">
                    <?php esc_html_e( 'M-Pesa Phone Number', 'tupate-mpesa' ); ?>
                    <abbr class="required" title="<?php esc_attr_e( 'required', 'tupate-mpesa' ); ?>">*</abbr>
                </label>
                <input
                    type="tel"
                    id="mpesa_phone"
                    name="mpesa_phone"
                    class="input-text"
                    placeholder="07XXXXXXXX"
                    autocomplete="tel"
                    maxlength="15"
                />
                <span class="description" style="display:block;font-size:0.85em;color:#555;margin-top:4px;">
                    <?php esc_html_e( 'Enter the Safaricom number linked to your M-Pesa account.', 'tupate-mpesa' ); ?>
                </span>
            </p>
        </fieldset>
        <?php
    }

    /** Basic front-end field validation. */
    public function validate_fields(): bool {
        $phone = isset( $_POST['mpesa_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['mpesa_phone'] ) ) : '';

        if ( empty( $phone ) ) {
            wc_add_notice( __( 'Please enter your M-Pesa phone number.', 'tupate-mpesa' ), 'error' );
            return false;
        }

        $normalized = Tupate_Mpesa_Api::sanitize_phone( $phone );
        if ( ! preg_match( '/^2547\d{8}$|^2541\d{8}$/', $normalized ) ) {
            wc_add_notice( __( 'Please enter a valid Kenyan M-Pesa phone number (e.g. 07XXXXXXXX).', 'tupate-mpesa' ), 'error' );
            return false;
        }

        return true;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Payment processing
    // ─────────────────────────────────────────────────────────────────────────

    public function process_payment( $order_id ): array {
        $order = wc_get_order( $order_id );

        // Only process KES orders.
        if ( $order->get_currency() !== 'KES' ) {
            wc_add_notice( __( 'M-Pesa only accepts Kenyan Shilling (KES) payments.', 'tupate-mpesa' ), 'error' );
            return [ 'result' => 'failure' ];
        }

        $phone    = sanitize_text_field( wp_unslash( $_POST['mpesa_phone'] ?? '' ) );
        $amount   = (int) ceil( $order->get_total() ); // M-Pesa requires whole shillings.
        $callback = $this->get_callback_url();

        $api    = $this->make_api();
        $result = $api->stk_push(
            $phone,
            $amount,
            (string) $order_id,
            'Tupate Order',
            $callback
        );

        if ( ! $result['success'] ) {
            $this->log( 'STK Push failed for order #' . $order_id . ': ' . ( $result['message'] ?? 'unknown' ) );
            wc_add_notice(
                __( 'M-Pesa payment could not be initiated. Please try again or use a different payment method.', 'tupate-mpesa' ),
                'error'
            );
            return [ 'result' => 'failure' ];
        }

        $checkout_request_id = $result['checkout_request_id'];

        // Persist the CheckoutRequestID so the webhook can find this order.
        $order->update_meta_data( '_mpesa_checkout_request_id', $checkout_request_id );
        $order->update_meta_data( '_mpesa_phone', Tupate_Mpesa_Api::sanitize_phone( $phone ) );
        $order->update_status( 'on-hold', __( 'Awaiting M-Pesa payment confirmation.', 'tupate-mpesa' ) );
        $order->add_order_note(
            sprintf(
                /* translators: 1: phone, 2: amount, 3: checkout request ID */
                __( 'M-Pesa STK Push sent to %1$s for KES %2$s. CheckoutRequestID: %3$s', 'tupate-mpesa' ),
                esc_html( Tupate_Mpesa_Api::sanitize_phone( $phone ) ),
                number_format( $amount, 2 ),
                $checkout_request_id
            )
        );
        $order->save();

        // Reduce stock immediately; reverse if payment fails.
        wc_reduce_stock_levels( $order_id );
        WC()->cart->empty_cart();

        $this->log( "STK Push initiated for order #{$order_id}. CheckoutRequestID: {$checkout_request_id}" );

        return [
            'result'   => 'success',
            'redirect' => $this->get_return_url( $order ),
        ];
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Thank-you page & email
    // ─────────────────────────────────────────────────────────────────────────

    public function thankyou_page( int $order_id ): void {
        $instructions = $this->get_option( 'instructions' );
        if ( $instructions ) {
            echo '<section class="tupate-mpesa-instructions" style="margin-top:20px;">'
                . '<h3>' . esc_html__( 'M-Pesa Payment', 'tupate-mpesa' ) . '</h3>'
                . '<p>' . wp_kses_post( $instructions ) . '</p>'
                . '</section>';
        }

        $receipt = get_post_meta( $order_id, '_mpesa_receipt_number', true );
        if ( $receipt ) {
            echo '<p><strong>' . esc_html__( 'M-Pesa Receipt:', 'tupate-mpesa' ) . '</strong> '
                . esc_html( $receipt ) . '</p>';
        }
    }

    public function email_instructions( \WC_Order $order, bool $sent_to_admin, bool $plain_text = false ): void {
        if ( $order->get_payment_method() !== $this->id ) {
            return;
        }

        $instructions = $this->get_option( 'instructions' );
        if ( ! $instructions ) {
            return;
        }

        if ( $plain_text ) {
            echo "\n" . wp_strip_all_tags( $instructions ) . "\n\n";
        } else {
            echo '<h3>' . esc_html__( 'M-Pesa Payment', 'tupate-mpesa' ) . '</h3>';
            echo '<p>' . wp_kses_post( $instructions ) . '</p>';

            $receipt = $order->get_meta( '_mpesa_receipt_number' );
            if ( $receipt ) {
                echo '<p><strong>' . esc_html__( 'M-Pesa Receipt Number:', 'tupate-mpesa' ) . '</strong> '
                    . esc_html( $receipt ) . '</p>';
            }
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Helpers
    // ─────────────────────────────────────────────────────────────────────────

    private function make_api(): Tupate_Mpesa_Api {
        return new Tupate_Mpesa_Api(
            $this->get_option( 'consumer_key' ),
            $this->get_option( 'consumer_secret' ),
            $this->get_option( 'till_number' ),
            $this->get_option( 'passkey' ),
            $this->get_option( 'environment' ) !== 'production'
        );
    }

    /** WooCommerce REST API callback URL that Safaricom will POST to. */
    private function get_callback_url(): string {
        return add_query_arg(
            'wc-api',
            'tupate_mpesa_callback',
            trailingslashit( get_home_url() )
        );
    }

    private function log( string $message ): void {
        if ( $this->get_option( 'debug' ) === 'yes' ) {
            $logger = wc_get_logger();
            $logger->debug( $message, [ 'source' => 'tupate-mpesa' ] );
        }
    }
}
