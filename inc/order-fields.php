<?php
/**
 * Tattvah Order Admin Fields, ACF JSON Sync & Read-Only Order Overview
 * - Auto-registers the 'Order Data' ACF Field Group into WP Admin -> ACF -> Field Groups
 *   and links it to the 'order' post type (safe & idempotent).
 * - Adds Order #, Customer, Total, Payment Status & Shiprocket Status columns to Orders list.
 * - Adds a clean read-only Items & Status overview box on Edit Order (no Retry action yet).
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Configure ACF Local JSON save/load paths if acf-json exists.
 */
add_filter('acf/settings/load_json', function ($paths) {
    $theme_acf_dir = get_template_directory() . '/acf-json';
    if (is_dir($theme_acf_dir) && !in_array($theme_acf_dir, $paths, true)) {
        $paths[] = $theme_acf_dir;
    }
    return $paths;
});

/**
 * Auto-import 'Order Data' ACF field group into the WP database so it appears
 * visibly in WP Admin -> ACF -> Field Groups and on every Order post.
 */
function tattvah_sync_order_acf_field_group()
{
    if (!function_exists('acf_import_field_group')) {
        return;
    }

    $sync_version = '1.0.0';
    if (get_option('tattvah_order_acf_synced_version') === $sync_version) {
        return;
    }

    $json_file = get_template_directory() . '/acf-json/group_tattvah_order_data.json';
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
    update_option('tattvah_order_acf_synced_version', $sync_version);
}
add_action('admin_init', 'tattvah_sync_order_acf_field_group');

/**
 * Add summary columns to the Orders admin list table.
 */
function tattvah_order_admin_columns($columns)
{
    $new_cols = array();
    $new_cols['cb'] = $columns['cb'] ?? '<input type="checkbox" />';
    $new_cols['title'] = 'Order';
    $new_cols['tattvah_customer'] = 'Customer';
    $new_cols['tattvah_total'] = 'Total';
    $new_cols['tattvah_payment'] = 'Payment';
    $new_cols['tattvah_shiprocket'] = 'Shiprocket';
    $new_cols['date'] = $columns['date'] ?? 'Date';
    return $new_cols;
}
add_filter('manage_order_posts_columns', 'tattvah_order_admin_columns');

/**
 * Render custom column values on the Orders admin list table.
 */
function tattvah_order_admin_column_content($column, $post_id)
{
    if ($column === 'tattvah_customer') {
        $name = (string) get_post_meta($post_id, 'billing_name', true);
        $email = (string) get_post_meta($post_id, 'billing_email', true);
        $phone = (string) get_post_meta($post_id, 'billing_phone', true);
        echo '<strong>' . esc_html($name ?: '—') . '</strong><br>';
        if ($email) {
            echo '<small>' . esc_html($email) . '</small><br>';
        }
        if ($phone) {
            echo '<small>' . esc_html($phone) . '</small>';
        }
    } elseif ($column === 'tattvah_total') {
        $total = floatval(get_post_meta($post_id, 'order_total', true));
        $is_penny = (get_post_meta($post_id, '_is_penny_test', true) === 'yes');
        echo '<strong>Rs. ' . esc_html(number_format($total, 0)) . '</strong>';
        if ($is_penny) {
            echo '<br><small style="color:#b45309;">Penny Test (Rs. 1)</small>';
        }
    } elseif ($column === 'tattvah_payment') {
        $p_status = (string) get_post_meta($post_id, '_payment_status', true) ?: 'Pending';
        $p_method = strtoupper((string) get_post_meta($post_id, 'payment_method', true));
        $color = ($p_status === 'Paid') ? '#15803d' : (stripos($p_status, 'Failed') !== false || stripos($p_status, 'Cancelled') !== false ? '#b91c1c' : '#92400e');
        echo '<span style="font-weight:600;color:' . esc_attr($color) . ';">' . esc_html($p_status) . '</span>';
        if ($p_method) {
            echo '<br><small>' . esc_html($p_method) . '</small>';
        }
    } elseif ($column === 'tattvah_shiprocket') {
        $sr_status = (string) get_post_meta($post_id, '_shiprocket_status', true) ?: 'Not Pushed';
        $sr_awb = (string) get_post_meta($post_id, '_shiprocket_awb', true);
        echo '<span>' . esc_html($sr_status) . '</span>';
        if ($sr_awb) {
            echo '<br><small>AWB: ' . esc_html($sr_awb) . '</small>';
        }
    }
}
add_action('manage_order_posts_custom_column', 'tattvah_order_admin_column_content', 10, 2);

/**
 * Register a clean read-only Order Items & Status overview meta box on Edit Order.
 */
function tattvah_register_order_overview_metabox()
{
    add_meta_box(
        'tattvah_order_overview_box',
        'Order Items & Transaction Snapshot',
        'tattvah_render_order_overview_metabox',
        'order',
        'normal',
        'high'
    );
}
add_action('add_meta_boxes', 'tattvah_register_order_overview_metabox');

/**
 * Render read-only itemized table & Razorpay/Shiprocket snapshot.
 */
function tattvah_render_order_overview_metabox($post)
{
    $post_id = $post->ID;
    $order_num = (string) get_post_meta($post_id, '_tattvah_order_num', true) ?: ('#' . $post_id);
    $order_status = (string) get_post_meta($post_id, '_order_status', true) ?: '—';
    $payment_status = (string) get_post_meta($post_id, '_payment_status', true) ?: '—';
    $rzp_pay_id = (string) get_post_meta($post_id, '_razorpay_payment_id', true);
    $rzp_ord_id = (string) get_post_meta($post_id, '_razorpay_order_id', true);
    $sr_status = (string) get_post_meta($post_id, '_shiprocket_status', true) ?: '—';
    $sr_ord_id = (string) get_post_meta($post_id, '_shiprocket_order_id', true);
    $sr_awb = (string) get_post_meta($post_id, '_shiprocket_awb', true);
    $items = get_post_meta($post_id, '_order_items_data', true);
    $total = floatval(get_post_meta($post_id, 'order_total', true));
    $payable = floatval(get_post_meta($post_id, '_payable_amount', true));
    ?>
    <div
        style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;margin-bottom:16px;padding:12px;background:#f9fafb;border:1px solid #e5e7eb;border-radius:6px;">
        <div><strong>Order Number:</strong><br><?php echo esc_html($order_num); ?></div>
        <div><strong>Order Status:</strong><br><?php echo esc_html($order_status); ?></div>
        <div><strong>Payment
                Status:</strong><br><?php echo esc_html($payment_status); ?><?php echo $rzp_pay_id ? '<br><small>Pay ID: ' . esc_html($rzp_pay_id) . '</small>' : ''; ?><?php echo $rzp_ord_id ? '<br><small>RZP Order: ' . esc_html($rzp_ord_id) . '</small>' : ''; ?>
        </div>
        <div><strong>Shiprocket
                Status:</strong><br><?php echo esc_html($sr_status); ?><?php echo $sr_ord_id ? '<br><small>SR Order: ' . esc_html($sr_ord_id) . '</small>' : ''; ?><?php echo $sr_awb ? '<br><small>AWB: ' . esc_html($sr_awb) . '</small>' : ''; ?>
        </div>
    </div>

    <?php if (is_array($items) && !empty($items)): ?>
        <table class="widefat striped">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>SKU</th>
                    <th>Unit Price</th>
                    <th>Qty</th>
                    <th>Line Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $it): ?>
                    <tr>
                        <td><?php echo esc_html($it['title'] ?? 'Product'); ?></td>
                        <td><?php echo esc_html($it['sku'] ?? '—'); ?></td>
                        <td>Rs. <?php echo esc_html(number_format(floatval($it['price'] ?? 0), 2)); ?></td>
                        <td><?php echo esc_html(intval($it['quantity'] ?? 1)); ?></td>
                        <td><strong>Rs. <?php echo esc_html(number_format(floatval($it['line_total'] ?? 0), 2)); ?></strong></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="4" style="text-align:right;">Order Total (Payable: Rs.
                        <?php echo esc_html(number_format($payable, 2)); ?>)</th>
                    <th><strong>Rs. <?php echo esc_html(number_format($total, 2)); ?></strong></th>
                </tr>
            </tfoot>
        </table>
    <?php else: ?>
        <p>No structured items recorded for this order yet.</p>
    <?php endif;
}
