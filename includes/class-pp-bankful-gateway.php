<?php
/**
 * PP_Bankful_Gateway — WooCommerce Payment Gateway for Bankful
 *
 * Flow:
 *  1. Customer fills checkout form and clicks "Complete order".
 *  2. WC calls process_payment().
 *  3. We POST to Bankful hosted-page-pay API with card data + order info.
 *  4. On success → mark order as processing, clear cart, redirect to thank-you.
 *  5. On failure → show WC error notice.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class PP_Bankful_Gateway extends WC_Payment_Gateway {

    /* ── Bankful endpoint constants ──────────────────── */
    const API_BASE = 'https://api-dev1.bankfulportal.com/front-calls/go-in/hosted-page-pay';
    const API_PATH = '/api/transaction/api';

    public function __construct() {
        $this->id                 = 'pp_bankful';
        $this->icon               = PP_CHECKOUT_URL . 'assets/images/bankful-logo.png';
        $this->has_fields         = true;          // show card fields on checkout
        $this->method_title       = 'Bankful (Credit / Debit Card)';
        $this->method_description = 'Accept Visa, Mastercard and Amex via Bankful.';
        $this->supports           = [ 'products' ];

        $this->init_form_fields();
        $this->init_settings();

        // Readable properties
        $this->title       = $this->get_option( 'title',    'Credit / Debit Card' );
        $this->description = $this->get_option( 'description', 'Pay securely with your card via Bankful.' );
        $this->enabled     = $this->get_option( 'enabled' );
        $this->api_username = $this->get_option( 'api_username' );
        $this->api_password = $this->get_option( 'api_password' );

        add_action(
            'woocommerce_update_options_payment_gateways_' . $this->id,
            [ $this, 'process_admin_options' ]
        );
    }

    /* ── Admin Settings Fields ───────────────────────── */
    public function init_form_fields() {
        $this->form_fields = [
            'enabled' => [
                'title'   => 'Enable / Disable',
                'type'    => 'checkbox',
                'label'   => 'Enable Bankful payment gateway',
                'default' => 'yes',
            ],
            'title' => [
                'title'       => 'Title',
                'type'        => 'text',
                'description' => 'Shown to the customer at checkout.',
                'default'     => 'Credit / Debit Card',
                'desc_tip'    => true,
            ],
            'description' => [
                'title'       => 'Description',
                'type'        => 'textarea',
                'description' => 'Shown below the title.',
                'default'     => 'Pay securely with your card via Bankful.',
            ],
            'api_username' => [
                'title'       => 'API Username',
                'type'        => 'text',
                'description' => 'Your Bankful API username.',
                'default'     => '',
                'desc_tip'    => true,
            ],
            'api_password' => [
                'title'       => 'API Password',
                'type'        => 'password',
                'description' => 'Your Bankful API password.',
                'default'     => '',
                'desc_tip'    => true,
            ],
        ];
    }

    /* ── Card Fields HTML ────────────────────────────── */
    public function payment_fields() {
        ?>
        <div class="pp-bankful-fields">
            <?php if ( $this->description ) : ?>
                <p class="pp-bankful-desc"><?php echo esc_html( $this->description ); ?></p>
            <?php endif; ?>

            <div class="pp-bankful-field-group">
                <label for="pp_card_number">Card Number <span class="required">*</span></label>
                <div class="pp-card-number-wrap">
                    <input type="tel"
                           id="pp_card_number"
                           name="pp_card_number"
                           class="pp-bankful-input"
                           placeholder="1234 5678 9012 3456"
                           maxlength="19"
                           autocomplete="cc-number"
                           inputmode="numeric">
                    <span class="pp-card-brand" id="pp-card-brand-icon">💳</span>
                </div>
            </div>

            <div class="pp-bankful-row">
                <div class="pp-bankful-field-group">
                    <label for="pp_card_expiry">Expiry (MM / YY) <span class="required">*</span></label>
                    <input type="tel"
                           id="pp_card_expiry"
                           name="pp_card_expiry"
                           class="pp-bankful-input"
                           placeholder="MM / YY"
                           maxlength="7"
                           autocomplete="cc-exp"
                           inputmode="numeric">
                </div>
                <div class="pp-bankful-field-group">
                    <label for="pp_card_cvc">Security Code <span class="required">*</span></label>
                    <div class="pp-card-number-wrap">
                        <input type="tel"
                               id="pp_card_cvc"
                               name="pp_card_cvc"
                               class="pp-bankful-input"
                               placeholder="CVV"
                               maxlength="4"
                               autocomplete="cc-csc"
                               inputmode="numeric">
                        <span class="pp-card-brand">🔒</span>
                    </div>
                </div>
            </div>

            <div class="pp-bankful-field-group">
                <label for="pp_card_name">Name on Card <span class="required">*</span></label>
                <input type="text"
                       id="pp_card_name"
                       name="pp_card_name"
                       class="pp-bankful-input"
                       placeholder="JOHN SMITH"
                       autocomplete="cc-name">
            </div>

            <div class="pp-card-logos">
                <img src="<?php echo PP_CHECKOUT_URL; ?>assets/images/visa.svg"       alt="Visa"       title="Visa">
                <img src="<?php echo PP_CHECKOUT_URL; ?>assets/images/mastercard.svg"  alt="Mastercard" title="Mastercard">
                <img src="<?php echo PP_CHECKOUT_URL; ?>assets/images/amex.svg"        alt="Amex"       title="Amex">
            </div>
        </div>
        <?php
    }

    /* ── Client-side Validation ──────────────────────── */
    public function validate_fields() {
        $number = sanitize_text_field( $_POST['pp_card_number'] ?? '' );
        $expiry = sanitize_text_field( $_POST['pp_card_expiry'] ?? '' );
        $cvc    = sanitize_text_field( $_POST['pp_card_cvc']    ?? '' );
        $name   = sanitize_text_field( $_POST['pp_card_name']   ?? '' );

        $valid = true;

        $number_clean = preg_replace( '/\D/', '', $number );
        if ( strlen( $number_clean ) < 13 || strlen( $number_clean ) > 19 ) {
            wc_add_notice( 'Please enter a valid card number.', 'error' );
            $valid = false;
        }

        if ( ! preg_match( '/^\d{2}\s*\/\s*\d{2}$/', $expiry ) ) {
            wc_add_notice( 'Please enter a valid expiry date (MM / YY).', 'error' );
            $valid = false;
        } else {
            [ $month, $year ] = array_map( 'trim', explode( '/', $expiry ) );
            $exp_ts = mktime( 0, 0, 0, intval( $month ) + 1, 1, 2000 + intval( $year ) );
            if ( $exp_ts < time() ) {
                wc_add_notice( 'Your card has expired.', 'error' );
                $valid = false;
            }
        }

        $cvc_clean = preg_replace( '/\D/', '', $cvc );
        if ( strlen( $cvc_clean ) < 3 || strlen( $cvc_clean ) > 4 ) {
            wc_add_notice( 'Please enter a valid CVV.', 'error' );
            $valid = false;
        }

        if ( empty( $name ) ) {
            wc_add_notice( 'Please enter the name on your card.', 'error' );
            $valid = false;
        }

        return $valid;
    }

    /* ── Process Payment ─────────────────────────────── */
    public function process_payment( $order_id ) {
        $order = wc_get_order( $order_id );

        // Pull card data from POST
        $raw_number = sanitize_text_field( $_POST['pp_card_number'] ?? '' );
        $raw_expiry = sanitize_text_field( $_POST['pp_card_expiry'] ?? '' );
        $raw_cvc    = sanitize_text_field( $_POST['pp_card_cvc']    ?? '' );
        $card_name  = sanitize_text_field( $_POST['pp_card_name']   ?? '' );

        $card_number = preg_replace( '/\D/', '', $raw_number );
        $cvc         = preg_replace( '/\D/', '', $raw_cvc );

        // Parse MM/YY
        [ $exp_month, $exp_year ] = array_map( 'trim', explode( '/', $raw_expiry ) );
        $exp_year_full = '20' . $exp_year;          // "2028"

        // Detect card type
        $card_type = $this->detect_card_type( $card_number );

        // Build Bankful payload
        $amount       = number_format( (float) $order->get_total(), 2, '.', '' );
        $currency     = get_woocommerce_currency();
        $order_number = (string) $order->get_order_number();

        $payload = [
            'username'        => $this->api_username,
            'password'        => $this->api_password,
            'amount'          => $amount,
            'currency'        => $currency,
            'orderId'         => $order_number,
            'description'     => 'Order #' . $order_number . ' — ' . get_bloginfo( 'name' ),
            'firstName'       => $order->get_billing_first_name(),
            'lastName'        => $order->get_billing_last_name(),
            'email'           => $order->get_billing_email(),
            'phone'           => $order->get_billing_phone(),
            'address'         => $order->get_billing_address_1(),
            'address2'        => $order->get_billing_address_2(),
            'city'            => $order->get_billing_city(),
            'state'           => $order->get_billing_state(),
            'zip'             => $order->get_billing_postcode(),
            'country'         => $order->get_billing_country(),
            'cardNumber'      => $card_number,
            'cardType'        => $card_type,
            'expirationMonth' => str_pad( $exp_month, 2, '0', STR_PAD_LEFT ),
            'expirationYear'  => $exp_year_full,
            'cvv'             => $cvc,
            'nameOnCard'      => $card_name,
            'ipAddress'       => $this->get_client_ip(),
            'userAgent'       => $_SERVER['HTTP_USER_AGENT'] ?? '',
        ];

        // Make API request
        $response = $this->call_bankful_api( $payload );

        if ( is_wp_error( $response ) ) {
            wc_add_notice( 'Payment error: ' . $response->get_error_message(), 'error' );
            return [ 'result' => 'fail' ];
        }

        $body   = json_decode( wp_remote_retrieve_body( $response ), true );
        $status = intval( wp_remote_retrieve_response_code( $response ) );

        // Log full response for debugging (admin only, never card data)
        $this->log( 'Bankful response [Order #' . $order_id . ']: ' . wp_json_encode( $body ) );

        if ( $status === 200 && ! empty( $body['status'] ) && strtolower( $body['status'] ) === 'approved' ) {
            // ✅ Payment approved
            $transaction_id = $body['transactionId'] ?? $body['transaction_id'] ?? '';

            $order->payment_complete( $transaction_id );
            $order->add_order_note(
                sprintf(
                    'Bankful payment approved. Transaction ID: %s | Amount: %s %s',
                    $transaction_id,
                    $amount,
                    $currency
                )
            );

            // Store transaction meta
            $order->update_meta_data( '_bankful_transaction_id', $transaction_id );
            $order->update_meta_data( '_bankful_response',       wp_json_encode( $body ) );
            $order->save();

            // Clear cart
            WC()->cart->empty_cart();

            return [
                'result'   => 'success',
                'redirect' => $this->get_return_url( $order ),
            ];

        } else {
            // ❌ Payment declined
            $decline_reason = $body['message'] ?? $body['responseMessage'] ?? $body['error'] ?? 'Your card was declined. Please try another card or contact your bank.';

            $order->update_status( 'failed', 'Bankful declined: ' . $decline_reason );
            wc_add_notice( 'Payment declined: ' . esc_html( $decline_reason ), 'error' );

            return [ 'result' => 'fail' ];
        }
    }

    /* ── Bankful API Call ────────────────────────────── */
    private function call_bankful_api( array $payload ) {
        $url = rtrim( self::API_BASE, '/' ) . self::API_PATH;

        return wp_remote_post( $url, [
            'method'    => 'POST',
            'timeout'   => 45,
            'headers'   => [
                'Content-Type' => 'application/json',
                'Accept'       => 'application/json',
            ],
            'body'      => wp_json_encode( $payload ),
            'sslverify' => true,
        ] );
    }

    /* ── Helpers ─────────────────────────────────────── */
    private function detect_card_type( string $number ): string {
        if ( preg_match( '/^4/', $number ) )                         return 'VISA';
        if ( preg_match( '/^5[1-5]/', $number ) )                   return 'MASTERCARD';
        if ( preg_match( '/^3[47]/', $number ) )                    return 'AMEX';
        if ( preg_match( '/^6(?:011|5)/', $number ) )               return 'DISCOVER';
        return 'UNKNOWN';
    }

    private function get_client_ip(): string {
        foreach ( [ 'HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR' ] as $key ) {
            if ( ! empty( $_SERVER[ $key ] ) ) {
                return explode( ',', sanitize_text_field( $_SERVER[ $key ] ) )[0];
            }
        }
        return '0.0.0.0';
    }

    private function log( string $message ): void {
        if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
            $logger  = wc_get_logger();
            $context = [ 'source' => 'pp-bankful' ];
            $logger->info( $message, $context );
        }
    }
}