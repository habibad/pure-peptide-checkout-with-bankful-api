<?php
/**
 * PP_Admin_Settings — adds a top-level admin menu for plugin-wide settings.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class PP_Admin_Settings {

    public static function init() {
        add_action( 'admin_menu', [ __CLASS__, 'register_menu' ] );
        add_action( 'admin_init', [ __CLASS__, 'register_settings' ] );
        add_action( 'admin_enqueue_scripts', [ __CLASS__, 'enqueue_admin_styles' ] );
    }

    public static function register_menu() {
        add_menu_page(
            'Pure Peptides Checkout',
            'PP Checkout',
            'manage_options',
            'pp-checkout-settings',
            [ __CLASS__, 'render_page' ],
            'dashicons-cart',
            56
        );
    }

    public static function register_settings() {
        register_setting( 'pp_checkout_settings', 'pp_checkout_options', [
            'sanitize_callback' => [ __CLASS__, 'sanitize_options' ],
        ] );

        add_settings_section(
            'pp_checkout_general',
            'General Settings',
            null,
            'pp-checkout-settings'
        );

        add_settings_field(
            'countdown_minutes',
            'Countdown Timer (minutes)',
            [ __CLASS__, 'field_countdown_minutes' ],
            'pp-checkout-settings',
            'pp_checkout_general'
        );

        add_settings_field(
            'show_apple_pay',
            'Show Express Checkout Section',
            [ __CLASS__, 'field_show_apple_pay' ],
            'pp-checkout-settings',
            'pp_checkout_general'
        );

        add_settings_field(
            'trust_badge_1_title',
            'Trust Badge 1 Title',
            [ __CLASS__, 'field_trust_1_title' ],
            'pp-checkout-settings',
            'pp_checkout_general'
        );

        add_settings_field(
            'trust_badge_1_desc',
            'Trust Badge 1 Description',
            [ __CLASS__, 'field_trust_1_desc' ],
            'pp-checkout-settings',
            'pp_checkout_general'
        );
    }

    public static function sanitize_options( $input ) {
        $clean = [];
        $clean['countdown_minutes'] = absint( $input['countdown_minutes'] ?? 5 );
        $clean['show_express']      = ! empty( $input['show_express'] ) ? 1 : 0;
        $clean['trust_1_title']     = sanitize_text_field( $input['trust_1_title'] ?? '' );
        $clean['trust_1_desc']      = sanitize_textarea_field( $input['trust_1_desc'] ?? '' );
        return $clean;
    }

    private static function opts() {
        return get_option( 'pp_checkout_options', [
            'countdown_minutes' => 5,
            'show_express'      => 1,
            'trust_1_title'     => 'Customer Service',
            'trust_1_desc'      => 'We answer your questions Monday to Friday from 9am to 6pm.',
        ] );
    }

    public static function field_countdown_minutes() {
        $opts = self::opts();
        echo '<input type="number" min="1" max="60" name="pp_checkout_options[countdown_minutes]" value="' . esc_attr( $opts['countdown_minutes'] ) . '" class="small-text"> minutes';
    }

    public static function field_show_apple_pay() {
        $opts = self::opts();
        echo '<input type="checkbox" name="pp_checkout_options[show_express]" value="1" ' . checked( 1, $opts['show_express'], false ) . '> Show the Express Checkout / Apple Pay section';
    }

    public static function field_trust_1_title() {
        $opts = self::opts();
        echo '<input type="text" name="pp_checkout_options[trust_1_title]" value="' . esc_attr( $opts['trust_1_title'] ) . '" class="regular-text">';
    }

    public static function field_trust_1_desc() {
        $opts = self::opts();
        echo '<textarea name="pp_checkout_options[trust_1_desc]" class="large-text" rows="2">' . esc_textarea( $opts['trust_1_desc'] ) . '</textarea>';
    }

    public static function render_page() {
        if ( ! current_user_can( 'manage_options' ) ) return;
        ?>
        <div class="wrap pp-admin-wrap">
            <h1>
                <span class="pp-admin-logo">💊</span>
                Pure Peptides Checkout Settings
            </h1>

            <div class="pp-admin-tabs">
                <a href="<?php echo admin_url( 'admin.php?page=pp-checkout-settings' ); ?>" class="pp-tab active">General</a>
                <a href="<?php echo admin_url( 'admin.php?page=wc-settings&tab=checkout&section=pp_bankful' ); ?>" class="pp-tab">Bankful Gateway</a>
            </div>

            <form method="post" action="options.php">
                <?php
                settings_fields( 'pp_checkout_settings' );
                do_settings_sections( 'pp-checkout-settings' );
                submit_button( 'Save Settings' );
                ?>
            </form>

            <div class="pp-admin-info">
                <h2>Bankful API Info</h2>
                <table class="widefat fixed striped">
                    <tbody>
                        <tr><td><strong>API Base URL</strong></td><td>https://api-dev1.bankfulportal.com/front-calls/go-in/hosted-page-pay</td></tr>
                        <tr><td><strong>API Path</strong></td><td>/api/transaction/api</td></tr>
                        <tr><td><strong>Sandbox Portal</strong></td><td><a href="https://merchant-dev1.bankfulportal.com/" target="_blank">merchant-dev1.bankfulportal.com</a></td></tr>
                    </tbody>
                </table>
                <p style="margin-top:12px;color:#666;">Configure API credentials under <a href="<?php echo admin_url( 'admin.php?page=wc-settings&tab=checkout&section=pp_bankful' ); ?>">WooCommerce → Settings → Payments → Bankful</a>.</p>
            </div>
        </div>
        <?php
    }

    public static function enqueue_admin_styles( $hook ) {
        if ( $hook !== 'toplevel_page_pp-checkout-settings' ) return;
        echo '
        <style>
        .pp-admin-wrap h1 { display:flex; align-items:center; gap:10px; }
        .pp-admin-logo { font-size:28px; }
        .pp-admin-tabs { display:flex; gap:4px; margin:16px 0 20px; border-bottom:2px solid #e0e0e0; padding-bottom:0; }
        .pp-tab { padding:8px 18px; border-radius:6px 6px 0 0; background:#f0f0f0; color:#555; text-decoration:none; font-size:13px; font-weight:600; border:1px solid #e0e0e0; border-bottom:none; }
        .pp-tab.active { background:#c9a84c; color:#fff; border-color:#c9a84c; }
        .pp-tab:hover:not(.active) { background:#e8e8e8; color:#1a1a1a; }
        .pp-admin-info { margin-top:32px; }
        .pp-admin-info h2 { font-size:16px; margin-bottom:12px; }
        </style>';
    }
}

PP_Admin_Settings::init();