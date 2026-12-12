<?php
/**
 * Tattvah Checkout Handler Module
 * Enforces Online-Only payment policy (COD disabled).
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * AJAX: Legacy COD endpoint explicitly blocked per online-only payment policy.
 */
function tattvah_ajax_place_cod_order()
{
    check_ajax_referer('tattvah_checkout_nonce', 'nonce');
    wp_send_json_error(array(
        'message' => 'Cash on Delivery is currently unavailable. Please complete your order using UPI, Card, or NetBanking.',
    ));
}
add_action('wp_ajax_tattvah_place_cod_order', 'tattvah_ajax_place_cod_order');
add_action('wp_ajax_nopriv_tattvah_place_cod_order', 'tattvah_ajax_place_cod_order');
