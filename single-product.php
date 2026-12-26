<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href='/wp-content/themes/tattvah/build/product/product.css?v=82938'>
    <script type="module" defer src='/wp-content/themes/tattvah/build/product/product.bundle.js?v=82938'></script>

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
                $variations = function_exists('tattvah_get_product_variations') ? tattvah_get_product_variations(get_the_ID()) : [];
                $initial_var = !empty($variations) ? $variations[0] : null;
                $display_price = $initial_var ? $initial_var['price'] : ($selling_price ? floatval($selling_price) : 0);
                $display_mrp = $initial_var ? $initial_var['mrp'] : ($regular_price ? floatval($regular_price) : 0);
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
                $product_sku = get_field('product_sku');

                $gallery_images = [];
                for ($i = 1; $i <= 5; $i++) {
                    $img = get_field('gallery_image_' . $i);
                    if ($img) {
                        $gallery_images[] = $img;
                    }
                }
                $base_image = $gallery_images[0] ?? '';
                $initial_gallery = ($initial_var && !empty($initial_var['images'])) ? $initial_var['images'] : $gallery_images;
                $initial_image = !empty($initial_gallery) ? $initial_gallery[0] : $base_image;
                $base_sku = $product_sku ? (string) $product_sku : '';
                $initial_sku = ($initial_var && !empty($initial_var['sku'])) ? $initial_var['sku'] : $base_sku;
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
                                <?php if (!empty($gallery_images) || $initial_image): ?>
                                    <div class="sp-main-image-wrapper">
                                        <img src="<?php echo esc_url($initial_image); ?>" id="mainProductImg"
                                            data-default-src="<?php echo esc_url($base_image); ?>"
                                            alt="<?php echo esc_attr($alt_text); ?>">
                                        <?php if ($discount_badge): ?>
                                            <span class="sp-badge"><?php echo esc_html($discount_badge); ?></span>
                                        <?php endif; ?>
                                    </div>

                                    <div class="swiper sp-thumb-slider"
                                        data-default-images="<?php echo esc_attr(wp_json_encode($gallery_images)); ?>"
                                        <?php echo count($initial_gallery) > 1 ? '' : 'style="display:none;"'; ?>>
                                        <div class="swiper-wrapper">
                                            <?php foreach ($initial_gallery as $img_url): ?>
                                                <div class="swiper-slide sp-thumb-item">
                                                    <img src="<?php echo esc_url($img_url); ?>" alt="Thumbnail">
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                        <div class="swiper-button-next"></div>
                                        <div class="swiper-button-prev"></div>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- RIGHT COLUMN: PRODUCT INFO -->
                            <div class="sp-details">
                                <h1 class="sp-title"><?php the_title(); ?></h1>

                                <p class="sp-sku" id="sp-sku" data-default-sku="<?php echo esc_attr($base_sku); ?>"<?php echo $initial_sku ? '' : ' style="display:none;"'; ?>>
                                    SKU: <span id="sp-sku-value"><?php echo esc_html($initial_sku); ?></span>
                                </p>

                                <!-- Reviews -->
                                <!-- <?php if ($average_rating || $total_reviews): ?>
                                    <div class="sp-reviews">
                                        <div class="stars">
                                            <?php
                                            // $rating = floatval($average_rating);
                                            // for ($i = 1; $i <= 5; $i++) {
                                            //     if ($i <= $rating) {
                                            //         echo '★';
                                            //     } else {
                                            //         echo '☆';
                                            //     }
                                            // }
                                            ?>
                                        </div>
                                        <?php if ($total_reviews): ?>
                                            <span class="review-count">(<?php ?> reviews)</span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?> -->

                                <!-- Price -->
                                <div class="sp-price-box">
                                    <span class="sp-mrp" <?php echo ($display_mrp && $display_mrp > $display_price) ? '' : 'style="display:none;"'; ?>>
                                        Rs. <?php echo $display_mrp ? number_format($display_mrp) : ''; ?>
                                    </span>
                                    <span class="sp-selling-price">Rs.
                                        <?php echo $display_price ? number_format($display_price) : '0'; ?></span>
                                </div>
                                <div class="sp-tax-info">(INCL. OF ALL TAXES)</div>

                                <?php if (!empty($variations)): ?>
                                    <div class="sp-variations" id="sp-variations">
                                        <div class="sp-variations__label">Size</div>
                                        <div class="sp-variations__grid">
                                            <?php foreach ($variations as $v_idx => $var): ?>
                                                <button type="button"
                                                    class="sp-var-card<?php echo $v_idx === 0 ? ' is-active' : ''; ?>"
                                                    data-var-label="<?php echo esc_attr($var['label']); ?>"
                                                    data-var-slug="<?php echo esc_attr($var['slug']); ?>"
                                                    data-var-price="<?php echo esc_attr($var['price']); ?>"
                                                    data-var-mrp="<?php echo esc_attr($var['mrp']); ?>"
                                                    data-var-sku="<?php echo esc_attr($var['sku']); ?>"
                                                    data-var-image="<?php echo esc_url($var['image']); ?>"
                                                    data-var-images="<?php echo esc_attr(wp_json_encode($var['images'])); ?>">
                                                    <?php if (!empty($var['badge'])): ?>
                                                        <span class="sp-var-card__badge"><?php echo esc_html($var['badge']); ?></span>
                                                    <?php endif; ?>
                                                    <div class="sp-var-card__head"><?php echo esc_html($var['label']); ?></div>
                                                    <div class="sp-var-card__body">
                                                        <div class="sp-var-card__price-row">
                                                            <span class="sp-var-card__price">Rs. <?php echo number_format($var['price']); ?></span>
                                                            <?php if (!empty($var['unit'])): ?>
                                                                <span class="sp-var-card__unit"><?php echo esc_html($var['unit']); ?></span>
                                                            <?php endif; ?>
                                                        </div>
                                                        <?php if ($var['mrp'] > $var['price']): ?>
                                                            <div class="sp-var-card__mrp">MRP Rs. <?php echo number_format($var['mrp']); ?></div>
                                                        <?php endif; ?>
                                                    </div>
                                                </button>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>


                                <?php if ($is_in_stock): ?>
                                    <div class="sp-actions">
                                        <div class="sp-qty-selector">
                                            <button type="button" class="qty-btn qty-minus">-</button>
                                            <input type="number" class="qty-input" value="1" min="1" <?php echo $stock_qty !== null ? ' max="' . esc_attr($stock_qty) . '"' : ''; ?>>
                                            <button type="button" class="qty-btn qty-plus">+</button>
                                        </div>
                                        <div class="sp-buttons">
                                            <button type="button" class="sp-add-to-cart" id="sp-add-to-cart-btn"
                                                data-base-id="<?php echo get_the_ID(); ?>"
                                                data-base-title="<?php echo esc_attr(get_the_title()); ?>"
                                                data-base-image="<?php echo esc_url($base_image); ?>"
                                                data-price="<?php echo esc_attr($display_price); ?>"
                                                data-image="<?php echo esc_url($initial_image); ?>"
                                                data-sku="<?php echo esc_attr($initial_sku); ?>"
                                                data-var-label="<?php echo esc_attr($initial_var ? $initial_var['label'] : ''); ?>"
                                                data-var-slug="<?php echo esc_attr($initial_var ? $initial_var['slug'] : ''); ?>">
                                                Add to Cart
                                            </button>
                                            <button type="button" class="sp-buy-now" id="sp-buy-now-btn"
                                                data-base-id="<?php echo get_the_ID(); ?>"
                                                data-base-title="<?php echo esc_attr(get_the_title()); ?>"
                                                data-base-image="<?php echo esc_url($base_image); ?>"
                                                data-price="<?php echo esc_attr($display_price); ?>"
                                                data-image="<?php echo esc_url($initial_image); ?>"
                                                data-sku="<?php echo esc_attr($initial_sku); ?>"
                                                data-var-label="<?php echo esc_attr($initial_var ? $initial_var['label'] : ''); ?>"
                                                data-var-slug="<?php echo esc_attr($initial_var ? $initial_var['slug'] : ''); ?>">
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

                                <div class="sp-shipping-info">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="2">
                                        <path d="M1 3h15v13H1z"></path>
                                        <path d="M16 8h4l3 3v5h-7V8z"></path>
                                        <circle cx="5.5" cy="18.5" r="2.5"></circle>
                                        <circle cx="18.5" cy="18.5" r="2.5"></circle>
                                    </svg>
                                    <span>Ships in 24-48 hrs &bull; Free shipping above Rs. 699</span>
                                </div>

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
                                        $card_data = function_exists('tattvah_get_product_card_data') ? tattvah_get_product_card_data(get_the_ID()) : null;
                                        $s_price = $card_data ? $card_data['price'] : get_field('selling_price');
                                        $img = $card_data ? $card_data['image'] : get_field('gallery_image_1');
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