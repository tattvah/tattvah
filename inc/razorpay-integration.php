<?php
/**
 * Tattvah Razorpay Payment Gateway Module
 * - Pre-creates locked pending order before Razorpay checkout
 * - Verifies HMAC-SHA256 signature AND Razorpay Payments API amount/status
 * - Prevents replay attacks & TOCTOU cart tampering
 * - Provides REST webhook endpoint for dropped browser callbacks
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Retrieve Razorpay credentials strictly from wp-config.php constants.
 *
 * @return array
 */
function tattvah_get_razorpay_credentials()
{
    $key_id = defined('TATTVAH_RAZORPAY_KEY_ID') ? trim((string) TATTVAH_RAZORPAY_KEY_ID) : '';
    $key_secret = defined('TATTVAH_RAZORPAY_KEY_SECRET') ? trim((string) TATTVAH_RAZORPAY_KEY_SECRET) : '';
    $webhook_secret = defined('TATTVAH_RAZORPAY_WEBHOOK_SECRET') ? trim((string) TATTVAH_RAZORPAY_WEBHOOK_SECRET) : '';

    $is_configured = (
        $key_id !== '' &&
        $key_secret !== '' &&
        strpos($key_id, 'YOUR_') === false &&
        strpos($key_secret, 'YOUR_') === false
    );

    return array(
        'key_id'         => $key_id,
        'key_secret'     => $key_secret,
        'webhook_secret' => $webhook_secret,
        'is_configured'  => $is_configured,
    );
}

/**
 * Perform an authenticated HTTP request to the Razorpay REST API.
 *
 * @param string     $endpoint Relative API path (e.g., '/orders').
 * @param string     $method   HTTP method ('GET', 'POST').
 * @param array|null $payload  Optional JSON request body.
 * @return array|WP_Error
 */
function tattvah_razorpay_api_request($endpoint, $method = 'GET', $payload = null)
{
    $creds = tattvah_get_razorpay_credentials();
    if (!$creds['is_configured']) {
        return new WP_Error('razorpay_not_configured', 'Razorpay API Secret is not configured in wp-config.php yet.');
    }

    $url = 'https://api.razorpay.com/v1' . $endpoint;
    $args = array(
        'method'  => strtoupper($method),
        'headers' => array(
            'Authorization' => 'Basic ' . base64_encode($creds['key_id'] . ':' . $creds['key_secret']),
            'Content-Type'  => 'application/json',
        ),
        'timeout' => 20,
    );

    if ($payload !== null) {
        $args['body'] = wp_json_encode($payload);
    }

    $response = wp_remote_request($url, $args);
    if (is_wp_error($response)) {
        return $response;
    }

    $status_code = wp_remote_retrieve_response_code($response);
    $body = json_decode(wp_remote_retrieve_body($response), true);

    if ($status_code < 200 || $status_code >= 300) {
        $err_msg = isset($body['error']['description']) ? $body['error']['description'] : 'Razorpay API request failed (HTTP ' . $status_code . ').';
        return new WP_Error('razorpay_api_error', $err_msg, array('status' => $status_code, 'body' => $body));
    }

    return is_array($body) ? $body : array();
}

/**
 * Enqueue Razorpay Checkout.js and localized checkout configuration on /checkout/.
 */
function tattvah_enqueue_checkout_assets()
{
    if (!is_page('checkout')) {
        return;
    }

    wp_enqueue_script('razorpay-checkout', 'https://checkout.razorpay.com/v1/checkout.js', array(), null, false);

    $creds = tattvah_get_razorpay_credentials();
    $shipping_rules = function_exists('tattvah_get_shipping_rules') ? tattvah_get_shipping_rules() : array('threshold' => 700, 'flat_fee' => 70);
    $config = array(
        'ajax_url'                => admin_url('admin-ajax.php'),
        'nonce'                   => wp_create_nonce('tattvah_checkout_nonce'),
        'razorpay_key_id'         => $creds['key_id'],
        'store_name'              => 'Tattvah',
        'brand_color'             => '#174C3C',
        'free_shipping_threshold' => $shipping_rules['threshold'],
        'flat_shipping_fee'       => $shipping_rules['flat_fee'],
    );

    wp_register_script('tattvah-checkout-config', '', array(), null, false);
    wp_enqueue_script('tattvah-checkout-config');
    wp_add_inline_script('tattvah-checkout-config', 'window.tattvahCheckoutConfig = ' . wp_json_encode($config) . ';', 'before');
}
add_action('wp_enqueue_scripts', 'tattvah_enqueue_checkout_assets');

/**
 * AJAX: Validate checkout form + server cart, create pending WP order, and create Razorpay Order.
 */
function tattvah_ajax_create_razorpay_order()
{
    check_ajax_referer('tattvah_checkout_nonce', 'nonce');

    $creds = tattvah_get_razorpay_credentials();
    if (!$creds['is_configured']) {
        wp_send_json_error(array(
            'message' => 'Online payment gateway is awaiting API Secret configuration. Please configure TATTVAH_RAZORPAY_KEY_SECRET in wp-config.php.',
        ));
    }

    $customer = tattvah_validate_checkout_customer($_POST);
    if (is_wp_error($customer)) {
        wp_send_json_error(array('message' => $customer->get_error_message()));
    }

    if ($customer['payment_method'] === 'cod') {
        wp_send_json_error(array('message' => 'Cash on Delivery is unavailable. Please pay online via UPI, Card, or NetBanking.'));
    }

    // Real-time Shiprocket pincode serviceability guard BEFORE initiating payment
    if (function_exists('tattvah_shiprocket_check_serviceability')) {
        $target_pin = $customer['ship_to_different'] ? $customer['shipping_postcode'] : $customer['billing_postcode'];
        $srv_check = tattvah_shiprocket_check_serviceability($target_pin);
        if (!$srv_check['serviceable']) {
            wp_send_json_error(array('message' => $srv_check['message']));
        }
    }

    $raw_cart = isset($_POST['cart']) ? json_decode(wp_unslash($_POST['cart']), true) : array();
    $cart = tattvah_calculate_server_cart($raw_cart);
    if (is_wp_error($cart)) {
        wp_send_json_error(array('message' => $cart->get_error_message()));
    }

    $is_penny_test = tattvah_is_penny_test_email($customer['billing_email']);
    $amount_in_paise = $is_penny_test ? 100 : intval(round($cart['total'] * 100));

    if ($amount_in_paise < 100) {
        wp_send_json_error(array('message' => 'Order total must be at least Rs. 1 for online payment.'));
    }

    // Pre-create WP order in Pending Payment state so webhook or callback can finalize safely
    $created = tattvah_insert_order_post($customer, $cart, 'Pending Payment', 'Pending Payment', $is_penny_test);
    if (is_wp_error($created)) {
        wp_send_json_error(array('message' => $created->get_error_message()));
    }

    $order_id  = $created['order_id'];
    $order_num = $created['order_num'];
    $order_key = $created['order_key'];

    $rzp_order = tattvah_razorpay_api_request('/orders', 'POST', array(
        'amount'          => $amount_in_paise,
        'currency'        => 'INR',
        'receipt'         => $order_num,
        'payment_capture' => 1,
        'notes'           => array(
            'wp_order_id' => (string) $order_id,
            'order_num'   => $order_num,
            'penny_test'  => $is_penny_test ? 'true' : 'false',
        ),
    ));

    if (is_wp_error($rzp_order) || empty($rzp_order['id'])) {
        $err_msg = is_wp_error($rzp_order) ? $rzp_order->get_error_message() : 'Unable to initiate Razorpay order.';
        update_post_meta($order_id, '_payment_status', 'Gateway Init Failed');
        update_post_meta($order_id, '_order_status', 'Payment Failed');
        update_post_meta($order_id, '_payment_error', $err_msg);
        error_log('[Tattvah Razorpay] Order create failed for WP Order #' . $order_id . ': ' . $err_msg);
        wp_send_json_error(array('message' => $err_msg));
    }

    $razorpay_order_id = sanitize_text_field($rzp_order['id']);
    update_post_meta($order_id, '_razorpay_order_id', $razorpay_order_id);
    update_post_meta($order_id, '_razorpay_expected_paise', $amount_in_paise);

    wp_send_json_success(array(
        'wp_order_id'       => $order_id,
        'order_num'         => $order_num,
        'order_key'         => $order_key,
        'razorpay_order_id' => $razorpay_order_id,
        'key_id'            => $creds['key_id'],
        'amount'            => $amount_in_paise,
        'currency'          => 'INR',
        'is_penny_test'     => $is_penny_test,
    ));
}
add_action('wp_ajax_tattvah_create_razorpay_order', 'tattvah_ajax_create_razorpay_order');
add_action('wp_ajax_nopriv_tattvah_create_razorpay_order', 'tattvah_ajax_create_razorpay_order');

/**
 * Verify and finalize a paid Razorpay order (shared by AJAX callback and Webhook).
 *
 * @param int    $order_id            WordPress order post ID.
 * @param string $razorpay_order_id   Razorpay order ID.
 * @param string $razorpay_payment_id Razorpay payment ID.
 * @param string $signature           HMAC signature (required when !$from_webhook).
 * @param string $order_key           Secret order ownership key (required when !$from_webhook).
 * @param bool   $from_webhook        True when invoked by verified Razorpay webhook.
 * @return array|WP_Error
 */
function tattvah_finalize_razorpay_order($order_id, $razorpay_order_id, $razorpay_payment_id, $signature = '', $order_key = '', $from_webhook = false)
{
    $order = get_post($order_id);
    if (!$order || $order->post_type !== 'order') {
        return new WP_Error('invalid_order', 'Order record not found.');
    }

    if (!$from_webhook) {
        $stored_key = (string) get_post_meta($order_id, '_tattvah_order_key', true);
        if ($stored_key === '' || $order_key === '' || !hash_equals($stored_key, $order_key)) {
            return new WP_Error('unauthorized_order', 'Order verification token mismatch.');
        }
    }

    $stored_rzp_order_id = (string) get_post_meta($order_id, '_razorpay_order_id', true);
    if ($stored_rzp_order_id === '' || !hash_equals($stored_rzp_order_id, $razorpay_order_id)) {
        return new WP_Error('order_mismatch', 'Razorpay Order ID mismatch.');
    }

    $order_num = (string) get_post_meta($order_id, '_tattvah_order_num', true);
    $stored_key = (string) get_post_meta($order_id, '_tattvah_order_key', true);

    // Atomic per-order lock prevents parallel AJAX callback + Webhook double-finalization
    $lock_option = '_tattvah_finalize_lock_' . intval($order_id);
    $lock_acquired = add_option($lock_option, time(), '', 'no');
    if (!$lock_acquired) {
        $existing_ts = intval(get_option($lock_option, 0));
        if ($existing_ts > 0 && (time() - $existing_ts) < 30) {
            usleep(350000);
            if (get_post_meta($order_id, '_payment_status', true) === 'Paid') {
                return array(
                    'already_paid' => true,
                    'order_id'     => $order_id,
                    'order_num'    => $order_num,
                    'redirect_url' => tattvah_get_thank_you_url($order_id, $stored_key),
                );
            }
            return new WP_Error('finalization_in_progress', 'Payment verification is already in progress. Please wait a moment.');
        }
        update_option($lock_option, time(), 'no');
    }

    try {
        // Idempotent return if this exact payment already finalized the order
        $current_pay_status = (string) get_post_meta($order_id, '_payment_status', true);
        $current_rzp_pid = (string) get_post_meta($order_id, '_razorpay_payment_id', true);
        if ($current_pay_status === 'Paid') {
            if ($current_rzp_pid === $razorpay_payment_id) {
                return array(
                    'already_paid' => true,
                    'order_id'     => $order_id,
                    'order_num'    => $order_num,
                    'redirect_url' => tattvah_get_thank_you_url($order_id, $stored_key),
                );
            }
            return new WP_Error('order_already_paid', 'This order has already been paid with another transaction.');
        }

        // Replay protection: ensure this Razorpay payment ID is not used on another order
        $existing_orders = function_exists('tattvah_find_order_ids_by_meta')
            ? tattvah_find_order_ids_by_meta('_razorpay_payment_id', $razorpay_payment_id, 2)
            : get_posts(array(
                'post_type'      => 'order',
                'post_status'    => 'any',
                'meta_key'       => '_razorpay_payment_id',
                'meta_value'     => $razorpay_payment_id,
                'fields'         => 'ids',
                'posts_per_page' => 2,
            ));
        foreach ($existing_orders as $eid) {
            if (intval($eid) !== intval($order_id)) {
                error_log('[Tattvah Razorpay] Replay attempt blocked for Payment ID ' . $razorpay_payment_id);
                return new WP_Error('payment_replayed', 'This payment reference has already been used for another order.');
            }
        }

        $creds = tattvah_get_razorpay_credentials();
        if (!$creds['is_configured']) {
            return new WP_Error('razorpay_not_configured', 'Razorpay credentials are not configured.');
        }

        // Step 1: Verify Checkout HMAC signature when invoked from browser callback
        if (!$from_webhook) {
            if ($razorpay_order_id === '' || $razorpay_payment_id === '' || $signature === '') {
                return new WP_Error('missing_signature', 'Incomplete Razorpay payment verification parameters.');
            }
            $expected_sig = hash_hmac('sha256', $razorpay_order_id . '|' . $razorpay_payment_id, $creds['key_secret']);
            if (!hash_equals($expected_sig, $signature)) {
                update_post_meta($order_id, '_payment_status', 'Signature Mismatch');
                update_post_meta($order_id, '_signature_verified', 'Failed');
                update_post_meta($order_id, '_order_status', 'Payment Verification Failed');
                update_post_meta($order_id, '_payment_error', 'HMAC-SHA256 signature verification failed.');
                error_log('[Tattvah Razorpay] Signature mismatch for Order #' . $order_id . ' | Payment: ' . $razorpay_payment_id);
                return new WP_Error('signature_mismatch', 'Payment verification failed (Signature Mismatch). Please contact support with Payment ID: ' . $razorpay_payment_id);
            }
        }

        // Step 2: Server-to-Server Verification via Razorpay Payments API (blocks TOCTOU / amount spoofing)
        $payment_data = tattvah_razorpay_api_request('/payments/' . rawurlencode($razorpay_payment_id), 'GET');
        if (is_wp_error($payment_data)) {
            update_post_meta($order_id, '_payment_error', $payment_data->get_error_message());
            return new WP_Error('api_verification_failed', 'Unable to verify payment with Razorpay: ' . $payment_data->get_error_message());
        }

        $expected_paise = intval(get_post_meta($order_id, '_razorpay_expected_paise', true));
        $api_order_id   = isset($payment_data['order_id']) ? (string) $payment_data['order_id'] : '';
        $api_amount     = isset($payment_data['amount']) ? intval($payment_data['amount']) : 0;
        $api_currency   = isset($payment_data['currency']) ? strtoupper((string) $payment_data['currency']) : '';
        $api_status     = isset($payment_data['status']) ? strtolower((string) $payment_data['status']) : '';

        if ($api_order_id !== $razorpay_order_id || $api_currency !== 'INR' || $api_amount !== $expected_paise) {
            update_post_meta($order_id, '_payment_status', 'Amount/Order Mismatch');
            update_post_meta($order_id, '_order_status', 'Payment Verification Failed');
            update_post_meta($order_id, '_payment_error', sprintf(
                'Razorpay API mismatch: expected order=%s amount=%d, got order=%s amount=%d currency=%s',
                $razorpay_order_id,
                $expected_paise,
                $api_order_id,
                $api_amount,
                $api_currency
            ));
            return new WP_Error('amount_mismatch', 'Payment amount or order mismatch detected during verification.');
        }

        if ($api_status === 'authorized') {
            $captured = tattvah_razorpay_api_request('/payments/' . rawurlencode($razorpay_payment_id) . '/capture', 'POST', array(
                'amount'   => $expected_paise,
                'currency' => 'INR',
            ));
            if (!is_wp_error($captured) && isset($captured['status'])) {
                $api_status = strtolower((string) $captured['status']);
            }
        }

        if ($api_status !== 'captured') {
            update_post_meta($order_id, '_payment_status', 'Not Captured (' . $api_status . ')');
            update_post_meta($order_id, '_order_status', 'Payment Pending');
            return new WP_Error('payment_not_captured', 'Payment was not captured (status: ' . $api_status . ').');
        }

        $is_penny_test = (get_post_meta($order_id, '_is_penny_test', true) === 'yes');

        update_post_meta($order_id, '_razorpay_payment_id', $razorpay_payment_id);
        if ($signature !== '') {
            update_post_meta($order_id, '_razorpay_signature', $signature);
        }
        if (isset($payment_data['method'])) {
            update_post_meta($order_id, '_razorpay_method', sanitize_text_field((string) $payment_data['method']));
        }
        update_post_meta($order_id, '_razorpay_paid_paise', $api_amount);
        update_post_meta($order_id, '_payment_status', 'Paid');
        update_post_meta($order_id, '_signature_verified', $from_webhook ? 'Webhook' : 'Yes');
        update_post_meta($order_id, '_order_status', $is_penny_test ? 'Test Processing (Paid)' : 'Processing');
        delete_post_meta($order_id, '_payment_error');
        delete_post_meta($order_id, '_payment_abandoned_at');

        // Atomically deduct product stock once order is confirmed Paid
        if (function_exists('tattvah_deduct_order_stock')) {
            tattvah_deduct_order_stock($order_id);
        }

        // Push verified paid order to Shiprocket 'New' orders tab (non-fatal if Shiprocket fails)
        if (function_exists('tattvah_shiprocket_create_order')) {
            tattvah_shiprocket_create_order($order_id);
        }

        do_action('tattvah_order_confirmed', $order_id);

        return array(
            'already_paid' => false,
            'order_id'     => $order_id,
            'order_num'    => $order_num,
            'redirect_url' => tattvah_get_thank_you_url($order_id, $stored_key),
        );
    } finally {
        delete_option($lock_option);
    }
}

/**
 * AJAX: Verify Razorpay payment after client Checkout modal callback.
 */
function tattvah_ajax_verify_razorpay_payment()
{
    check_ajax_referer('tattvah_checkout_nonce', 'nonce');

    $order_id            = isset($_POST['wp_order_id']) ? intval($_POST['wp_order_id']) : 0;
    $order_key           = isset($_POST['order_key']) ? sanitize_text_field(wp_unslash($_POST['order_key'])) : '';
    $razorpay_order_id   = isset($_POST['razorpay_order_id']) ? sanitize_text_field(wp_unslash($_POST['razorpay_order_id'])) : '';
    $razorpay_payment_id = isset($_POST['razorpay_payment_id']) ? sanitize_text_field(wp_unslash($_POST['razorpay_payment_id'])) : '';
    $signature           = isset($_POST['razorpay_signature']) ? sanitize_text_field(wp_unslash($_POST['razorpay_signature'])) : '';

    $result = tattvah_finalize_razorpay_order($order_id, $razorpay_order_id, $razorpay_payment_id, $signature, $order_key, false);
    if (is_wp_error($result)) {
        wp_send_json_error(array('message' => $result->get_error_message()));
    }

    wp_send_json_success(array(
        'message'      => 'Payment verified and order placed successfully!',
        'order_id'     => $result['order_id'],
        'order_num'    => $result['order_num'],
        'redirect_url' => $result['redirect_url'],
    ));
}
add_action('wp_ajax_tattvah_verify_razorpay_payment', 'tattvah_ajax_verify_razorpay_payment');
add_action('wp_ajax_nopriv_tattvah_verify_razorpay_payment', 'tattvah_ajax_verify_razorpay_payment');

/**
 * AJAX: Record when customer closes Razorpay modal or payment fails (abandoned/failed audit).
 * Never overwrites an already-Paid order.
 */
function tattvah_ajax_mark_payment_abandoned()
{
    check_ajax_referer('tattvah_checkout_nonce', 'nonce');

    $order_id   = isset($_POST['wp_order_id']) ? intval($_POST['wp_order_id']) : 0;
    $order_key  = isset($_POST['order_key']) ? sanitize_text_field(wp_unslash($_POST['order_key'])) : '';
    $event_type = isset($_POST['event_type']) ? sanitize_text_field(wp_unslash($_POST['event_type'])) : 'modal_dismissed';
    $error_desc = isset($_POST['error_description']) ? sanitize_text_field(wp_unslash($_POST['error_description'])) : '';
    $error_code = isset($_POST['error_code']) ? sanitize_text_field(wp_unslash($_POST['error_code'])) : '';
    $failed_pid = isset($_POST['razorpay_payment_id']) ? sanitize_text_field(wp_unslash($_POST['razorpay_payment_id'])) : '';

    $order = get_post($order_id);
    if (!$order || $order->post_type !== 'order') {
        wp_send_json_error(array('message' => 'Order not found.'));
    }

    $stored_key = (string) get_post_meta($order_id, '_tattvah_order_key', true);
    if ($stored_key === '' || $order_key === '' || !hash_equals($stored_key, $order_key)) {
        wp_send_json_error(array('message' => 'Unauthorized order update.'));
    }

    $current_payment_status = (string) get_post_meta($order_id, '_payment_status', true);
    if ($current_payment_status === 'Paid') {
        wp_send_json_success(array('status' => 'already_paid'));
    }

    if ($event_type === 'payment_failed') {
        update_post_meta($order_id, '_payment_status', 'Failed');
        update_post_meta($order_id, '_order_status', 'Payment Failed');
        $reason = $error_desc !== '' ? substr($error_desc, 0, 500) : 'Payment attempt failed at Razorpay.';
        if ($error_code !== '') {
            $reason .= ' [' . substr($error_code, 0, 60) . ']';
        }
        update_post_meta($order_id, '_payment_error', $reason);
        if ($failed_pid !== '') {
            update_post_meta($order_id, '_razorpay_failed_payment_id', $failed_pid);
        }
    } elseif ($current_payment_status !== 'Failed') {
        update_post_meta($order_id, '_payment_status', 'Cancelled (Popup Closed)');
        update_post_meta($order_id, '_order_status', 'Payment Cancelled by User');
        update_post_meta($order_id, '_payment_error', 'Customer closed the Razorpay checkout popup before completing payment.');
    }

    update_post_meta($order_id, '_payment_abandoned_at', function_exists('tattvah_current_ist_time') ? tattvah_current_ist_time('Y-m-d h:i A') . ' IST' : current_time('mysql'));

    wp_send_json_success(array('recorded' => true));
}
add_action('wp_ajax_tattvah_mark_payment_abandoned', 'tattvah_ajax_mark_payment_abandoned');
add_action('wp_ajax_nopriv_tattvah_mark_payment_abandoned', 'tattvah_ajax_mark_payment_abandoned');

/**
 * Register Razorpay Server-to-Server Webhook REST endpoint.
 * URL: /wp-json/tattvah/v1/razorpay-webhook
 */
function tattvah_register_razorpay_webhook_route()
{
    register_rest_route('tattvah/v1', '/razorpay-webhook', array(
        'methods'             => 'POST',
        'callback'            => 'tattvah_handle_razorpay_webhook',
        'permission_callback' => '__return_true',
    ));
}
add_action('rest_api_init', 'tattvah_register_razorpay_webhook_route');

/**
 * Handle incoming Razorpay Webhook events (payment.captured, order.paid).
 *
 * @param WP_REST_Request $request Incoming REST request.
 * @return WP_REST_Response
 */
function tattvah_handle_razorpay_webhook($request)
{
    $creds = tattvah_get_razorpay_credentials();
    if ($creds['webhook_secret'] === '') {
        return new WP_REST_Response(array('error' => 'Webhook secret not configured'), 503);
    }

    $raw_body = $request->get_body();
    $header_sig = sanitize_text_field((string) $request->get_header('x-razorpay-signature'));
    if ($header_sig === '' && isset($_SERVER['HTTP_X_RAZORPAY_SIGNATURE'])) {
        $header_sig = sanitize_text_field(wp_unslash($_SERVER['HTTP_X_RAZORPAY_SIGNATURE']));
    }

    if ($header_sig === '') {
        return new WP_REST_Response(array('error' => 'Missing signature header'), 400);
    }

    $expected_sig = hash_hmac('sha256', $raw_body, $creds['webhook_secret']);
    if (!hash_equals($expected_sig, $header_sig)) {
        error_log('[Tattvah Razorpay Webhook] Invalid webhook signature rejected.');
        return new WP_REST_Response(array('error' => 'Invalid signature'), 401);
    }

    $payload = json_decode($raw_body, true);
    $event = isset($payload['event']) ? (string) $payload['event'] : '';

    if (!in_array($event, array('payment.captured', 'order.paid', 'payment.failed'), true)) {
        return new WP_REST_Response(array('status' => 'ignored', 'event' => $event), 200);
    }

    $payment_entity = isset($payload['payload']['payment']['entity']) ? $payload['payload']['payment']['entity'] : array();
    $order_entity   = isset($payload['payload']['order']['entity']) ? $payload['payload']['order']['entity'] : array();
    $razorpay_payment_id = isset($payment_entity['id']) ? sanitize_text_field((string) $payment_entity['id']) : '';
    $razorpay_order_id   = isset($payment_entity['order_id']) ? sanitize_text_field((string) $payment_entity['order_id']) : (isset($order_entity['id']) ? sanitize_text_field((string) $order_entity['id']) : '');

    if ($razorpay_payment_id === '' || $razorpay_order_id === '') {
        return new WP_REST_Response(array('error' => 'Missing payment or order ID'), 400);
    }

    $wp_order_id = isset($payment_entity['notes']['wp_order_id'])
        ? intval($payment_entity['notes']['wp_order_id'])
        : (isset($order_entity['notes']['wp_order_id']) ? intval($order_entity['notes']['wp_order_id']) : 0);
    if ($wp_order_id <= 0) {
        $matches = function_exists('tattvah_find_order_ids_by_meta')
            ? tattvah_find_order_ids_by_meta('_razorpay_order_id', $razorpay_order_id, 1)
            : get_posts(array(
                'post_type'      => 'order',
                'post_status'    => 'any',
                'meta_key'       => '_razorpay_order_id',
                'meta_value'     => $razorpay_order_id,
                'fields'         => 'ids',
                'posts_per_page' => 1,
            ));
        $wp_order_id = !empty($matches) ? intval($matches[0]) : 0;
    }

    if ($wp_order_id <= 0) {
        return new WP_REST_Response(array('status' => 'order_not_found'), 200);
    }

    if ($event === 'payment.failed') {
        if (get_post_meta($wp_order_id, '_payment_status', true) !== 'Paid') {
            $err_desc = isset($payment_entity['error_description']) ? sanitize_text_field((string) $payment_entity['error_description']) : 'Payment failed at Razorpay.';
            $err_code = isset($payment_entity['error_code']) ? sanitize_text_field((string) $payment_entity['error_code']) : '';
            update_post_meta($wp_order_id, '_payment_status', 'Failed');
            update_post_meta($wp_order_id, '_order_status', 'Payment Failed');
            update_post_meta($wp_order_id, '_payment_error', substr($err_desc . ($err_code !== '' ? ' [' . $err_code . ']' : ''), 0, 500));
            update_post_meta($wp_order_id, '_razorpay_failed_payment_id', $razorpay_payment_id);
        }
        return new WP_REST_Response(array('status' => 'failed_recorded', 'order_id' => $wp_order_id), 200);
    }

    $result = tattvah_finalize_razorpay_order($wp_order_id, $razorpay_order_id, $razorpay_payment_id, '', '', true);
    if (is_wp_error($result)) {
        error_log('[Tattvah Razorpay Webhook] Finalize failed for WP Order #' . $wp_order_id . ': ' . $result->get_error_message());
        return new WP_REST_Response(array('error' => $result->get_error_message()), 422);
    }

    return new WP_REST_Response(array('status' => 'ok', 'order_id' => $wp_order_id), 200);
}
