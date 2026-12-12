<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <link rel="stylesheet" href="/wp-content/themes/tattvah/build/frontPage/frontPage.css?v=82933">
    <script type="module" defer src="/wp-content/themes/tattvah/build/trackOrder/trackOrder.bundle.js?v=82933"></script>
    <?php get_header(); ?>

    <?php
    $order_id  = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;
    $order_key = isset($_GET['order_key']) ? sanitize_text_field(wp_unslash($_GET['order_key'])) : '';

    $valid_order = false;
    if ($order_id > 0 && $order_key !== '') {
        $post_obj   = get_post($order_id);
        $stored_key = (string) get_post_meta($order_id, '_tattvah_order_key', true);
        if ($post_obj && $post_obj->post_type === 'order' && $stored_key !== '' && hash_equals($stored_key, $order_key)) {
            $valid_order = true;
        }
    }

    if ($valid_order) {
        $order_num      = (string) get_post_meta($order_id, '_tattvah_order_num', true) ?: ('#' . $order_id);
        $billing_name   = (string) get_post_meta($order_id, 'billing_name', true);
        $billing_email  = (string) get_post_meta($order_id, 'billing_email', true);
        $billing_phone  = (string) get_post_meta($order_id, 'billing_phone', true);
        $ship_diff      = (get_post_meta($order_id, '_ship_to_different', true) === 'yes');
        $ship_name      = $ship_diff ? (string) get_post_meta($order_id, 'shipping_name', true) : $billing_name;
        $ship_address   = $ship_diff ? (string) get_post_meta($order_id, 'shipping_address', true) : (string) get_post_meta($order_id, 'billing_address', true);
        $ship_city      = $ship_diff ? (string) get_post_meta($order_id, 'shipping_city', true) : (string) get_post_meta($order_id, 'billing_city', true);
        $ship_state     = $ship_diff ? (string) get_post_meta($order_id, 'shipping_state', true) : (string) get_post_meta($order_id, 'billing_state', true);
        $ship_postcode  = $ship_diff ? (string) get_post_meta($order_id, 'shipping_postcode', true) : (string) get_post_meta($order_id, 'billing_postcode', true);
        $payment_method = strtoupper((string) get_post_meta($order_id, 'payment_method', true));
        $payment_status = (string) get_post_meta($order_id, '_payment_status', true);
        $rzp_payment_id = (string) get_post_meta($order_id, '_razorpay_payment_id', true);
        $is_penny_test  = (get_post_meta($order_id, '_is_penny_test', true) === 'yes');
        $order_total    = floatval(get_post_meta($order_id, 'order_total', true));
        $shipping_fee   = floatval(get_post_meta($order_id, '_shipping_fee', true));
        $order_subtotal = floatval(get_post_meta($order_id, '_order_subtotal', true));
        if ($order_subtotal <= 0 && $order_total > 0) {
            $order_subtotal = max(0.0, $order_total - $shipping_fee);
        }
        $payable_amount = floatval(get_post_meta($order_id, '_payable_amount', true));
        $items          = get_post_meta($order_id, '_order_items_data', true);
    }
    ?>

    <main class="w-full bg-tattvah-bg font-openSans text-gray-800 py-8 md:py-10 px-4">
        <?php if ($valid_order): ?>
            <section class="w-full max-w-6xl mx-auto">
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 md:p-8">
                    <!-- Compact Header Banner -->
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 pb-6 mb-6 border-b border-gray-100">
                        <div class="flex items-center gap-5">
                            <div class="w-16 h-16 shrink-0 bg-brand-primary rounded-full flex items-center justify-center shadow-sm">
                                <svg width="28" height="28" fill="none" stroke="white" stroke-width="2.4" viewBox="0 0 24 24"
                                    stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M20 6L9 17l-5-5"></path>
                                </svg>
                            </div>
                            <div>
                                <p class="text-sm uppercase tracking-widest font-semibold text-tattvah-peach mb-1">Order Confirmed</p>
                                <h1 class="text-2xl md:text-4xl font-lora text-tattvah-maroon leading-tight">
                                    Thank You, <?php echo esc_html($billing_name); ?>!
                                </h1>
                                <p class="text-gray-600 text-lg mt-1">
                                    Order <strong class="text-gray-900"><?php echo esc_html($order_num); ?></strong> is confirmed and being prepared.
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-3">
                            <?php if ($is_penny_test): ?>
                                <span class="px-4 py-1.5 bg-amber-100 text-amber-800 rounded-full text-sm font-semibold">
                                    Test Order (₹1 Penny-Test)
                                </span>
                            <?php endif; ?>
                            <a href="<?php echo esc_url(add_query_arg('order_id', $order_num, home_url('/track-order/'))); ?>"
                                class="px-6 py-3 bg-brand-primary text-white font-semibold uppercase tracking-widest text-sm rounded hover:bg-brand-secondary transition-colors shadow-sm">
                                Track Your Order
                            </a>
                            <a href="/products/"
                                class="px-6 py-3 border border-brand-primary text-brand-primary font-semibold uppercase tracking-widest text-sm rounded hover:bg-brand-primary hover:text-white transition-colors">
                                Continue Shopping
                            </a>
                        </div>
                    </div>

                    <!-- 3-Column Single-Screen Summary -->
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                        <div class="bg-[#faf9f8] p-5 rounded-lg border border-gray-200 space-y-2.5 text-base md:text-lg">
                            <h2 class="text-xl font-lora font-semibold text-brand-primary mb-3">Delivery Details</h2>
                            <p><strong>Recipient:</strong> <?php echo esc_html($ship_name); ?></p>
                            <p><strong>Address:</strong> <?php echo esc_html($ship_address); ?></p>
                            <p><strong>Location:</strong> <?php echo esc_html($ship_city . ', ' . $ship_state . ' - ' . $ship_postcode); ?></p>
                            <p><strong>Phone:</strong> <?php echo esc_html($billing_phone); ?></p>
                            <p class="truncate"><strong>Email:</strong> <?php echo esc_html($billing_email); ?></p>
                        </div>

                        <div class="bg-[#faf9f8] p-5 rounded-lg border border-gray-200 space-y-2.5 text-base md:text-lg">
                            <h2 class="text-xl font-lora font-semibold text-brand-primary mb-3">Payment Summary</h2>
                            <p><strong>Order ID:</strong> <?php echo esc_html($order_num); ?></p>
                            <p><strong>Method:</strong> <?php echo esc_html($payment_method); ?></p>
                            <p><strong>Status:</strong> <span class="text-green-700 font-semibold"><?php echo esc_html($payment_status); ?></span></p>
                            <?php if ($rzp_payment_id): ?>
                                <p class="break-all"><strong>Transaction Ref:</strong> <span class="font-mono text-sm"><?php echo esc_html($rzp_payment_id); ?></span></p>
                            <?php endif; ?>
                            <div class="pt-2.5 mt-2 border-t border-gray-200 space-y-1">
                                <p class="flex justify-between text-base">
                                    <span>Subtotal</span>
                                    <span>Rs. <?php echo esc_html(number_format($order_subtotal, 0)); ?></span>
                                </p>
                                <p class="flex justify-between text-base">
                                    <span>Shipping</span>
                                    <span class="<?php echo $shipping_fee > 0 ? 'text-gray-800 font-semibold' : 'text-green-700 font-semibold'; ?>">
                                        <?php echo $shipping_fee > 0 ? ('Rs. ' . esc_html(number_format($shipping_fee, 0))) : 'Free'; ?>
                                    </span>
                                </p>
                                <p class="flex justify-between text-2xl font-bold text-brand-primary pt-1">
                                    <span>Total</span>
                                    <span>
                                        Rs. <?php echo esc_html(number_format($order_total, 0)); ?>
                                        <?php if ($is_penny_test && $payable_amount == 1.0): ?>
                                            <span class="text-sm font-normal text-gray-600">(Rs. 1 paid in test)</span>
                                        <?php endif; ?>
                                    </span>
                                </p>
                            </div>
                        </div>

                        <div class="bg-[#faf9f8] p-5 rounded-lg border border-gray-200 flex flex-col">
                            <h2 class="text-xl font-lora font-semibold text-brand-primary mb-3">Items Ordered</h2>
                            <?php if (is_array($items) && !empty($items)): ?>
                                <div class="divide-y divide-gray-200 overflow-y-auto max-h-60 pr-1 space-y-2">
                                    <?php foreach ($items as $item): ?>
                                        <div class="flex justify-between items-start gap-3 pt-2 first:pt-0 text-base md:text-lg">
                                            <div>
                                                <div class="font-semibold text-gray-900 leading-snug"><?php echo esc_html($item['title'] ?? 'Product'); ?></div>
                                                <div class="text-gray-500 text-sm">Qty: <?php echo esc_html(intval($item['quantity'] ?? 1)); ?></div>
                                            </div>
                                            <span class="font-bold text-gray-900 shrink-0">
                                                Rs. <?php echo esc_html(number_format(floatval($item['line_total'] ?? 0), 0)); ?>
                                            </span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </section>
        <?php else: ?>
            <section class="w-full max-w-2xl mx-auto text-center py-8">
                <div class="bg-white p-10 rounded-xl shadow-sm border border-gray-200">
                    <h1 class="text-3xl md:text-4xl font-lora text-tattvah-maroon mb-4">Order Confirmation Unavailable</h1>
                    <p class="text-gray-600 text-xl mb-8">
                        This order confirmation link is invalid or incomplete. You can check your shipment status on our Track Order page.
                    </p>
                    <div class="flex flex-wrap justify-center gap-4">
                        <a href="/track-order/"
                            class="inline-block px-8 py-4 bg-brand-primary text-white font-semibold uppercase tracking-widest text-sm rounded hover:bg-brand-secondary transition-colors">
                            Track Order
                        </a>
                        <a href="/"
                            class="inline-block px-8 py-4 border border-gray-300 text-gray-700 font-semibold uppercase tracking-widest text-sm rounded hover:bg-gray-50 transition-colors">
                            Back to Home
                        </a>
                    </div>
                </div>
            </section>
        <?php endif; ?>
    </main>

    <?php get_footer(); ?>

</body>

</html>
