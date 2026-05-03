<?php
/**
 * PP_Checkout_Template
 * Handles any PHP-level checkout page customisations beyond the template file.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class PP_Checkout_Template {

    public static function init() {
        // Remove WC default page title
        add_filter( 'the_title', [ __CLASS__, 'remove_checkout_title' ], 10, 2 );

        // Add Bank Transfer BSB / Account fields
        add_filter( 'woocommerce_checkout_fields', [ __CLASS__, 'add_bank_transfer_fields' ] );

        // Show BSB / Account in order admin
        add_action( 'woocommerce_admin_order_data_after_billing_address', [ __CLASS__, 'display_bank_fields_in_admin' ], 10, 1 );

        // Save custom fields
        add_action( 'woocommerce_checkout_update_order_meta', [ __CLASS__, 'save_bank_fields' ] );
    }

    public static function remove_checkout_title( $title, $id ) {
        if ( is_checkout() && get_the_ID() === $id ) return '';
        return $title;
    }

    public static function add_bank_transfer_fields( $fields ) {
        $fields['billing']['billing_bsb'] = [
            'type'        => 'text',
            'label'       => 'BSB',
            'placeholder' => '000-000',
            'required'    => false,
            'class'       => [ 'form-row-first' ],
            'priority'    => 120,
        ];
        $fields['billing']['billing_account_number'] = [
            'type'        => 'text',
            'label'       => 'Account Number',
            'placeholder' => 'Account number',
            'required'    => false,
            'class'       => [ 'form-row-last' ],
            'priority'    => 125,
        ];
        return $fields;
    }

    public static function save_bank_fields( $order_id ) {
        if ( ! empty( $_POST['billing_bsb'] ) ) {
            update_post_meta( $order_id, 'billing_bsb', sanitize_text_field( $_POST['billing_bsb'] ) );
        }
        if ( ! empty( $_POST['billing_account_number'] ) ) {
            update_post_meta( $order_id, 'billing_account_number', sanitize_text_field( $_POST['billing_account_number'] ) );
        }
    }

    public static function display_bank_fields_in_admin( $order ) {
        $bsb     = get_post_meta( $order->get_id(), 'billing_bsb', true );
        $account = get_post_meta( $order->get_id(), 'billing_account_number', true );
        if ( $bsb || $account ) {
            echo '<p><strong>BSB:</strong> ' . esc_html( $bsb ) . '</p>';
            echo '<p><strong>Account Number:</strong> ' . esc_html( $account ) . '</p>';
        }
    }
}

PP_Checkout_Template::init();