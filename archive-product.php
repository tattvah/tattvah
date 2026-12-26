<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="stylesheet" href='/wp-content/themes/tattvah/build/products/products.css?v=82934'>
    <script type="module" defer src='/wp-content/themes/tattvah/build/products/products.bundle.js?v=82934'></script>

    <?php
    $homeUrl = get_home_url();
    get_header();

    // Get taxonomies for product
    $taxonomies = get_object_taxonomies('product', 'objects');

    // Query all products in one shot for instant real-time filtering without page reloads
    $query_args = [
        'post_type' => 'product',
        'posts_per_page' => -1,
        'post_status' => 'publish',
        'orderby' => 'date',
        'order' => 'DESC',
    ];

    if (isset($_GET['s']) && !empty($_GET['s'])) {
        $query_args['s'] = sanitize_text_field($_GET['s']);
    } elseif (is_tax()) {
        $current_term = get_queried_object();
        if ($current_term && isset($current_term->taxonomy)) {
            $query_args['tax_query'] = [
                [
                    'taxonomy' => $current_term->taxonomy,
                    'field' => 'term_id',
                    'terms' => $current_term->term_id,
                ]
            ];
        }
    }

    $all_products = new WP_Query($query_args);

    // Move newly added Cow Manure, Vermicompost, and Kashi products to the end of the listing
    if (!empty($all_products->posts)) {
        $regular_posts = [];
        $deferred_posts = [];
        foreach ($all_products->posts as $p) {
            $ptitle = $p->post_title;
            if (stripos($ptitle, 'manure') !== false || stripos($ptitle, 'vermicompost') !== false || stripos($ptitle, 'kashi') !== false) {
                $deferred_posts[] = $p;
            } else {
                $regular_posts[] = $p;
            }
        }
        $all_products->posts = array_merge($regular_posts, $deferred_posts);
    }
    ?>

    <main class="products-archive-main">
        <div class="products-header" data-aos="fade-up">
            <?php if (isset($_GET['s']) && !empty($_GET['s'])): ?>
                <h1 class="tax-title">Search Results for "<?php echo esc_html($_GET['s']); ?>"</h1>
            <?php elseif (is_tax()): ?>
                <h1 class="tax-title"><?php single_term_title(); ?></h1>
            <?php else: ?>
                <h1>Our Products</h1>
            <?php endif; ?>
            <div class="header-divider"></div>
        </div>

        <div class="products-container">
            <!-- Products Grid -->
            <div class="products-grid-wrapper">
                <?php if ($all_products->have_posts()): ?>
                    <div class="products-grid">
                        <?php while ($all_products->have_posts()):
                            $all_products->the_post();
                            $card_data = function_exists('tattvah_get_product_card_data') ? tattvah_get_product_card_data(get_the_ID()) : null;
                            $selling_price = $card_data ? $card_data['price'] : get_field('selling_price', get_the_ID());
                            $regular_price = $card_data ? $card_data['mrp'] : get_field('regular_price', get_the_ID());
                            $gallery_img_1 = $card_data ? $card_data['image'] : get_field('gallery_image_1', get_the_ID());
                            $cart_id = $card_data ? $card_data['cart_id'] : (string) get_the_ID();
                            $cart_title = $card_data ? $card_data['cart_title'] : get_the_title();

                            $price_num = $selling_price ? floatval($selling_price) : 0;
                            $post_date = get_the_date('Y-m-d H:i:s');

                            $term_slugs = [];
                            $post_type = get_post_type(get_the_ID());
                            $tax_names = get_object_taxonomies($post_type, 'names');
                            foreach ($tax_names as $tx_name) {
                                $terms = get_the_terms(get_the_ID(), $tx_name);
                                if (!empty($terms) && !is_wp_error($terms)) {
                                    foreach ($terms as $t) {
                                        $term_slugs[] = $t->slug;
                                    }
                                }
                            }
                            $tags_str = implode(',', $term_slugs);
                            ?>
                            <div class="product-card" data-aos="fade-up" data-price="<?php echo esc_attr($price_num); ?>"
                                data-title="<?php echo esc_attr(strtolower(get_the_title())); ?>"
                                data-date="<?php echo esc_attr($post_date); ?>" data-tags="<?php echo esc_attr($tags_str); ?>">
                                <a href="<?php the_permalink(); ?>" class="product-img-wrapper">
                                    <?php if ($gallery_img_1): ?>
                                        <img src="<?php echo esc_url($gallery_img_1); ?>" alt="<?php the_title_attribute(); ?>">
                                    <?php endif; ?>
                                </a>
                                <div class="product-info">
                                    <div class="product-rating">
                                        <?php
                                        $rating = get_field('average_rating', get_the_ID());
                                        $rating = $rating ? floatval($rating) : 5;
                                        $full_stars = round($rating);
                                        $empty_stars = 5 - $full_stars;
                                        echo str_repeat('★', $full_stars) . str_repeat('☆', $empty_stars);
                                        ?>
                                    </div>
                                    <h3 class="product-title">
                                        <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                                    </h3>
                                    <div class="price-row">
                                        <?php if ($regular_price && $regular_price > $selling_price): ?>
                                            <span class="mrp">Rs. <?php echo number_format($regular_price); ?></span>
                                        <?php endif; ?>
                                        <span class="selling-price">Rs.
                                            <?php echo $selling_price ? number_format($selling_price) : '0'; ?></span>
                                    </div>
                                    <?php
                                    $prod_stock_qty = function_exists('tattvah_get_product_stock_qty') ? tattvah_get_product_stock_qty(get_the_ID()) : null;
                                    $prod_in_stock = function_exists('tattvah_is_product_in_stock') ? tattvah_is_product_in_stock(get_the_ID()) : true;
                                    ?>
                                    <?php if ($prod_in_stock): ?>
                                        <button
                                            class="add-to-cart-btn w-full py-3 mt-4 bg-transparent border-2 border-tattvah-maroon text-tattvah-maroon text-sm uppercase tracking-widest font-semibold hover:bg-tattvah-maroon hover:text-white transition-colors duration-300"
                                            data-id="<?php echo esc_attr($cart_id); ?>"
                                            data-title="<?php echo esc_attr($cart_title); ?>"
                                            data-price="<?php echo esc_attr($selling_price ? $selling_price : 0); ?>"
                                            data-image="<?php echo esc_url($gallery_img_1 ? $gallery_img_1 : ''); ?>"
                                            <?php echo $prod_stock_qty !== null ? 'data-stock="' . esc_attr($prod_stock_qty) . '"' : ''; ?>>
                                            Quick Add
                                        </button>
                                    <?php else: ?>
                                        <button type="button" disabled
                                            class="w-full py-3 mt-4 bg-gray-100 border-2 border-gray-300 text-gray-500 text-sm uppercase tracking-widest font-semibold cursor-not-allowed">
                                            Out of Stock
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endwhile;
                        wp_reset_postdata(); ?>
                    </div>
                <?php else: ?>
                    <div class="no-products">
                        <p>No products found.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <?php get_footer(); ?>

    </body>

</html>