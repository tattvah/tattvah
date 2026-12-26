<?php
/**
 * Tattvah Product Inventory Management Module
 * - Registers numeric 'stock_quantity' ACF field on Products (auto-synced to ACF Field Groups)
 * - Auto-seeds 'stock_quantity' once from existing 'stock_status' text (e.g. "Available (40 units)" -> 40)
 * - Atomically deducts stock on verified Paid orders (idempotent under concurrency/webhooks)
 * - Keeps 'stock_status' synced ("Out of Stock" at 0, "Available (N units)" when > 0)
 * - Displays live Stock column on WP Admin -> Products list
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Auto-import 'Product Inventory' ACF field group into WP DB so it works identically on Local and Live.
 */
function tattvah_sync_product_inventory_acf_group()
{
    if (!function_exists('acf_import_field_group')) {
        return;
    }

    $sync_version = '1.1.0';
    if (get_option('tattvah_product_inventory_acf_version') === $sync_version) {
        return;
    }

    $json_file = get_template_directory() . '/acf-json/group_tattvah_product_inventory.json';
    if (!file_exists($json_file)) {
        return;
    }

    $field_group = json_decode((string) file_get_contents($json_file), true);
    if (!is_array($field_group) || empty($field_group['key'])) {
        return;
    }

    if (function_exists('acf_get_internal_post_type_post')) {
        $existing = acf_get_internal_post_type_post($field_group['key'], 'acf-field-group');
        if ($existing && !empty($existing->ID)) {
            $field_group['ID'] = intval($existing->ID);
        }
    }

    acf_import_field_group($field_group);
    update_option('tattvah_product_inventory_acf_version', $sync_version);
}
add_action('admin_init', 'tattvah_sync_product_inventory_acf_group');

/**
 * Parse numeric unit count from legacy text stock_status (e.g. "Available (40 units)" -> 40, "Out of Stock" -> 0).
 * Returns null if no clear stock count or out-of-stock indicator exists.
 *
 * @param string $stock_status Raw stock_status meta value.
 * @return int|null
 */
function tattvah_parse_stock_qty_from_status($stock_status)
{
    $clean = strtolower(trim((string) $stock_status));
    if ($clean === '') {
        return null;
    }

    if (strpos($clean, 'out of stock') !== false || strpos($clean, 'sold out') !== false || strpos($clean, 'unavailable') !== false) {
        return 0;
    }

    if (preg_match('/(\d+)\s*units?/i', $clean, $m)) {
        return max(0, intval($m[1]));
    }

    if (preg_match('/\b(\d+)\b/', $clean, $m)) {
        return max(0, intval($m[1]));
    }

    return null;
}

/**
 * Format human-readable stock_status text from numeric stock quantity.
 *
 * @param int $qty Stock quantity.
 * @return string
 */
function tattvah_format_stock_status_label($qty)
{
    $qty = max(0, intval($qty));
    if ($qty <= 0) {
        return 'Out of Stock';
    }
    return 'Available (' . $qty . ' ' . ($qty === 1 ? 'unit' : 'units') . ')';
}

/**
 * Retrieve numeric stock quantity for a product, lazily auto-seeding from stock_status if not initialized yet.
 * Returns null only if product tracks neither stock_quantity nor parseable stock_status.
 *
 * @param int $product_id Product post ID.
 * @return int|null
 */
function tattvah_get_product_stock_qty($product_id)
{
    $product_id = intval($product_id);
    if ($product_id <= 0) {
        return null;
    }

    $raw_qty = get_post_meta($product_id, 'stock_quantity', true);
    if ($raw_qty !== '' && $raw_qty !== null && is_numeric($raw_qty)) {
        return max(0, intval($raw_qty));
    }

    $raw_status = (string) get_post_meta($product_id, 'stock_status', true);
    if ($raw_status === '' && function_exists('get_field')) {
        $raw_status = (string) get_field('stock_status', $product_id);
    }

    $parsed = tattvah_parse_stock_qty_from_status($raw_status);
    if ($parsed !== null) {
        update_post_meta($product_id, 'stock_quantity', $parsed);
        return $parsed;
    }

    return null;
}

/**
 * Persist stock_quantity and keep stock_status synced cleanly without firing recursive save hooks.
 *
 * @param int $product_id Product post ID.
 * @param int $new_qty    New non-negative stock quantity.
 */
function tattvah_sync_product_stock_status($product_id, $new_qty)
{
    $product_id = intval($product_id);
    $new_qty = max(0, intval($new_qty));

    $GLOBALS['tattvah_syncing_stock_' . $product_id] = true;
    update_post_meta($product_id, 'stock_quantity', $new_qty);
    update_post_meta($product_id, 'stock_status', tattvah_format_stock_status_label($new_qty));
    clean_post_cache($product_id);
    unset($GLOBALS['tattvah_syncing_stock_' . $product_id]);
}

/**
 * One-time idempotent bulk seeder: populates stock_quantity across all existing products
 * from their existing stock_status strings on both Local and Live automatically.
 */
function tattvah_seed_initial_product_stock()
{
    $seed_version = '1';
    if (get_option('tattvah_product_stock_seeded_v1') === $seed_version) {
        return;
    }

    global $wpdb;
    $product_ids = $wpdb->get_col(
        "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'product' AND post_status NOT IN ('trash', 'auto-draft')"
    );

    if (is_array($product_ids)) {
        foreach ($product_ids as $pid) {
            tattvah_get_product_stock_qty(intval($pid));
        }
    }

    update_option('tattvah_product_stock_seeded_v1', $seed_version);
}
add_action('init', 'tattvah_seed_initial_product_stock', 25);

/**
 * Sync stock_status text when admin edits stock_quantity on a Product in WP Admin.
 */
function tattvah_on_acf_product_save($post_id)
{
    $pid = intval($post_id);
    if ($pid <= 0 || get_post_type($pid) !== 'product') {
        return;
    }
    if (!empty($GLOBALS['tattvah_syncing_stock_' . $pid])) {
        return;
    }

    $raw_qty = get_post_meta($pid, 'stock_quantity', true);
    if ($raw_qty !== '' && $raw_qty !== null && is_numeric($raw_qty)) {
        tattvah_sync_product_stock_status($pid, max(0, intval($raw_qty)));
    } else {
        $raw_status = (string) get_post_meta($pid, 'stock_status', true);
        $parsed = tattvah_parse_stock_qty_from_status($raw_status);
        if ($parsed !== null) {
            tattvah_sync_product_stock_status($pid, $parsed);
        }
    }
}
add_action('acf/save_post', 'tattvah_on_acf_product_save', 25);

/**
 * Atomically deduct product stock when an order is confirmed Paid.
 * Guarded by '_stock_deducted' meta so duplicate callbacks/webhooks never double-deduct.
 *
 * @param int $order_id WordPress order post ID.
 * @return bool
 */
function tattvah_deduct_order_stock($order_id)
{
    $order_id = intval($order_id);
    if ($order_id <= 0) {
        return false;
    }

    if (get_post_meta($order_id, '_stock_deducted', true) === 'yes') {
        return true;
    }

    $items = get_post_meta($order_id, '_order_items_data', true);
    if (!is_array($items) || empty($items)) {
        update_post_meta($order_id, '_stock_deducted', 'yes');
        return true;
    }

    global $wpdb;
    $summary = array();

    foreach ($items as $item) {
        $pid = isset($item['product_id']) ? intval($item['product_id']) : 0;
        $qty = isset($item['quantity']) ? max(1, intval($item['quantity'])) : 1;
        if ($pid <= 0) {
            continue;
        }

        $current_qty = tattvah_get_product_stock_qty($pid);
        if ($current_qty === null) {
            continue;
        }

        // Atomic conditional SQL decrement avoids read-modify-write race conditions
        $rows = $wpdb->query($wpdb->prepare(
            "UPDATE {$wpdb->postmeta}
             SET meta_value = CAST(meta_value AS SIGNED) - %d
             WHERE post_id = %d
               AND meta_key = 'stock_quantity'
               AND CAST(meta_value AS SIGNED) >= %d",
            $qty,
            $pid,
            $qty
        ));

        if ($rows === 0) {
            // Concurrent order dropped stock below $qty: clamp safely at 0
            $new_qty = 0;
        } else {
            clean_post_cache($pid);
            $fresh = get_post_meta($pid, 'stock_quantity', true);
            $new_qty = max(0, intval($fresh));
        }

        tattvah_sync_product_stock_status($pid, $new_qty);
        $summary[] = $pid . ':-' . $qty . '=>' . $new_qty;
    }

    update_post_meta($order_id, '_stock_deducted', 'yes');
    if (!empty($summary)) {
        update_post_meta($order_id, '_stock_deduction_log', implode('; ', $summary));
    }

    return true;
}

/**
 * Retrieve single-unit package weight (kg) and dimensions (cm) for a product.
 * Falls back cleanly to Shiprocket defaults when custom dimensions are not yet set.
 *
 * @param int $product_id Product post ID.
 * @return array { weight: float, length: float, breadth: float, height: float, has_custom_weight: bool, has_custom_dims: bool }
 */
function tattvah_get_product_package_specs($product_id)
{
    $product_id = intval($product_id);
    $read_num = function ($key) use ($product_id) {
        $val = get_post_meta($product_id, $key, true);
        if (($val === '' || $val === null) && function_exists('get_field')) {
            $val = get_field($key, $product_id);
        }
        return is_numeric($val) ? floatval($val) : 0.0;
    };

    $w = $read_num('package_weight');
    $l = $read_num('package_length');
    $b = $read_num('package_breadth');
    $h = $read_num('package_height');

    return array(
        'weight'            => ($w > 0) ? $w : 0.5,
        'length'            => ($l > 0) ? $l : 10.0,
        'breadth'           => ($b > 0) ? $b : 10.0,
        'height'            => ($h > 0) ? $h : 10.0,
        'has_custom_weight' => ($w > 0),
        'has_custom_dims'   => ($l > 0 && $b > 0 && $h > 0),
    );
}

/**
 * Dynamically calculate total order package weight (sum of unit weight * qty)
 * and stacked box dimensions (max L, max B, sum H * qty) for Shiprocket API.
 */
function tattvah_calculate_order_package_dimensions($defaults, $order_id, $items)
{
    if (!is_array($items) || empty($items)) {
        return $defaults;
    }

    $any_custom_weight = false;
    $any_custom_dims   = false;
    $total_weight      = 0.0;
    $max_l             = 0.0;
    $max_b             = 0.0;
    $total_h           = 0.0;

    foreach ($items as $item) {
        $pid = isset($item['product_id']) ? intval($item['product_id']) : 0;
        $qty = isset($item['quantity']) ? max(1, intval($item['quantity'])) : 1;
        if ($pid <= 0) {
            continue;
        }

        $spec = tattvah_get_product_package_specs($pid);
        $explicit_var_weight = isset($item['weight']) && floatval($item['weight']) > 0 ? floatval($item['weight']) : null;
        $parsed_var_weight = (!empty($item['variation']) && function_exists('tattvah_parse_weight_kg_from_label'))
            ? tattvah_parse_weight_kg_from_label($item['variation'])
            : null;
        $var_weight_kg = $explicit_var_weight !== null ? $explicit_var_weight : $parsed_var_weight;

        if ($var_weight_kg !== null) {
            $unit_weight = $var_weight_kg;
            $any_custom_weight = true;
        } else {
            $unit_weight = $spec['weight'];
            if ($spec['has_custom_weight']) {
                $any_custom_weight = true;
            }
        }
        if ($spec['has_custom_dims']) {
            $any_custom_dims = true;
        }

        $total_weight += ($unit_weight * $qty);
        $max_l = max($max_l, $spec['length']);
        $max_b = max($max_b, $spec['breadth']);
        $total_h += ($spec['height'] * $qty);
    }

    return array(
        'weight'  => $any_custom_weight ? round(max(0.05, $total_weight), 3) : floatval($defaults['weight'] ?? 0.5),
        'length'  => $any_custom_dims ? round(max(1.0, $max_l), 2) : floatval($defaults['length'] ?? 10),
        'breadth' => $any_custom_dims ? round(max(1.0, $max_b), 2) : floatval($defaults['breadth'] ?? 10),
        'height'  => $any_custom_dims ? round(max(1.0, $total_h), 2) : floatval($defaults['height'] ?? 10),
    );
}
add_filter('tattvah_shiprocket_package_dimensions', 'tattvah_calculate_order_package_dimensions', 10, 3);

/**
 * Add 'Stock & Parcel' summary column to WP Admin -> Products list table.
 */
add_filter('manage_product_posts_columns', function ($columns) {
    $updated = array();
    foreach ($columns as $k => $v) {
        $updated[$k] = $v;
        if ($k === 'title') {
            $updated['tattvah_stock'] = 'Stock & Parcel';
        }
    }
    if (!isset($updated['tattvah_stock'])) {
        $updated['tattvah_stock'] = 'Stock & Parcel';
    }
    return $updated;
});

add_action('manage_product_posts_custom_column', function ($column, $post_id) {
    if ($column !== 'tattvah_stock') {
        return;
    }

    $qty = tattvah_get_product_stock_qty($post_id);
    if ($qty === null) {
        echo '<span style="color:#6b7280;">Untracked</span>';
    } elseif ($qty <= 0) {
        echo '<strong style="color:#b91c1c;">Out of Stock (0)</strong>';
    } elseif ($qty <= 5) {
        echo '<strong style="color:#b45309;">Low: ' . esc_html($qty) . ' units</strong>';
    } else {
        echo '<strong style="color:#15803d;">' . esc_html($qty) . ' units</strong>';
    }

    $spec = tattvah_get_product_package_specs($post_id);
    if ($spec['has_custom_weight'] || $spec['has_custom_dims']) {
        echo '<br><small style="color:#374151;">' . esc_html($spec['weight']) . ' kg &bull; ' . esc_html($spec['length'] . 'x' . $spec['breadth'] . 'x' . $spec['height']) . ' cm</small>';
    } else {
        echo '<br><small style="color:#9ca3af;">0.5 kg default</small>';
    }
}, 10, 2);
