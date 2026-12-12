<?php
/**
 * Tattvah Shiprocket Logistics & Live Tracking Module
 * - Authenticates via dedicated Shiprocket API User (credentials in wp-config.php)
 * - Auto-refreshes JWT on HTTP 401
 * - Auto-pushes verified Paid Prepaid & COD orders to Shiprocket 'New' tab
 * - Provides real Shiprocket live tracking lookup for /track-order/
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Retrieve Shiprocket credentials strictly from wp-config.php constants.
 *
 * @return array
 */
function tattvah_get_shiprocket_credentials()
{
    $email = defined('TATTVAH_SHIPROCKET_EMAIL') ? trim((string) TATTVAH_SHIPROCKET_EMAIL) : '';
    $password = defined('TATTVAH_SHIPROCKET_PASSWORD') ? trim((string) TATTVAH_SHIPROCKET_PASSWORD) : '';
    $pickup = defined('TATTVAH_SHIPROCKET_PICKUP_LOCATION') ? trim((string) TATTVAH_SHIPROCKET_PICKUP_LOCATION) : '';
    $pickup_pin = defined('TATTVAH_SHIPROCKET_PICKUP_PINCODE') ? trim((string) TATTVAH_SHIPROCKET_PICKUP_PINCODE) : '';

    return array(
        'email' => $email,
        'password' => $password,
        'pickup_location' => $pickup,
        'pickup_pincode' => $pickup_pin,
        'has_auth' => ($email !== '' && $password !== ''),
    );
}

/**
 * Retrieve active Shiprocket pickup location nickname & postcode strictly from wp-config.php.
 *
 * @return array { pickup_location: string, pickup_pincode: string }
 */
function tattvah_shiprocket_resolve_pickup_info()
{
    $creds = tattvah_get_shiprocket_credentials();
    return array(
        'pickup_location' => $creds['pickup_location'],
        'pickup_pincode' => $creds['pickup_pincode'],
    );
}

/**
 * Fetch or refresh Shiprocket JWT authentication token.
 *
 * @param bool $force_refresh Bypass cached transient and re-authenticate.
 * @return string|false
 */
function tattvah_shiprocket_get_token($force_refresh = false)
{
    if (!$force_refresh) {
        $cached = get_transient('_tattvah_shiprocket_token');
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }
    } else {
        delete_transient('_tattvah_shiprocket_token');
    }

    $creds = tattvah_get_shiprocket_credentials();
    if (!$creds['has_auth']) {
        return false;
    }

    $response = wp_remote_post('https://apiv2.shiprocket.in/v1/external/auth/login', array(
        'headers' => array('Content-Type' => 'application/json'),
        'body' => wp_json_encode(array(
            'email' => $creds['email'],
            'password' => $creds['password'],
        )),
        'timeout' => 15,
    ));

    if (is_wp_error($response)) {
        error_log('[Tattvah Shiprocket] Auth HTTP error: ' . $response->get_error_message());
        return false;
    }

    $code = wp_remote_retrieve_response_code($response);
    $body = json_decode(wp_remote_retrieve_body($response), true);

    if ($code === 200 && isset($body['token']) && $body['token'] !== '') {
        set_transient('_tattvah_shiprocket_token', $body['token'], 86400);
        return $body['token'];
    }

    error_log('[Tattvah Shiprocket] Auth failed (HTTP ' . $code . '): ' . wp_remote_retrieve_body($response));
    return false;
}

/**
 * Perform an authenticated Shiprocket API request with automatic 401 token refresh retry.
 *
 * @param string     $endpoint Relative API path (e.g., '/orders/create/adhoc').
 * @param string     $method   HTTP method ('GET', 'POST').
 * @param array|null $payload  Optional request body.
 * @return array|WP_Error
 */
function tattvah_shiprocket_api_request($endpoint, $method = 'GET', $payload = null)
{
    $token = tattvah_shiprocket_get_token(false);
    if (!$token) {
        return new WP_Error('shiprocket_auth_failed', 'Unable to authenticate with Shiprocket API.');
    }

    $url = 'https://apiv2.shiprocket.in/v1/external' . $endpoint;

    for ($attempt = 0; $attempt < 2; $attempt++) {
        $args = array(
            'method' => strtoupper($method),
            'headers' => array(
                'Authorization' => 'Bearer ' . $token,
                'Content-Type' => 'application/json',
            ),
            'timeout' => 15,
        );
        if ($payload !== null) {
            $args['body'] = wp_json_encode($payload);
        }

        $response = wp_remote_request($url, $args);
        if (is_wp_error($response)) {
            return $response;
        }

        $code = wp_remote_retrieve_response_code($response);
        $raw_body = wp_remote_retrieve_body($response);
        $body = json_decode($raw_body, true);

        // Retry once with a fresh token if expired/invalid
        if ($code === 401 && $attempt === 0) {
            $token = tattvah_shiprocket_get_token(true);
            if ($token) {
                continue;
            }
        }

        if ($code < 200 || $code >= 300) {
            $err_msg = isset($body['message']) ? (is_array($body['message']) ? wp_json_encode($body['message']) : (string) $body['message']) : ('Shiprocket HTTP ' . $code);
            if (!empty($body['errors'])) {
                $err_msg .= ' (' . (is_array($body['errors']) ? wp_json_encode($body['errors']) : (string) $body['errors']) . ')';
            }
            return new WP_Error('shiprocket_api_error', $err_msg, array('status' => $code, 'body' => $body));
        }

        return is_array($body) ? $body : array();
    }

    return new WP_Error('shiprocket_auth_expired', 'Shiprocket session expired and re-authentication failed.');
}

/**
 * Push a confirmed Paid Prepaid or COD order to Shiprocket's 'New' orders tab.
 *
 * @param int $order_id WordPress order post ID.
 * @return bool
 */
function tattvah_shiprocket_create_order($order_id)
{
    $existing_sr_id = get_post_meta($order_id, '_shiprocket_order_id', true);
    if (!empty($existing_sr_id)) {
        return true;
    }

    $sr_lock = '_tattvah_sr_push_lock_' . intval($order_id);
    if (!add_option($sr_lock, time(), '', 'no')) {
        $lock_ts = intval(get_option($sr_lock, 0));
        if ($lock_ts > 0 && (time() - $lock_ts) < 30) {
            return true;
        }
        update_option($sr_lock, time(), 'no');
    }

    try {
        $existing_sr_id = get_post_meta($order_id, '_shiprocket_order_id', true);
        if (!empty($existing_sr_id)) {
            return true;
        }

        $creds = tattvah_get_shiprocket_credentials();
        if (!$creds['has_auth']) {
            update_post_meta($order_id, '_shiprocket_status', 'Not Configured');
            update_post_meta($order_id, '_shiprocket_error', 'Shiprocket API credentials are missing in wp-config.php.');
            return false;
        }

        $pickup_info = tattvah_shiprocket_resolve_pickup_info();
        $pickup_location = $pickup_info['pickup_location'];

        if ($pickup_location === '') {
            update_post_meta($order_id, '_shiprocket_status', 'Pending Pickup Location');
            update_post_meta($order_id, '_shiprocket_error', 'Shiprocket Pickup Location is not configured yet in Shiprocket or wp-config.php.');
            return false;
        }

        $order_num = (string) get_post_meta($order_id, '_tattvah_order_num', true);
        $is_penny_test = (get_post_meta($order_id, '_is_penny_test', true) === 'yes');
        $ship_to_different = (get_post_meta($order_id, '_ship_to_different', true) === 'yes');
        $payment_method = strtolower((string) get_post_meta($order_id, 'payment_method', true));
        $items = get_post_meta($order_id, '_order_items_data', true);
        $order_total = floatval(get_post_meta($order_id, 'order_total', true));
        $shipping_fee = floatval(get_post_meta($order_id, '_shipping_fee', true));
        $order_subtotal = floatval(get_post_meta($order_id, '_order_subtotal', true));
        if ($order_subtotal <= 0 && $order_total > 0) {
            $order_subtotal = max(0.0, $order_total - $shipping_fee);
        }

        $billing_first = (string) get_post_meta($order_id, 'billing_first_name', true);
        $billing_last = (string) get_post_meta($order_id, 'billing_last_name', true);
        $billing_email = (string) get_post_meta($order_id, 'billing_email', true);
        $billing_phone = (string) get_post_meta($order_id, 'billing_phone', true);
        $billing_addr = (string) get_post_meta($order_id, 'billing_address', true);
        $billing_city = (string) get_post_meta($order_id, 'billing_city', true);
        $billing_state = (string) get_post_meta($order_id, 'billing_state', true);
        $billing_pin = (string) get_post_meta($order_id, 'billing_postcode', true);

        $sr_order_id = $order_num !== '' ? $order_num : ('TAT-' . $order_id);
        $billing_addr_clean = trim(preg_replace('/\s+/', ' ', $billing_addr));
        if ($is_penny_test) {
            $sr_order_id = substr($sr_order_id . '-' . time(), 0, 50);
            $billing_first_display = substr('[TEST - DO NOT SHIP] ' . $billing_first, 0, 100);
            $billing_addr_display = substr('[TEST ORDER - DO NOT DISPATCH] ' . $billing_addr_clean, 0, 180);
        } else {
            $billing_first_display = substr($billing_first, 0, 100);
            $billing_addr_display = substr($billing_addr_clean, 0, 180);
        }

        $order_items_payload = array();
        if (is_array($items)) {
            foreach ($items as $item) {
                $unit_p = isset($item['price']) ? round(floatval($item['price']), 2) : 0.0;
                if ($unit_p <= 0) {
                    continue;
                }
                $order_items_payload[] = array(
                    'name' => substr(isset($item['title']) ? (string) $item['title'] : 'Tattvah Product', 0, 120),
                    'sku' => substr(isset($item['sku']) ? (string) $item['sku'] : ('TAT-' . intval($item['product_id'] ?? 0)), 0, 50),
                    'units' => isset($item['quantity']) ? max(1, intval($item['quantity'])) : 1,
                    'selling_price' => $unit_p,
                );
            }
        }

        if (empty($order_items_payload)) {
            update_post_meta($order_id, '_shiprocket_status', 'Failed');
            update_post_meta($order_id, '_shiprocket_error', 'No valid line items available for Shiprocket order creation.');
            return false;
        }

        // Temporary API-required placeholders until client confirms exact product box dimensions & weight
        $dimensions = apply_filters('tattvah_shiprocket_package_dimensions', array(
            'length' => 10,
            'breadth' => 10,
            'height' => 10,
            'weight' => 0.5,
        ), $order_id, $items);

        $payload = array(
            'order_id' => substr($sr_order_id, 0, 50),
            'order_date' => function_exists('tattvah_current_ist_time') ? tattvah_current_ist_time('Y-m-d H:i') : current_time('Y-m-d H:i'),
            'pickup_location' => $pickup_location,
            'billing_customer_name' => $billing_first_display,
            'billing_last_name' => substr($billing_last, 0, 100),
            'billing_address' => $billing_addr_display,
            'billing_city' => substr($billing_city, 0, 60),
            'billing_pincode' => $billing_pin,
            'billing_state' => substr($billing_state, 0, 60),
            'billing_country' => 'India',
            'billing_email' => $billing_email,
            'billing_phone' => $billing_phone,
            'shipping_is_billing' => !$ship_to_different,
            'order_items' => $order_items_payload,
            'payment_method' => ($payment_method === 'cod') ? 'COD' : 'Prepaid',
            'sub_total' => $order_subtotal,
            'shipping_charges' => $shipping_fee,
            'length' => floatval($dimensions['length']),
            'breadth' => floatval($dimensions['breadth']),
            'height' => floatval($dimensions['height']),
            'weight' => floatval($dimensions['weight']),
        );

        if ($ship_to_different) {
            $ship_first = (string) get_post_meta($order_id, 'shipping_first_name', true);
            $ship_addr = trim(preg_replace('/\s+/', ' ', (string) get_post_meta($order_id, 'shipping_address', true)));
            $payload['shipping_customer_name'] = substr($is_penny_test ? ('[TEST - DO NOT SHIP] ' . $ship_first) : $ship_first, 0, 100);
            $payload['shipping_last_name'] = substr((string) get_post_meta($order_id, 'shipping_last_name', true), 0, 100);
            $payload['shipping_address'] = substr($is_penny_test ? ('[TEST ORDER - DO NOT DISPATCH] ' . $ship_addr) : $ship_addr, 0, 180);
            $payload['shipping_city'] = substr((string) get_post_meta($order_id, 'shipping_city', true), 0, 60);
            $payload['shipping_pincode'] = (string) get_post_meta($order_id, 'shipping_postcode', true);
            $payload['shipping_state'] = substr((string) get_post_meta($order_id, 'shipping_state', true), 0, 60);
            $payload['shipping_country'] = 'India';
            $payload['shipping_email'] = $billing_email;
            $payload['shipping_phone'] = $billing_phone;
        }

        $result = tattvah_shiprocket_api_request('/orders/create/adhoc', 'POST', $payload);
        if (is_wp_error($result)) {
            update_post_meta($order_id, '_shiprocket_status', 'Failed');
            update_post_meta($order_id, '_shiprocket_error', $result->get_error_message());
            error_log('[Tattvah Shiprocket] Order push failed for #' . $order_id . ': ' . $result->get_error_message());
            return false;
        }

        if (isset($result['order_id'])) {
            update_post_meta($order_id, '_shiprocket_order_id', sanitize_text_field((string) $result['order_id']));
            update_post_meta($order_id, '_shiprocket_shipment_id', isset($result['shipment_id']) ? sanitize_text_field((string) $result['shipment_id']) : '');
            if (!empty($result['awb_code'])) {
                update_post_meta($order_id, '_shiprocket_awb', sanitize_text_field((string) $result['awb_code']));
            }
            update_post_meta($order_id, '_shiprocket_status', $is_penny_test ? 'Created (Test Order - Do Not Ship)' : 'Created');
            delete_post_meta($order_id, '_shiprocket_error');
            return true;
        }

        update_post_meta($order_id, '_shiprocket_status', 'Failed');
        update_post_meta($order_id, '_shiprocket_error', 'Unexpected Shiprocket API response.');
        return false;
    } finally {
        delete_option($sr_lock);
    }
}

/**
 * Verify whether a 6-digit Indian PIN code actually exists via India Post API (cached 24h).
 *
 * @param string $pin Validated 6-digit PIN code.
 * @return array { exists: bool, definite: bool, district: string, state: string }
 */
function tattvah_verify_indian_pincode_exists($pin)
{
    $cache_key = '_tattvah_pin_geo_' . $pin;
    $cached = get_transient($cache_key);
    if (is_array($cached)) {
        return $cached;
    }

    $response = wp_remote_get('https://api.postalpincode.in/pincode/' . rawurlencode($pin), array(
        'timeout' => 5,
    ));

    if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
        return array('exists' => true, 'definite' => false, 'district' => '', 'state' => '');
    }

    $decoded = json_decode(wp_remote_retrieve_body($response), true);
    if (!is_array($decoded) || !isset($decoded[0]['Status'])) {
        return array('exists' => true, 'definite' => false, 'district' => '', 'state' => '');
    }

    $status = (string) $decoded[0]['Status'];
    if ($status === 'Error' || empty($decoded[0]['PostOffice']) || !is_array($decoded[0]['PostOffice'])) {
        $result = array('exists' => false, 'definite' => true, 'district' => '', 'state' => '');
        set_transient($cache_key, $result, DAY_IN_SECONDS);
        return $result;
    }

    $po = $decoded[0]['PostOffice'][0];
    $result = array(
        'exists' => true,
        'definite' => true,
        'district' => isset($po['District']) ? sanitize_text_field((string) $po['District']) : '',
        'state' => isset($po['State']) ? sanitize_text_field((string) $po['State']) : '',
    );
    set_transient($cache_key, $result, DAY_IN_SECONDS);
    return $result;
}

/**
 * Check real-time delivery pincode validity (India Post) and Shiprocket courier serviceability.
 *
 * @param string $delivery_pincode 6-digit Indian PIN code.
 * @return array { serviceable: bool, checked_live: bool, message: string, etd: string, district: string, state: string }
 */
function tattvah_shiprocket_check_serviceability($delivery_pincode)
{
    $pin = preg_replace('/\D+/', '', (string) $delivery_pincode);
    if (!preg_match('/^[1-9][0-9]{5}$/', $pin)) {
        return array(
            'serviceable' => false,
            'checked_live' => false,
            'message' => 'Please enter a valid 6-digit Indian PIN code.',
            'etd' => '',
            'district' => '',
            'state' => '',
        );
    }

    // Step 1: Verify PIN code actually exists in India Post directory (catches fake PINs like 589789)
    $geo = tattvah_verify_indian_pincode_exists($pin);
    if ($geo['definite'] && !$geo['exists']) {
        return array(
            'serviceable' => false,
            'checked_live' => true,
            'message' => 'Please enter a valid PIN code.',
            'etd' => '',
            'district' => '',
            'state' => '',
        );
    }

    $pickup_info = tattvah_shiprocket_resolve_pickup_info();
    $pickup_pin = $pickup_info['pickup_pincode'];

    // Step 2: If Shiprocket Pickup Pincode is not configured yet, return verified India Post result
    if ($pickup_pin === '' || !preg_match('/^[1-9][0-9]{5}$/', $pickup_pin)) {
        $loc_label = ($geo['district'] !== '' && $geo['state'] !== '')
            ? ($geo['district'] . ', ' . $geo['state'])
            : $pin;
        return array(
            'serviceable' => true,
            'checked_live' => $geo['definite'],
            'message' => $geo['definite']
                ? ('PIN code verified: ' . $loc_label . '.')
                : ('PIN code format verified.'),
            'etd' => '',
            'district' => $geo['district'],
            'state' => $geo['state'],
        );
    }

    $cache_key = '_tattvah_sr_srv_' . $pickup_pin . '_' . $pin;
    $cached = get_transient($cache_key);
    if (is_array($cached)) {
        return $cached;
    }

    $query = add_query_arg(array(
        'pickup_postcode' => $pickup_pin,
        'delivery_postcode' => $pin,
        'weight' => 0.5,
        'cod' => 0,
    ), '/courier/serviceability/');

    $res = tattvah_shiprocket_api_request($query, 'GET');
    if (is_wp_error($res)) {
        $err_data = $res->get_error_data();
        $err_status = (is_array($err_data) && isset($err_data['status'])) ? intval($err_data['status']) : 0;
        if ($err_status === 404 || $err_status === 422) {
            $result = array(
                'serviceable' => false,
                'checked_live' => true,
                'message' => 'Sorry, courier delivery is currently unavailable for PIN code ' . $pin . '. Please verify your PIN code.',
                'etd' => '',
                'district' => $geo['district'],
                'state' => $geo['state'],
            );
            set_transient($cache_key, $result, 1800);
            return $result;
        }
        return array(
            'serviceable' => true,
            'checked_live' => $geo['definite'],
            'message' => ($geo['district'] !== '' && $geo['state'] !== '')
                ? ('PIN code verified: ' . $geo['district'] . ', ' . $geo['state'] . '.')
                : 'PIN code format verified.',
            'etd' => '',
            'district' => $geo['district'],
            'state' => $geo['state'],
        );
    }

    $json_status = isset($res['status']) ? intval($res['status']) : 200;
    $raw_couriers = isset($res['data']['available_courier_companies']) && is_array($res['data']['available_courier_companies'])
        ? $res['data']['available_courier_companies']
        : array();

    $couriers = array_values(array_filter($raw_couriers, function ($courier) {
        return is_array($courier) && empty($courier['blocked']);
    }));

    if ($json_status >= 400 || empty($couriers)) {
        $result = array(
            'serviceable' => false,
            'checked_live' => true,
            'message' => 'Sorry, courier delivery is currently unavailable for PIN code ' . $pin . '. Please verify your PIN code.',
            'etd' => '',
            'district' => $geo['district'],
            'state' => $geo['state'],
        );
        set_transient($cache_key, $result, 1800);
        return $result;
    }

    $etd = '';
    foreach ($couriers as $courier) {
        if (!empty($courier['etd'])) {
            $etd = sanitize_text_field((string) $courier['etd']);
            break;
        }
    }

    $result = array(
        'serviceable' => true,
        'checked_live' => true,
        'message' => $etd !== '' ? ('Delivery available to ' . $pin . ' (Est. delivery: ' . $etd . ').') : ('Delivery available to PIN code ' . $pin . '.'),
        'etd' => $etd,
        'district' => $geo['district'],
        'state' => $geo['state'],
    );
    set_transient($cache_key, $result, 1800);
    return $result;
}

/**
 * AJAX: Real-time PIN code serviceability check on Checkout page.
 */
function tattvah_ajax_check_pincode()
{
    check_ajax_referer('tattvah_checkout_nonce', 'nonce');

    $pincode = isset($_POST['pincode']) ? sanitize_text_field(wp_unslash($_POST['pincode'])) : '';
    $check = tattvah_shiprocket_check_serviceability($pincode);

    if ($check['serviceable']) {
        wp_send_json_success($check);
    } else {
        wp_send_json_error($check);
    }
}
add_action('wp_ajax_tattvah_check_pincode', 'tattvah_ajax_check_pincode');
add_action('wp_ajax_nopriv_tattvah_check_pincode', 'tattvah_ajax_check_pincode');

/**
 * Parse Shiprocket tracking_data payload into a clean structured array.
 *
 * @param array $raw Raw Shiprocket tracking response.
 * @return array|null
 */
function tattvah_parse_shiprocket_tracking($raw)
{
    if (!is_array($raw)) {
        return null;
    }

    if (isset($raw['tracking_data']) && is_array($raw['tracking_data'])) {
        $td = $raw['tracking_data'];
    } elseif (isset($raw[0]['tracking_data']) && is_array($raw[0]['tracking_data'])) {
        $td = $raw[0]['tracking_data'];
    } else {
        $td = null;
    }

    if (!$td || (isset($td['track_status']) && intval($td['track_status']) === 0)) {
        return null;
    }

    $shipment_track = array();
    if (isset($td['shipment_track'][0]) && is_array($td['shipment_track'][0])) {
        $shipment_track = $td['shipment_track'][0];
    } elseif (isset($td['shipment_track']) && is_array($td['shipment_track']) && isset($td['shipment_track']['awb_code'])) {
        $shipment_track = $td['shipment_track'];
    }

    $activities_raw = array();
    if (isset($td['shipment_track_activities']) && is_array($td['shipment_track_activities']) && !empty($td['shipment_track_activities'])) {
        $activities_raw = $td['shipment_track_activities'];
    } elseif (isset($shipment_track['shipment_track_activities']) && is_array($shipment_track['shipment_track_activities'])) {
        $activities_raw = $shipment_track['shipment_track_activities'];
    }

    $activities = array();
    foreach (array_slice($activities_raw, 0, 10) as $act) {
        $activities[] = array(
            'date' => isset($act['date']) ? sanitize_text_field((string) $act['date']) : '',
            'status' => isset($act['sr-status-label']) ? sanitize_text_field((string) $act['sr-status-label']) : (isset($act['status']) ? sanitize_text_field((string) $act['status']) : (isset($act['activity']) ? sanitize_text_field((string) $act['activity']) : '')),
            'activity' => isset($act['activity']) ? sanitize_text_field((string) $act['activity']) : '',
            'location' => isset($act['location']) ? sanitize_text_field((string) $act['location']) : '',
        );
    }

    return array(
        'current_status' => isset($shipment_track['current_status']) ? sanitize_text_field((string) $shipment_track['current_status']) : 'In Transit',
        'courier_name' => isset($shipment_track['courier_name']) ? sanitize_text_field((string) $shipment_track['courier_name']) : '',
        'awb' => isset($shipment_track['awb_code']) ? sanitize_text_field((string) $shipment_track['awb_code']) : '',
        'edd' => !empty($td['etd']) ? sanitize_text_field((string) $td['etd']) : (isset($shipment_track['edd']) ? sanitize_text_field((string) $shipment_track['edd']) : ''),
        'track_url' => isset($td['track_url']) ? esc_url_raw((string) $td['track_url']) : '',
        'activities' => $activities,
    );
}

/**
 * Fetch live tracking from Shiprocket by AWB, Shipment ID, or Store Order Reference.
 *
 * @param string $awb            Courier AWB number.
 * @param string $sr_order_id    Shiprocket internal order ID.
 * @param string $sr_shipment_id Shiprocket shipment ID.
 * @param string $store_order_no Store reference order number (TAT-XXXXXX).
 * @return array|null
 */
function tattvah_shiprocket_fetch_live_tracking($awb = '', $sr_order_id = '', $sr_shipment_id = '', $store_order_no = '')
{
    if ($awb !== '') {
        $res = tattvah_shiprocket_api_request('/courier/track/awb/' . rawurlencode($awb), 'GET');
        if (!is_wp_error($res)) {
            $parsed = tattvah_parse_shiprocket_tracking($res);
            if ($parsed) {
                return $parsed;
            }
        }
    }

    if ($sr_shipment_id !== '') {
        $res = tattvah_shiprocket_api_request('/courier/track/shipment/' . rawurlencode($sr_shipment_id), 'GET');
        if (!is_wp_error($res)) {
            $parsed = tattvah_parse_shiprocket_tracking($res);
            if ($parsed) {
                return $parsed;
            }
        }
    }

    $track_ref = $store_order_no !== '' ? $store_order_no : $sr_order_id;
    if ($track_ref !== '') {
        $res = tattvah_shiprocket_api_request('/courier/track?order_id=' . rawurlencode($track_ref), 'GET');
        if (!is_wp_error($res)) {
            return tattvah_parse_shiprocket_tracking($res);
        }
    }

    return null;
}

/**
 * Enqueue tracking nonce and AJAX endpoint on /track-order/.
 */
function tattvah_enqueue_track_order_assets()
{
    if (!is_page('track-order') && !is_page('order-tracking')) {
        return;
    }

    $config = array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('tattvah_track_nonce'),
    );

    wp_register_script('tattvah-track-config', '', array(), null, false);
    wp_enqueue_script('tattvah-track-config');
    wp_add_inline_script('tattvah-track-config', 'window.tattvahTrackConfig = ' . wp_json_encode($config) . ';', 'before');
}
add_action('wp_enqueue_scripts', 'tattvah_enqueue_track_order_assets');

/**
 * AJAX: Look up order by Tattvah Order ID or Shiprocket AWB and return real status.
 */
function tattvah_ajax_track_order()
{
    check_ajax_referer('tattvah_track_nonce', 'nonce');

    $raw_query = isset($_POST['order_query']) ? sanitize_text_field(wp_unslash($_POST['order_query'])) : '';
    $query = trim(ltrim($raw_query, '#'));

    if ($query === '') {
        wp_send_json_error(array('message' => 'Please enter your Tattvah Order ID (e.g. TAT-XXXXXX) or AWB number.'));
    }

    // 1. Direct AWB lookup (8 to 18 digits)
    if (preg_match('/^\d{8,18}$/', $query)) {
        $live = tattvah_shiprocket_fetch_live_tracking($query, '');
        if ($live) {
            wp_send_json_success(array(
                'type' => 'awb',
                'order_num' => $query,
                'order_status' => $live['current_status'],
                'awb' => $live['awb'] ?: $query,
                'courier_name' => $live['courier_name'],
                'edd' => $live['edd'],
                'tracking_url' => $live['track_url'] ?: ('https://shiprocket.co/tracking/' . rawurlencode($query)),
                'activities' => $live['activities'],
                'message' => 'Live courier status fetched for AWB ' . $query . '.',
            ));
        }

        wp_send_json_error(array(
            'message' => 'No live shipment record found yet for AWB ' . $query . '. Please check the code or try again shortly.',
        ));
    }

    // 2. Look up by Tattvah Order Number (TAT-XXXXXX or TEST-TAT-XXXXXX) or numeric WP Order ID
    $upper_query = strtoupper($query);
    $variants = array($upper_query);
    if (strpos($upper_query, 'TAT-') !== 0 && strpos($upper_query, 'TEST-TAT-') !== 0) {
        $variants[] = 'TAT-' . $upper_query;
        $variants[] = 'TEST-TAT-' . $upper_query;
    }

    $matched_ids = function_exists('tattvah_find_order_ids_by_meta')
        ? tattvah_find_order_ids_by_meta('_tattvah_order_num', $variants, 1)
        : get_posts(array(
            'post_type' => 'order',
            'post_status' => 'publish',
            'posts_per_page' => 1,
            'meta_query' => array(
                array(
                    'key' => '_tattvah_order_num',
                    'value' => $variants,
                    'compare' => 'IN',
                ),
            ),
            'fields' => 'ids',
        ));

    $orders = array();
    if (!empty($matched_ids)) {
        $p = get_post($matched_ids[0]);
        if ($p && $p->post_type === 'order' && $p->post_status === 'publish') {
            $orders = array($p);
        }
    }

    if (empty($orders) && ctype_digit($query)) {
        $candidate = get_post(intval($query));
        if ($candidate && $candidate->post_type === 'order' && $candidate->post_status === 'publish') {
            $candidate_num = (string) get_post_meta($candidate->ID, '_tattvah_order_num', true);
            if ($candidate_num === '') {
                $orders = array($candidate);
            }
        }
    }

    if (empty($orders)) {
        wp_send_json_error(array(
            'message' => 'No order found with ID "' . $query . '". Please check your Order ID and try again.',
        ));
    }

    $order_id = $orders[0]->ID;
    $order_num = (string) get_post_meta($order_id, '_tattvah_order_num', true) ?: ('#' . $order_id);
    $order_status = (string) get_post_meta($order_id, '_order_status', true) ?: 'Processing';
    $payment_status = (string) get_post_meta($order_id, '_payment_status', true) ?: 'Pending';
    $sr_order_id = (string) get_post_meta($order_id, '_shiprocket_order_id', true);
    $sr_shipment_id = (string) get_post_meta($order_id, '_shiprocket_shipment_id', true);
    $awb = (string) get_post_meta($order_id, '_shiprocket_awb', true);

    $live = ($awb !== '' || $sr_shipment_id !== '' || $sr_order_id !== '')
        ? tattvah_shiprocket_fetch_live_tracking($awb, $sr_order_id, $sr_shipment_id, $order_num)
        : null;
    if ($live) {
        if ($awb === '' && !empty($live['awb'])) {
            $awb = $live['awb'];
            update_post_meta($order_id, '_shiprocket_awb', $awb);
        }
        $order_status = $live['current_status'] ?: $order_status;
    }

    $tracking_url = ($live && !empty($live['track_url']))
        ? $live['track_url']
        : ($awb !== '' ? ('https://shiprocket.co/tracking/' . rawurlencode($awb)) : '');

    wp_send_json_success(array(
        'type' => 'order',
        'order_num' => $order_num,
        'order_status' => $order_status,
        'payment_status' => $payment_status,
        'awb' => $awb !== '' ? $awb : 'Pending courier pickup',
        'shipment_id' => $sr_shipment_id !== '' ? $sr_shipment_id : ($sr_order_id !== '' ? ('SR-' . $sr_order_id) : 'Processing at warehouse'),
        'courier_name' => $live ? $live['courier_name'] : '',
        'edd' => $live ? $live['edd'] : '',
        'tracking_url' => $tracking_url,
        'activities' => $live ? $live['activities'] : array(),
        'message' => 'Order ' . $order_num . ' status: ' . $order_status . '.',
    ));
}
add_action('wp_ajax_tattvah_track_order', 'tattvah_ajax_track_order');
add_action('wp_ajax_nopriv_tattvah_track_order', 'tattvah_ajax_track_order');
