<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href='/wp-content/themes/tattvah/build/product/product.css?v=82934'>
    <script type="module" defer src='/wp-content/themes/tattvah/build/product/product.bundle.js?v=82934'></script>

    <?php
    $homeUrl = get_home_url();
    get_header();
    ?>
    <main class="single-product-main sl-single-blog">
        <?php if (have_posts()):
            while (have_posts()):
                the_post();
                // Fetch ACF Fields cleanly without fallbacks
                $alt_text = get_field('global_alt_text') ?: get_the_title();
                $regular_price = get_field('regular_price');
                $selling_price = get_field('selling_price');
                $discount_badge = get_field('discount_badge');
                $short_tagline = get_field('short_tagline');
                $average_rating = get_field('average_rating');
                $total_reviews = get_field('total_reviews');
                $stock_qty = function_exists('tattvah_get_product_stock_qty') ? tattvah_get_product_stock_qty(get_the_ID()) : null;
                $is_in_stock = function_exists('tattvah_is_product_in_stock') ? tattvah_is_product_in_stock(get_the_ID()) : true;
                if ($stock_qty !== null && function_exists('tattvah_format_stock_status_label')) {
                    $stock_status = tattvah_format_stock_status_label($stock_qty);
                } elseif (!$is_in_stock && !$stock_status) {
                    $stock_status = 'Out of Stock';
                }
                $shipping_info = get_field('shipping_info');
                if ($shipping_info) {
                    $shipping_info = str_replace('â€¢', '•', $shipping_info);
                    $shipping_info = str_ireplace(['Rs. 499', 'Rs.499', '499'], ['Rs. 699', 'Rs. 699', '699'], $shipping_info);
                }
                $product_sku = get_field('product_sku');

                $gallery_images = [];
                for ($i = 1; $i <= 5; $i++) {
                    $img = get_field('gallery_image_' . $i);
                    if ($img) {
                        $gallery_images[] = $img;
                    }
                }
                ?>
                <section class="sp-section" data-aos="fade-up">
                    <div class="sp-container">
                        <!-- Breadcrumbs -->
                        <div class="sp-breadcrumbs">
                            <a href="/">Home</a> <span>/</span>
                            <a href="/products/">Products</a> <span>/</span>
                            <span class="current"><?php the_title(); ?></span>
                        </div>

                        <div class="sp-layout">
                            <!-- LEFT COLUMN: MEDIA -->
                            <div class="sp-media">
                                <?php if (!empty($gallery_images)): ?>
                                    <div class="sp-main-image-wrapper">
                                        <img src="<?php echo esc_url($gallery_images[0]); ?>" id="mainProductImg"
                                            alt="<?php echo esc_attr($alt_text); ?>">
                                        <?php if ($discount_badge): ?>
                                            <span class="sp-badge"><?php echo esc_html($discount_badge); ?></span>
                                        <?php endif; ?>
                                    </div>

                                    <?php if (count($gallery_images) > 1): ?>
                                        <div class="swiper sp-thumb-slider">
                                            <div class="swiper-wrapper">
                                                <?php foreach ($gallery_images as $img_url): ?>
                                                    <div class="swiper-slide sp-thumb-item">
                                                        <img src="<?php echo esc_url($img_url); ?>" alt="Thumbnail">
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                            <div class="swiper-button-next"></div>
                                            <div class="swiper-button-prev"></div>
                                        </div>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>

                            <!-- RIGHT COLUMN: PRODUCT INFO -->
                            <div class="sp-details">
                                <h1 class="sp-title"><?php the_title(); ?></h1>

                                <?php if ($product_sku): ?>
                                    <p class="sp-sku">SKU: <?php echo esc_html($product_sku); ?></p>
                                <?php endif; ?>

                                <!-- Reviews -->
                                <?php if ($average_rating || $total_reviews): ?>
                                    <div class="sp-reviews">
                                        <div class="stars">
                                            <?php
                                            $rating = floatval($average_rating);
                                            for ($i = 1; $i <= 5; $i++) {
                                                if ($i <= $rating) {
                                                    echo '★';
                                                } else {
                                                    echo '☆';
                                                }
                                            }
                                            ?>
                                        </div>
                                        <?php if ($total_reviews): ?>
                                            <span class="review-count">(<?php echo esc_html($total_reviews); ?> reviews)</span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>

                                <!-- Price -->
                                <div class="sp-price-box">
                                    <?php if ($regular_price && $regular_price > $selling_price): ?>
                                        <span class="sp-mrp">Rs. <?php echo number_format($regular_price); ?></span>
                                    <?php endif; ?>
                                    <span class="sp-selling-price">Rs.
                                        <?php echo $selling_price ? number_format($selling_price) : '0'; ?></span>
                                </div>
                                <div class="sp-tax-info">(INCL. OF ALL TAXES)</div>

                                <?php if ($stock_status): ?>
                                    <div class="sp-stock-status <?php echo $is_in_stock ? 'in-stock' : 'out-of-stock'; ?>">
                                        <?php echo esc_html($stock_status); ?>
                                    </div>
                                <?php endif; ?>

                                <?php if ($is_in_stock): ?>
                                    <div class="sp-actions">
                                        <div class="sp-qty-selector">
                                            <button type="button" class="qty-btn qty-minus">-</button>
                                            <input type="number" class="qty-input" value="1" min="1"<?php echo $stock_qty !== null ? ' max="' . esc_attr($stock_qty) . '"' : ''; ?>>
                                            <button type="button" class="qty-btn qty-plus">+</button>
                                        </div>
                                        <div class="sp-buttons">
                                            <button type="button" class="sp-add-to-cart" onclick="
                                                    const qtyInputEl = document.querySelector('.qty-input');
                                                    const maxStock = qtyInputEl && qtyInputEl.getAttribute('max') ? parseInt(qtyInputEl.getAttribute('max'), 10) : null;
                                                    let qty = Math.max(1, parseInt(qtyInputEl ? qtyInputEl.value : '1', 10) || 1);
                                                    if (maxStock !== null && qty > maxStock) qty = maxStock;
                                                    const id = '<?php echo get_the_ID(); ?>';
                                                    const title = '<?php echo esc_attr(addslashes(get_the_title())); ?>';
                                                    const price = <?php echo $selling_price ? $selling_price : 0; ?>;
                                                    const image = '<?php echo esc_url($gallery_images[0] ?? ''); ?>';
                                                    if (typeof window.addToCart === 'function') {
                                                        window.addToCart(id, title, price, image, qty, maxStock);
                                                    } else {
                                                        let cart = JSON.parse(localStorage.getItem('tattvah_cart')) || [];
                                                        let existing = cart.find(item => item.id === id);
                                                        if (existing) {
                                                            existing.quantity = maxStock !== null ? Math.min(maxStock, existing.quantity + qty) : (existing.quantity + qty);
                                                        } else {
                                                            cart.push({id, title, price: parseFloat(price), image, quantity: qty});
                                                        }
                                                        localStorage.setItem('tattvah_cart', JSON.stringify(cart));
                                                    }
                                                ">
                                                Add to Cart
                                            </button>
                                            <button type="button" class="sp-buy-now" onclick="
                                                    const qtyInputEl2 = document.querySelector('.qty-input');
                                                    const maxStock2 = qtyInputEl2 && qtyInputEl2.getAttribute('max') ? parseInt(qtyInputEl2.getAttribute('max'), 10) : null;
                                                    let qty2 = Math.max(1, parseInt(qtyInputEl2 ? qtyInputEl2.value : '1', 10) || 1);
                                                    if (maxStock2 !== null && qty2 > maxStock2) qty2 = maxStock2;
                                                    const id2 = '<?php echo get_the_ID(); ?>';
                                                    let cart2 = JSON.parse(localStorage.getItem('tattvah_cart')) || [];
                                                    let existing2 = cart2.find(item => item.id === id2);
                                                    if (existing2) {
                                                        existing2.quantity = maxStock2 !== null ? Math.min(maxStock2, existing2.quantity + qty2) : (existing2.quantity + qty2);
                                                    } else {
                                                        cart2.push({id: id2, title: '<?php echo esc_attr(addslashes(get_the_title())); ?>', price: <?php echo $selling_price ? $selling_price : 0; ?>, image: '<?php echo esc_url($gallery_images[0] ?? ''); ?>', quantity: qty2});
                                                    }
                                                    localStorage.setItem('tattvah_cart', JSON.stringify(cart2));
                                                    window.location.href = '/checkout/';
                                                ">
                                                Buy Now
                                            </button>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="sp-actions">
                                        <div class="sp-buttons" style="width:100%;">
                                            <button type="button" class="sp-add-to-cart" disabled
                                                style="opacity:0.55;cursor:not-allowed;border-color:#9ca3af;color:#6b7280;width:100%;">
                                                Out of Stock
                                            </button>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <?php if ($shipping_info): ?>
                                    <div class="sp-shipping-info">
                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                            stroke-width="2">
                                            <path d="M1 3h15v13H1z"></path>
                                            <path d="M16 8h4l3 3v5h-7V8z"></path>
                                            <circle cx="5.5" cy="18.5" r="2.5"></circle>
                                            <circle cx="18.5" cy="18.5" r="2.5"></circle>
                                        </svg>
                                        <span><?php echo esc_html($shipping_info); ?></span>
                                    </div>
                                <?php endif; ?>

                                <div class="sp-content-area">
                                    <?php if ($short_tagline): ?>
                                        <p class="sp-tagline"><?php echo esc_html($short_tagline); ?></p>
                                    <?php endif; ?>
                                    <div class="wp-content">
                                        <?php the_content(); ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
                <section class="other-products-section" data-aos="fade-up">
                    <div class="sp-container">
                        <div class="op-header">
                            <h2>Other Products</h2>
                            <div class="header-divider"></div>
                        </div>
                        <div class="swiper other-products-slider">
                            <div class="swiper-wrapper">
                                <?php
                                $post_type = get_post_type();
                                $other_prods = new WP_Query([
                                    'post_type' => $post_type,
                                    'posts_per_page' => 8,
                                    'post__not_in' => [get_the_ID()],
                                ]);
                                if ($other_prods->have_posts()):
                                    while ($other_prods->have_posts()):
                                        $other_prods->the_post();
                                        $s_price = get_field('selling_price');
                                        $img = get_field('gallery_image_1');
                                        ?>
                                        <div class="swiper-slide op-card">
                                            <a href="<?php the_permalink(); ?>" class="op-img-wrapper">
                                                <?php if ($img): ?><img src="<?php echo esc_url($img); ?>"
                                                        alt="<?php the_title_attribute(); ?>"><?php endif; ?>
                                            </a>
                                            <div class="op-info">
                                                <h3 class="op-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
                                                <?php if ($s_price): ?>
                                                    <div class="op-price">Rs. <?php echo number_format($s_price); ?></div><?php endif; ?>
                                            </div>
                                        </div>
                                        <?php
                                    endwhile;
                                    wp_reset_postdata();
                                endif;
                                ?>
                            </div>
                            <div class="swiper-button-next op-next"></div>
                            <div class="swiper-button-prev op-prev"></div>
                        </div>
                    </div>
                </section>
            <?php endwhile; endif; ?>
    </main>

    <?php get_footer(); ?>

    </body>

</html>