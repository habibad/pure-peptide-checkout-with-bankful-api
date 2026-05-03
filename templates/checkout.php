<?php
/**
 * Pure Peptides — Custom Checkout Template
 * Loaded automatically for all checkout pages by the plugin.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

$pp_opts        = get_option( 'pp_checkout_options', [] );
$countdown_mins = absint( $pp_opts['countdown_minutes'] ?? 5 );
$show_express   = ! isset( $pp_opts['show_express'] ) || $pp_opts['show_express'];
$countdown_secs = $countdown_mins * 60;
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php wp_title('|', true, 'right'); ?><?php bloginfo('name'); ?></title>
    <?php wp_head(); ?>
</head>
<body <?php body_class('pp-checkout-page'); ?>>

<!-- ── Fixed Top Countdown Banner ──────────────────── -->
<div class="pp-countdown-top-banner">
    <p>
        ⚡ Limited time offer! Complete your purchase within
        <span class="pp-timer-top" id="pp-countdown-top">
            <?php echo $countdown_mins; ?>:00
        </span>
        to maintain <strong>FREE Express Shipping</strong> with your order.
    </p>
</div>

<!-- ── Header ──────────────────────────────────────── -->
<header class="pp-checkout-header">
    <a href="<?php echo esc_url( home_url() ); ?>" class="pp-logo-link">
        <?php
        $logo_id  = get_theme_mod( 'custom_logo' );
        $logo_url = $logo_id ? wp_get_attachment_image_url( $logo_id, 'medium' ) : '';
        if ( $logo_url ) {
            echo '<img src="' . esc_url( $logo_url ) . '" alt="' . esc_attr( get_bloginfo('name') ) . '" class="pp-header-logo">';
        } else {
            echo '<span class="pp-logo-text">' . esc_html( get_bloginfo('name') ) . '</span>';
        }
        ?>
    </a>
    <a href="<?php echo esc_url( wc_get_page_permalink('shop') ); ?>" class="pp-go-to-shop">
        ← Go to Shop
    </a>
</header>

<!-- ── Main Layout ─────────────────────────────────── -->
<div class="pp-checkout-wrapper">

    <!-- ════════════════════ LEFT PANEL ════════════════ -->
    <div class="pp-checkout-left">

        <!-- Countdown banner -->
        <div class="pp-countdown-banner">
            <p>⚡ Limited time offer! Complete your purchase within
                <?php echo $countdown_mins; ?> minutes to maintain
                <strong>FREE Express Shipping</strong> with your purchase.
            </p>
            <div class="pp-timer" id="pp-countdown">
                <?php echo $countdown_mins; ?>:00
            </div>
        </div>

        <!-- ── Red-bordered checkout form box ──────── -->
        <div class="pp-form-box">

            <?php if ( $show_express ) : ?>
            <!-- Express Checkout -->
            <div class="pp-express-section">
                <h3>Express checkout</h3>
                <p>Skip the form and checkout faster with one of these options.</p>
                <button type="button"
                        class="pp-apple-pay-btn"
                        onclick="document.querySelector('.wc-block-components-express-payment__event-buttons button')?.click()">
                    <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" fill="white" width="20" height="20">
                        <path d="M18.71 19.5c-.83 1.24-1.71 2.45-3.05 2.47-1.34.03-1.77-.79-3.29-.79-1.53 0-2 .77-3.27.82-1.31.05-2.3-1.32-3.14-2.53C4.25 17 2.94 12.45 4.7 9.39c.87-1.52 2.43-2.48 4.12-2.51 1.28-.02 2.5.87 3.29.87.78 0 2.26-1.07 3.8-.91.65.03 2.47.26 3.64 1.98-.09.06-2.17 1.28-2.15 3.81.03 3.02 2.65 4.03 2.68 4.04-.03.07-.42 1.44-1.38 2.83M13 3.5c.73-.83 1.94-1.46 2.94-1.5.13 1.17-.34 2.35-1.04 3.19-.69.85-1.83 1.51-2.95 1.42-.15-1.15.41-2.35 1.05-3.11z"/>
                    </svg>
                    Pay with Apple Pay
                </button>
                <div class="pp-or-divider">OR</div>
            </div>
            <?php endif; ?>

            <!-- WooCommerce Checkout Block / Shortcode -->
            <div class="pp-woo-form-wrap">
                <?php
                if ( have_posts() ) {
                    while ( have_posts() ) {
                        the_post();
                        the_content();
                    }
                } else {
                    echo do_shortcode( '[woocommerce_checkout]' );
                }
                ?>
            </div>

        </div><!-- /.pp-form-box -->

        <span class="pp-secure-note">🔒 Secure checkout powered by TagadaPay</span>

    </div><!-- /.pp-checkout-left -->


    <!-- ════════════════════ RIGHT PANEL ═══════════════ -->
    <div class="pp-checkout-right">

        <h2 class="pp-order-title">Order summary</h2>
        <p class="pp-order-subtitle">Review your items and total before completing your purchase.</p>

        <!-- Cart Items -->
        <div class="pp-cart-items" id="pp-cart-items">
            <?php
            if ( WC()->cart ) :
                foreach ( WC()->cart->get_cart() as $cart_item ) :
                    $product = $cart_item['data'];
                    $qty     = $cart_item['quantity'];
                    $price   = WC()->cart->get_product_price( $product );
                    $img_id  = $product->get_image_id();
                    $img_url = $img_id
                        ? wp_get_attachment_image_url( $img_id, 'thumbnail' )
                        : wc_placeholder_img_src();
                    ?>
                    <div class="pp-order-item">
                        <div class="pp-order-item-img">
                            <img src="<?php echo esc_url( $img_url ); ?>"
                                 alt="<?php echo esc_attr( $product->get_name() ); ?>">
                            <span class="pp-order-item-badge"><?php echo intval( $qty ); ?></span>
                        </div>
                        <div class="pp-order-item-info">
                            <div class="pp-order-item-name"><?php echo esc_html( $product->get_name() ); ?></div>
                            <?php
                            $variation = $cart_item['variation'] ?? [];
                            if ( ! empty( $variation ) ) {
                                $attrs = implode( ', ', array_values( $variation ) );
                                echo '<div class="pp-order-item-sub">' . esc_html( $attrs ) . '</div>';
                            }
                            ?>
                        </div>
                        <div class="pp-order-item-price"><?php echo $price; ?></div>
                    </div>
                    <?php
                endforeach;
            endif;
            ?>
        </div>

        <!-- Coupon Code -->
        <div class="pp-coupon-row">
            <input type="text"
                   id="pp-coupon-code"
                   placeholder="Discount code"
                   autocomplete="off">
            <button type="button" id="pp-apply-coupon">Apply</button>
        </div>
        <div id="pp-coupon-msg" class="pp-coupon-msg" style="display:none;"></div>

        <!-- Totals -->
        <?php if ( WC()->cart ) : ?>
        <div class="pp-totals" id="pp-totals">
            <div class="pp-totals-row">
                <span>Subtotal &ndash;
                    <?php echo WC()->cart->get_cart_contents_count(); ?> items
                </span>
                <span class="pp-val" id="pp-subtotal">
                    <?php echo wc_price( WC()->cart->get_subtotal() ); ?>
                </span>
            </div>
            <div class="pp-totals-row">
                <span>Shipping</span>
                <span class="pp-val" id="pp-shipping">
                    <?php
                    $shipping = WC()->cart->get_shipping_total();
                    echo $shipping == 0
                        ? '<span class="pp-free-shipping">Free</span>'
                        : wc_price( $shipping );
                    ?>
                </span>
            </div>
            <div class="pp-totals-row">
                <span>Estimated taxes</span>
                <span class="pp-val" id="pp-taxes">
                    <?php echo wc_price( WC()->cart->get_taxes_total() ); ?>
                </span>
            </div>
            <?php if ( WC()->cart->get_discount_total() > 0 ) : ?>
            <div class="pp-totals-row pp-discount-row" id="pp-discount-row">
                <span>Discount</span>
                <span class="pp-val pp-discount-val" id="pp-discount">
                    &minus;<?php echo wc_price( WC()->cart->get_discount_total() ); ?>
                </span>
            </div>
            <?php endif; ?>
            <div class="pp-totals-total">
                <span class="pp-totals-total-label">
                    Total
                    <span class="pp-currency-note"><?php echo get_woocommerce_currency(); ?></span>
                </span>
                <span id="pp-total">
                    <?php echo wc_price( WC()->cart->get_total('') ); ?>
                </span>
            </div>
        </div>
        <?php endif; ?>

        <!-- Why Choose Us -->
        <div class="pp-trust-section">
            <h3>Why choose us?</h3>
            <div class="pp-trust-card">
                <div class="pp-trust-item">
                    <div class="pp-trust-icon">🎧</div>
                    <div>
                        <div class="pp-trust-item-title">Customer Service</div>
                        <div class="pp-trust-item-desc">We answer your questions Monday to Friday from 9am to 6pm.</div>
                    </div>
                </div>
                <div class="pp-trust-item">
                    <div class="pp-trust-icon">🛡️</div>
                    <div>
                        <div class="pp-trust-item-title">30-Day Money Back Guarantee</div>
                        <div class="pp-trust-item-desc">Not satisfied? Easy refund with no conditions. Your satisfaction is our priority.</div>
                    </div>
                </div>
                <div class="pp-trust-item">
                    <div class="pp-trust-icon">📦</div>
                    <div>
                        <div class="pp-trust-item-title">48h Shipping</div>
                        <div class="pp-trust-item-desc">Get ultra-fast shipping with tracking in just 48 hours.</div>
                    </div>
                </div>
            </div>
        </div>

    </div><!-- /.pp-checkout-right -->

</div><!-- /.pp-checkout-wrapper -->

<!-- ── Footer ──────────────────────────────────────── -->
<footer class="pp-checkout-footer">
    <a href="<?php echo esc_url( get_privacy_policy_url() ); ?>">Privacy Policy</a>
    <a href="<?php echo esc_url( home_url('/terms-of-service') ); ?>">Terms of Service</a>
    <a href="<?php echo esc_url( home_url('/refund-policy') ); ?>">Refund Policy</a>
    <a href="<?php echo esc_url( home_url('/shipping-policy') ); ?>">Shipping Policy</a>
    <a href="<?php echo esc_url( home_url('/payment-methods') ); ?>">Payment Methods</a>
</footer>

<script>
/* Pass PHP data to inline JS before external script loads */
window.ppCheckoutInline = {
    countdownSecs: <?php echo intval($countdown_secs); ?>,
    ajaxUrl: '<?php echo esc_js( admin_url('admin-ajax.php') ); ?>',
    nonce:   '<?php echo esc_js( wp_create_nonce('pp_checkout_nonce') ); ?>'
};
</script>

<?php wp_footer(); ?>
</body>
</html>