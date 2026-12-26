<?php
/**
 * Tattvah Order CPT, Routing, Server-Side Cart Calculation & Validation Helpers
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Register the 'order' Custom Post Type.
 */
function tattvah_register_order_cpt()
{
    register_post_type('order', array(
        'labels' => array(
            'name'          => 'Orders',
            'singular_name' => 'Order',
            'menu_name'     => 'Orders',
        ),
        'public'       => false,
        'show_ui'      => true,
        'show_in_menu' => true,
        'query_var'    => false,
        'supports'     => array('title', 'custom-fields'),
        'menu_icon'    => 'dashicons-cart',
    ));
}
add_action('init', 'tattvah_register_order_cpt');

/**
 * Prevent 'order' CPT (even if synced from ACF/DB) from registering query_var='order',
 * which collides with WP_Query / get_posts() 'order' => 'DESC' parameter.
 */
add_filter('register_post_type_args', function ($args, $post_type) {
    if ($post_type === 'order') {
        $args['query_var'] = false;
    }
    return $args;
}, 20, 2);

/**
 * Look up non-trashed Order post IDs by exact meta key and value(s) without WP_Query interference.
 *
 * @param string       $meta_key    Post meta key.
 * @param string|array $meta_values Single value or list of candidate values.
 * @param int          $limit       Max rows to return.
 * @return int[]
 */
function tattvah_find_order_ids_by_meta($meta_key, $meta_values, $limit = 5)
{
    global $wpdb;
    $values = is_array($meta_values) ? array_values($meta_values) : array($meta_values);
    $values = array_values(array_filter(array_map('strval', $values), function ($v) {
        return $v !== '';
    }));
    if (empty($values)) {
        return array();
    }

    $placeholders = implode(', ', array_fill(0, count($values), '%s'));
    $params = array_merge(array((string) $meta_key), $values, array(max(1, intval($limit))));
    $sql = $wpdb->prepare(
        "SELECT DISTINCT pm.post_id
         FROM {$wpdb->postmeta} pm
         INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
         WHERE pm.meta_key = %s
           AND pm.meta_value IN ($placeholders)
           AND p.post_type = 'order'
           AND p.post_status NOT IN ('trash', 'auto-draft')
         ORDER BY p.ID DESC
         LIMIT %d",
        $params
    );

    $ids = $wpdb->get_col($sql);
    return array_map('intval', is_array($ids) ? $ids : array());
}

/**
 * Prevent WordPress from treating /thank-you/ and /track-order/ as 404 when
 * no physical WP Page exists for those slugs (fixes <title> & HTTP 200).
 */
function tattvah_fix_virtual_order_routes()
{
    if (is_admin()) {
        return;
    }

    $req_uri = isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '';
    $path = trim((string) parse_url($req_uri, PHP_URL_PATH), '/');

    if (!in_array($path, array('thank-you', 'track-order'), true)) {
        return;
    }

    global $wp_query;
    if ($wp_query && $wp_query->is_404) {
        $wp_query->is_404 = false;
        $wp_query->is_page = true;
        $wp_query->is_singular = true;
        $wp_query->set('pagename', $path);

        if (empty($wp_query->queried_object)) {
            $virtual_post = new WP_Post((object) array(
                'ID'         => 0,
                'post_type'  => 'page',
                'post_name'  => $path,
                'post_title' => ($path === 'thank-you') ? 'Order Confirmed' : 'Track Your Order',
                'post_status'=> 'publish',
            ));
            $wp_query->queried_object = $virtual_post;
            $wp_query->queried_object_id = 0;
        }
        status_header(200);
    }
}
add_action('wp', 'tattvah_fix_virtual_order_routes', 1);

/**
 * Ensure /thank-you/ and /track-order/ resolve cleanly to theme templates
 * even if WP page assignments differ.
 */
function tattvah_order_template_routing($template)
{
    if (is_admin()) {
        return $template;
    }

    $req_uri = isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '';
    $path = trim((string) parse_url($req_uri, PHP_URL_PATH), '/');

    $route_map = array(
        'thank-you'   => 'page-thank-you.php',
        'track-order' => 'page-track-order.php',
    );

    if (isset($route_map[$path])) {
        $file = get_template_directory() . '/' . $route_map[$path];
        if (file_exists($file)) {
            status_header(200);
            return $file;
        }
    }

    return $template;
}
add_filter('template_include', 'tattvah_order_template_routing', 99);

/**
 * Load Indian states list from theme citydata/states.json.
 *
 * @return string[]
 */
function tattvah_get_indian_states()
{
    static $cached_states = null;
    if ($cached_states !== null) {
        return $cached_states;
    }

    $states_file = get_template_directory() . '/citydata/states.json';
    $states = array();

    if (file_exists($states_file)) {
        $raw = file_get_contents($states_file);
        $decoded = json_decode((string) $raw, true);
        if (is_array($decoded)) {
            foreach ($decoded as $row) {
                if (isset($row['country_id'], $row['name']) && (string) $row['country_id'] === '101') {
                    $name = trim((string) $row['name']);
                    if ($name !== '') {
                        $states[] = $name;
                    }
                }
            }
        }
    }

    if (empty($states)) {
        $states = array(
            'Andhra Pradesh', 'Arunachal Pradesh', 'Assam', 'Bihar', 'Chhattisgarh',
            'Delhi', 'Goa', 'Gujarat', 'Haryana', 'Himachal Pradesh', 'Jharkhand',
            'Karnataka', 'Kerala', 'Madhya Pradesh', 'Maharashtra', 'Manipur',
            'Meghalaya', 'Mizoram', 'Nagaland', 'Odisha', 'Punjab', 'Rajasthan',
            'Sikkim', 'Tamil Nadu', 'Telangana', 'Tripura', 'Uttar Pradesh',
            'Uttarakhand', 'West Bengal',
        );
    }

    if (!in_array('Ladakh', $states, true)) {
        $states[] = 'Ladakh';
        sort($states);
    }

    $cached_states = $states;
    return $cached_states;
}

/**
 * Verify whether a product's stock_status allows purchase.
 * Blocks explicit 'Out of Stock', 'Unavailable', 'Sold Out', or '0 units'.
 *
 * @param int $product_id WP product post ID.
 * @return bool
 */
function tattvah_is_product_in_stock($product_id)
{
    if (function_exists('tattvah_get_product_stock_qty')) {
        $stock_qty = tattvah_get_product_stock_qty($product_id);
        if ($stock_qty !== null) {
            return ($stock_qty > 0);
        }
    }

    $stock_status = function_exists('get_field') ? get_field('stock_status', $product_id) : '';
    if (!$stock_status) {
        $stock_status = get_post_meta($product_id, 'stock_status', true);
    }
    $clean = strtolower(trim((string) $stock_status));
    if ($clean === '') {
        return true;
    }

    if (strpos($clean, 'out of stock') !== false || strpos($clean, 'sold out') !== false || strpos($clean, 'unavailable') !== false) {
        return false;
    }
    if (preg_match('/\(\s*0\s*units?\s*\)|\b0\s*units?\b/i', $clean)) {
        return false;
    }

    return true;
}

/**
 * Check whether an email is authorized for the ₹1 Penny-Test bypass.
 * Configuration lives strictly in wp-config.php (never hardcoded in theme code).
 *
 * @param string $email Customer email.
 * @return bool
 */
function tattvah_is_penny_test_email($email)
{
    if (!defined('TATTVAH_PENNY_TEST_ENABLED') || !TATTVAH_PENNY_TEST_ENABLED) {
        return false;
    }
    if (!defined('TATTVAH_PENNY_TEST_EMAILS') || empty(TATTVAH_PENNY_TEST_EMAILS)) {
        return false;
    }

    $normalized_email = strtolower(trim(sanitize_email((string) $email)));
    if ($normalized_email === '') {
        return false;
    }

    $raw_list = TATTVAH_PENNY_TEST_EMAILS;
    $allowed = is_array($raw_list)
        ? $raw_list
        : array_map('trim', explode(',', (string) $raw_list));

    $allowed = array_filter(array_map(function ($entry) {
        return strtolower(trim(sanitize_email((string) $entry)));
    }, $allowed));

    return in_array($normalized_email, $allowed, true);
}

/**
 * Fetch authoritative unit price of a Tattvah product post from WordPress DB.
 *
 * @param int $product_id WP product post ID.
 * @return float
 */
function tattvah_get_product_unit_price($product_id)
{
    $price = function_exists('get_field') ? get_field('selling_price', $product_id) : '';
    if (!$price) {
        $price = get_post_meta($product_id, 'selling_price', true);
    }
    if (!$price && function_exists('get_field')) {
        $price = get_field('regular_price', $product_id);
    }
    if (!$price) {
        $price = get_post_meta($product_id, 'regular_price', true);
    }

    $clean = preg_replace('/[^0-9.]/', '', (string) $price);
    if ($clean === '' || substr_count($clean, '.') > 1) {
        $parts = explode('.', $clean);
        $clean = count($parts) >= 2 ? ($parts[0] . '.' . implode('', array_slice($parts, 1))) : $clean;
    }
    return ($clean !== '' && is_numeric($clean)) ? floatval($clean) : 0.0;
}

/**
 * Recalculate cart items, prices, and totals strictly on the server.
 * Ignores any client-submitted prices to prevent client-side price tampering.
 *
 * @param array $raw_cart Decoded cart array from client request.
 * @return array|WP_Error
 */
function tattvah_calculate_server_cart($raw_cart)
{
    if (!is_array($raw_cart) || empty($raw_cart)) {
        return new WP_Error('empty_cart', 'Your cart is empty.');
    }

    $merged_entries = array();
    $total_qty_by_product = array();
    $client_titles = array();
    foreach ($raw_cart as $entry) {
        if (!is_array($entry)) {
            continue;
        }
        $raw_id = isset($entry['id']) ? (string) $entry['id'] : '';
        $pid = intval($raw_id);
        $qty = isset($entry['quantity']) ? intval($entry['quantity']) : 0;
        if ($pid <= 0 || $qty <= 0) {
            continue;
        }

        $variation = isset($entry['variation']) ? sanitize_text_field((string) $entry['variation']) : '';
        if ($variation === '' && strpos($raw_id, '__') !== false) {
            $parts = explode('__', $raw_id, 2);
            $variation = sanitize_text_field(str_replace('-', ' ', $parts[1]));
        }
        $var_slug = $variation !== '' ? sanitize_title($variation) : '';
        $cart_key = $pid . '|' . $var_slug;

        if (!empty($entry['title']) && !isset($client_titles[$pid])) {
            $client_titles[$pid] = sanitize_text_field((string) $entry['title']);
        }
        if (!isset($merged_entries[$cart_key])) {
            $merged_entries[$cart_key] = array(
                'product_id' => $pid,
                'variation'  => $variation,
                'quantity'   => 0,
            );
        }
        $merged_entries[$cart_key]['quantity'] = min(99, $merged_entries[$cart_key]['quantity'] + $qty);
        $total_qty_by_product[$pid] = ($total_qty_by_product[$pid] ?? 0) + $qty;
    }

    if (empty($merged_entries)) {
        return new WP_Error('invalid_cart', 'No valid products found in your cart.');
    }

    $items = array();
    $subtotal = 0.0;
    $summary_lines = array();
    $unavailable = array();

    foreach ($merged_entries as $cart_entry) {
        $product_id = $cart_entry['product_id'];
        $qty = $cart_entry['quantity'];
        $variation_input = $cart_entry['variation'];

        $post = get_post($product_id);
        if (!$post || $post->post_type !== 'product' || $post->post_status !== 'publish' || !tattvah_is_product_in_stock($product_id)) {
            $label = ($post && $post->post_title) ? $post->post_title : ($client_titles[$product_id] ?? ('Product #' . $product_id));
            $unavailable[] = array('id' => $product_id, 'title' => $label);
            continue;
        }

        $matched_var = ($variation_input !== '' && function_exists('tattvah_find_product_variation'))
            ? tattvah_find_product_variation($product_id, $variation_input)
            : null;

        $unit_price = $matched_var ? floatval($matched_var['price']) : tattvah_get_product_unit_price($product_id);
        if ($unit_price <= 0) {
            return new WP_Error('invalid_price', 'Unable to verify price for "' . get_the_title($product_id) . '". Please contact support.');
        }

        $stock_qty = function_exists('tattvah_get_product_stock_qty') ? tattvah_get_product_stock_qty($product_id) : null;
        $requested_total_qty = $total_qty_by_product[$product_id] ?? $qty;
        if ($stock_qty !== null && $requested_total_qty > $stock_qty) {
            $clean_title = html_entity_decode(get_the_title($product_id), ENT_QUOTES, 'UTF-8');
            return new WP_Error(
                'insufficient_stock',
                'Only ' . intval($stock_qty) . ' unit(s) of "' . $clean_title . '" are currently available.'
            );
        }

        $sku = function_exists('get_field') ? get_field('product_sku', $product_id) : '';
        if (!$sku) {
            $sku = get_post_meta($product_id, 'product_sku', true);
        }
        $sku = $sku ? sanitize_text_field((string) $sku) : ('TAT-' . $product_id);
        if ($matched_var) {
            $sku = !empty($matched_var['sku']) ? $matched_var['sku'] : ($sku . '-' . strtoupper($matched_var['slug']));
        }

        $image = ($matched_var && !empty($matched_var['image'])) ? $matched_var['image'] : '';
        if (!$image) {
            $image = function_exists('get_field') ? get_field('gallery_image_1', $product_id) : '';
            if (!$image) {
                $image = get_post_meta($product_id, 'gallery_image_1', true);
            }
            if (is_array($image) && isset($image['url'])) {
                $image = $image['url'];
            }
        }

        $line_total = round($unit_price * $qty, 2);
        $subtotal += $line_total;
        $title = html_entity_decode(get_the_title($product_id), ENT_QUOTES, 'UTF-8');
        if ($matched_var) {
            $title .= ' (' . $matched_var['label'] . ')';
        }

        $items[] = array(
            'product_id' => $product_id,
            'title'      => $title,
            'variation'  => $matched_var ? $matched_var['label'] : '',
            'weight'     => $matched_var ? floatval($matched_var['weight']) : 0.0,
            'sku'        => $sku,
            'price'      => $unit_price,
            'quantity'   => $qty,
            'line_total' => $line_total,
            'image'      => $image ? esc_url_raw((string) $image) : '',
        );

        $summary_lines[] = $title . ' (x' . $qty . ') - Rs. ' . number_format($line_total, 2, '.', '');
    }

    if (!empty($unavailable)) {
        $names = implode(', ', wp_list_pluck($unavailable, 'title'));
        return new WP_Error(
            'invalid_product',
            $names . ' is no longer available. Please remove it from your cart to continue.',
            array('unavailable_items' => $unavailable)
        );
    }

    $subtotal = round($subtotal, 2);
    $shipping_fee = tattvah_calculate_shipping_fee($subtotal);
    $shipping_fee = floatval(apply_filters('tattvah_shipping_fee', $shipping_fee, $subtotal, $items));
    $total = round(max(0.0, $subtotal + $shipping_fee), 2);

    return array(
        'items'        => $items,
        'subtotal'     => $subtotal,
        'shipping_fee' => $shipping_fee,
        'total'        => $total,
        'summary_text' => implode("\n", $summary_lines),
    );
}

/**
 * Retrieve configured shipping threshold and flat fee.
 *
 * @return array { threshold: float, flat_fee: float }
 */
function tattvah_get_shipping_rules()
{
    $threshold = defined('TATTVAH_FREE_SHIPPING_THRESHOLD') ? floatval(TATTVAH_FREE_SHIPPING_THRESHOLD) : 700.0;
    $flat_fee  = defined('TATTVAH_FLAT_SHIPPING_FEE') ? floatval(TATTVAH_FLAT_SHIPPING_FEE) : 70.0;

    return array(
        'threshold' => max(0.0, $threshold),
        'flat_fee'  => max(0.0, $flat_fee),
    );
}

/**
 * Calculate shipping fee from items subtotal:
 * Free shipping for orders >= threshold (Rs. 700), flat fee (Rs. 70) below threshold.
 *
 * @param float $subtotal Server-calculated items subtotal.
 * @return float
 */
function tattvah_calculate_shipping_fee($subtotal)
{
    $subtotal = floatval($subtotal);
    if ($subtotal <= 0.0) {
        return 0.0;
    }

    $rules = tattvah_get_shipping_rules();
    return ($subtotal >= $rules['threshold']) ? 0.0 : $rules['flat_fee'];
}

/**
 * Validate and sanitize customer billing & shipping fields from checkout POST.
 *
 * @param array $input Raw $_POST data.
 * @return array|WP_Error
 */
function tattvah_validate_checkout_customer($input)
{
    $billing_first_name = isset($input['billing_first_name']) ? sanitize_text_field(wp_unslash($input['billing_first_name'])) : '';
    $billing_last_name  = isset($input['billing_last_name']) ? sanitize_text_field(wp_unslash($input['billing_last_name'])) : '';
    $billing_email      = isset($input['billing_email']) ? sanitize_email(wp_unslash($input['billing_email'])) : '';
    $billing_phone_raw  = isset($input['billing_phone']) ? sanitize_text_field(wp_unslash($input['billing_phone'])) : '';
    $billing_address    = isset($input['billing_address']) ? sanitize_textarea_field(wp_unslash($input['billing_address'])) : '';
    $billing_city       = isset($input['billing_city']) ? sanitize_text_field(wp_unslash($input['billing_city'])) : '';
    $billing_state      = isset($input['billing_state']) ? sanitize_text_field(wp_unslash($input['billing_state'])) : '';
    $billing_postcode   = isset($input['billing_postcode']) ? preg_replace('/\s+/', '', sanitize_text_field(wp_unslash($input['billing_postcode']))) : '';
    $order_notes        = isset($input['order_notes']) ? sanitize_textarea_field(wp_unslash($input['order_notes'])) : '';
    $payment_method     = isset($input['payment_method']) ? sanitize_text_field(wp_unslash($input['payment_method'])) : 'upi';

    if ($billing_first_name === '' || $billing_last_name === '' || $billing_address === '' || $billing_city === '' || $billing_state === '') {
        return new WP_Error('missing_fields', 'Please fill in all required billing and state fields.');
    }

    if (!is_email($billing_email)) {
        return new WP_Error('invalid_email', 'Please enter a valid email address.');
    }

    $phone_digits = preg_replace('/\D+/', '', $billing_phone_raw);
    if (strlen($phone_digits) > 10 && substr($phone_digits, 0, 2) === '91') {
        $phone_digits = substr($phone_digits, 2);
    }
    if (strlen($phone_digits) === 11 && $phone_digits[0] === '0') {
        $phone_digits = substr($phone_digits, 1);
    }
    if (strlen($phone_digits) !== 10 || preg_match('/^(\d)\1{9}$/', $phone_digits)) {
        return new WP_Error('invalid_phone', 'Please enter a valid 10-digit Indian mobile number.');
    }

    if (!preg_match('/^[1-9][0-9]{5}$/', $billing_postcode)) {
        return new WP_Error('invalid_pincode', 'Please enter a valid 6-digit Indian PIN code.');
    }

    if (!in_array($payment_method, array('upi', 'online'), true)) {
        return new WP_Error('invalid_payment_method', 'Cash on Delivery is currently unavailable. Please choose an online payment method.');
    }

    $ship_to_different = !empty($input['ship_to_different']) && $input['ship_to_different'] !== 'false' && $input['ship_to_different'] !== '0';

    $shipping_first_name = $billing_first_name;
    $shipping_last_name  = $billing_last_name;
    $shipping_address    = $billing_address;
    $shipping_city       = $billing_city;
    $shipping_state      = $billing_state;
    $shipping_postcode   = $billing_postcode;

    if ($ship_to_different) {
        $shipping_first_name = isset($input['shipping_first_name']) ? sanitize_text_field(wp_unslash($input['shipping_first_name'])) : '';
        $shipping_last_name  = isset($input['shipping_last_name']) ? sanitize_text_field(wp_unslash($input['shipping_last_name'])) : '';
        $shipping_address    = isset($input['shipping_address']) ? sanitize_textarea_field(wp_unslash($input['shipping_address'])) : '';
        $shipping_city       = isset($input['shipping_city']) ? sanitize_text_field(wp_unslash($input['shipping_city'])) : '';
        $shipping_state      = isset($input['shipping_state']) ? sanitize_text_field(wp_unslash($input['shipping_state'])) : '';
        $shipping_postcode   = isset($input['shipping_postcode']) ? preg_replace('/\s+/', '', sanitize_text_field(wp_unslash($input['shipping_postcode']))) : '';

        if ($shipping_first_name === '' || $shipping_last_name === '' || $shipping_address === '' || $shipping_city === '' || $shipping_state === '') {
            return new WP_Error('missing_shipping_fields', 'Please complete all required shipping address fields.');
        }
        if (!preg_match('/^[1-9][0-9]{5}$/', $shipping_postcode)) {
            return new WP_Error('invalid_shipping_pincode', 'Please enter a valid 6-digit Indian shipping PIN code.');
        }
    }

    return array(
        'billing_first_name'  => $billing_first_name,
        'billing_last_name'   => $billing_last_name,
        'billing_name'        => trim($billing_first_name . ' ' . $billing_last_name),
        'billing_email'       => $billing_email,
        'billing_phone'       => $phone_digits,
        'billing_address'     => $billing_address,
        'billing_city'        => $billing_city,
        'billing_state'       => $billing_state,
        'billing_postcode'    => $billing_postcode,
        'ship_to_different'   => $ship_to_different,
        'shipping_first_name' => $shipping_first_name,
        'shipping_last_name'  => $shipping_last_name,
        'shipping_name'       => trim($shipping_first_name . ' ' . $shipping_last_name),
        'shipping_address'    => $shipping_address,
        'shipping_city'       => $shipping_city,
        'shipping_state'      => $shipping_state,
        'shipping_postcode'   => $shipping_postcode,
        'order_notes'         => $order_notes,
        'payment_method'      => $payment_method,
    );
}

/**
 * Return current time in Indian Standard Time (Asia/Kolkata) regardless of WP timezone setting.
 *
 * @param string $format PHP date format.
 * @return string
 */
function tattvah_current_ist_time($format = 'Y-m-d H:i:s')
{
    $dt = new DateTimeImmutable('now', new DateTimeZone('Asia/Kolkata'));
    return $dt->format($format);
}

/**
 * Create a WordPress 'order' post with locked server-side totals and secret order_key.
 *
 * @param array  $customer       Sanitized customer data.
 * @param array  $cart           Server-calculated cart data.
 * @param string $payment_status Initial payment status.
 * @param string $order_status   Initial order status.
 * @param bool   $is_penny_test  Whether ₹1 penny-test mode applies.
 * @return array|WP_Error { order_id, order_num, order_key }
 */
function tattvah_insert_order_post($customer, $cart, $payment_status, $order_status, $is_penny_test = false)
{
    $random_suffix = strtoupper(wp_generate_password(6, false, false));
    $order_num = ($is_penny_test ? 'TEST-TAT-' : 'TAT-') . $random_suffix;
    $order_key = wp_generate_password(24, false, false);

    $title_prefix = $is_penny_test ? '[TEST] ' : '';
    $order_title = $title_prefix . 'Order #' . $order_num . ' by ' . $customer['billing_name'] . ' (' . tattvah_current_ist_time('Y-m-d h:i A') . ' IST)';

    $order_id = wp_insert_post(array(
        'post_title'  => $order_title,
        'post_type'   => 'order',
        'post_status' => 'publish',
    ), true);

    if (is_wp_error($order_id) || !$order_id) {
        return new WP_Error('order_insert_failed', 'Unable to create order record. Please try again.');
    }

    $payable_amount = $is_penny_test ? 1.00 : $cart['total'];

    update_post_meta($order_id, '_tattvah_order_num', $order_num);
    update_post_meta($order_id, '_tattvah_order_key', $order_key);
    update_post_meta($order_id, '_is_penny_test', $is_penny_test ? 'yes' : 'no');
    update_post_meta($order_id, '_payment_status', $payment_status);
    update_post_meta($order_id, '_order_status', $order_status);

    // Billing meta (kept compatible with existing custom field keys too)
    update_post_meta($order_id, 'billing_first_name', $customer['billing_first_name']);
    update_post_meta($order_id, 'billing_last_name', $customer['billing_last_name']);
    update_post_meta($order_id, 'billing_name', $customer['billing_name']);
    update_post_meta($order_id, 'billing_email', $customer['billing_email']);
    update_post_meta($order_id, 'billing_phone', $customer['billing_phone']);
    update_post_meta($order_id, 'billing_address', $customer['billing_address']);
    update_post_meta($order_id, 'billing_city', $customer['billing_city']);
    update_post_meta($order_id, 'billing_state', $customer['billing_state']);
    update_post_meta($order_id, 'billing_postcode', $customer['billing_postcode']);

    // Shipping meta
    update_post_meta($order_id, '_ship_to_different', $customer['ship_to_different'] ? 'yes' : 'no');
    update_post_meta($order_id, 'shipping_first_name', $customer['shipping_first_name']);
    update_post_meta($order_id, 'shipping_last_name', $customer['shipping_last_name']);
    update_post_meta($order_id, 'shipping_name', $customer['shipping_name']);
    update_post_meta($order_id, 'shipping_address', $customer['shipping_address']);
    update_post_meta($order_id, 'shipping_city', $customer['shipping_city']);
    update_post_meta($order_id, 'shipping_state', $customer['shipping_state']);
    update_post_meta($order_id, 'shipping_postcode', $customer['shipping_postcode']);

    update_post_meta($order_id, 'order_notes', $customer['order_notes']);
    update_post_meta($order_id, 'payment_method', $customer['payment_method']);
    update_post_meta($order_id, 'order_items', $cart['summary_text']);
    update_post_meta($order_id, '_order_items_data', $cart['items']);
    update_post_meta($order_id, '_order_subtotal', $cart['subtotal']);
    update_post_meta($order_id, '_shipping_fee', $cart['shipping_fee']);
    update_post_meta($order_id, 'order_total', $cart['total']);
    update_post_meta($order_id, '_payable_amount', $payable_amount);

    return array(
        'order_id'  => $order_id,
        'order_num' => $order_num,
        'order_key' => $order_key,
    );
}

/**
 * Build secure Thank You page URL with ownership key.
 *
 * @param int    $order_id  WP order ID.
 * @param string $order_key Secret order key.
 * @return string
 */
function tattvah_get_thank_you_url($order_id, $order_key)
{
    return add_query_arg(array(
        'order_id'  => intval($order_id),
        'order_key' => $order_key,
    ), home_url('/thank-you/'));
}

/**
 * AJAX: Sync client localStorage cart against live WordPress products on checkout load.
 * Flags deleted/unpublished products and returns authoritative server prices.
 */
function tattvah_ajax_validate_cart()
{
    check_ajax_referer('tattvah_checkout_nonce', 'nonce');

    $raw_cart = isset($_POST['cart']) ? json_decode(wp_unslash($_POST['cart']), true) : array();
    if (!is_array($raw_cart) || empty($raw_cart)) {
        wp_send_json_success(array(
            'valid_items'   => array(),
            'removed_items' => array(),
            'subtotal'      => 0,
        ));
    }

    $valid_items    = array();
    $removed_items  = array();
    $adjusted_items = array();
    $subtotal       = 0.0;

    foreach ($raw_cart as $entry) {
        if (!is_array($entry)) {
            continue;
        }
        $raw_id = isset($entry['id']) ? (string) $entry['id'] : '';
        $pid = intval($raw_id);
        $qty = isset($entry['quantity']) ? max(1, min(99, intval($entry['quantity']))) : 1;
        $client_title = isset($entry['title']) ? sanitize_text_field((string) $entry['title']) : ('Product #' . $pid);

        $variation_input = isset($entry['variation']) ? sanitize_text_field((string) $entry['variation']) : '';
        if ($variation_input === '' && strpos($raw_id, '__') !== false) {
            $parts = explode('__', $raw_id, 2);
            $variation_input = sanitize_text_field(str_replace('-', ' ', $parts[1]));
        }

        $post = $pid > 0 ? get_post($pid) : null;
        if (!$post || $post->post_type !== 'product' || $post->post_status !== 'publish' || !tattvah_is_product_in_stock($pid)) {
            $removed_items[] = array(
                'id'    => $raw_id !== '' ? $raw_id : $pid,
                'title' => ($post && $post->post_title) ? html_entity_decode($post->post_title, ENT_QUOTES, 'UTF-8') : $client_title,
            );
            continue;
        }

        $matched_var = ($variation_input !== '' && function_exists('tattvah_find_product_variation'))
            ? tattvah_find_product_variation($pid, $variation_input)
            : null;

        $unit_price = $matched_var ? floatval($matched_var['price']) : tattvah_get_product_unit_price($pid);
        if ($unit_price <= 0) {
            $removed_items[] = array(
                'id'    => $raw_id !== '' ? $raw_id : $pid,
                'title' => html_entity_decode(get_the_title($pid), ENT_QUOTES, 'UTF-8'),
            );
            continue;
        }

        $title = html_entity_decode(get_the_title($pid), ENT_QUOTES, 'UTF-8');
        if ($matched_var) {
            $title .= ' (' . $matched_var['label'] . ')';
        }

        $stock_qty = function_exists('tattvah_get_product_stock_qty') ? tattvah_get_product_stock_qty($pid) : null;
        if ($stock_qty !== null && $qty > $stock_qty) {
            $qty = max(1, $stock_qty);
            $adjusted_items[] = array(
                'id'        => $matched_var ? ($pid . '__' . $matched_var['slug']) : $pid,
                'title'     => $title,
                'stock_qty' => $stock_qty,
            );
        }

        $image = ($matched_var && !empty($matched_var['image'])) ? $matched_var['image'] : '';
        if (!$image) {
            $image = function_exists('get_field') ? get_field('gallery_image_1', $pid) : '';
            if (!$image) {
                $image = get_post_meta($pid, 'gallery_image_1', true);
            }
            if (is_array($image) && isset($image['url'])) {
                $image = $image['url'];
            }
            if (!$image && !empty($entry['image'])) {
                $image = esc_url_raw((string) $entry['image']);
            }
        }

        $subtotal += ($unit_price * $qty);

        $item_payload = array(
            'id'        => $matched_var ? ($pid . '__' . $matched_var['slug']) : (string) $pid,
            'title'     => $title,
            'price'     => $unit_price,
            'image'     => $image ? esc_url_raw((string) $image) : '',
            'quantity'  => $qty,
            'stock_qty' => $stock_qty,
        );
        if ($matched_var) {
            $item_payload['variation'] = $matched_var['label'];
            if (!empty($matched_var['sku'])) {
                $item_payload['sku'] = $matched_var['sku'];
            }
        }
        $valid_items[] = $item_payload;
    }

    $rules        = tattvah_get_shipping_rules();
    $subtotal     = round($subtotal, 2);
    $shipping_fee = tattvah_calculate_shipping_fee($subtotal);
    $total        = round(max(0.0, $subtotal + $shipping_fee), 2);

    wp_send_json_success(array(
        'valid_items'             => $valid_items,
        'removed_items'           => $removed_items,
        'adjusted_items'          => $adjusted_items,
        'subtotal'                => $subtotal,
        'shipping_fee'            => $shipping_fee,
        'total'                   => $total,
        'free_shipping_threshold' => $rules['threshold'],
        'flat_shipping_fee'       => $rules['flat_fee'],
    ));
}
add_action('wp_ajax_tattvah_validate_cart', 'tattvah_ajax_validate_cart');
add_action('wp_ajax_nopriv_tattvah_validate_cart', 'tattvah_ajax_validate_cart');
