<?php
/**
 * Tattvah Product Weight / Packaging Variations Module
 * - Adds a "Weight / Packaging Variations" meta box on Product edit screen
 * - Supports per-variant Label, Selling Price, MRP, SKU, Image (with Media Picker), Weight (kg), Unit Rate, and Badge
 * - Provides helper functions for PDP rendering, checkout verification, and Shiprocket parcel calculation
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Retrieve sanitized weight variations for a product.
 *
 * @param int $product_id Product post ID.
 * @return array[]
 */
function tattvah_get_product_variations($product_id)
{
    $product_id = intval($product_id);
    if ($product_id <= 0) {
        return array();
    }

    $raw = get_post_meta($product_id, '_tattvah_weight_variations', true);
    if (!is_array($raw)) {
        return array();
    }

    $clean = array();
    foreach ($raw as $row) {
        if (!is_array($row)) {
            continue;
        }
        $label  = isset($row['label']) ? sanitize_text_field((string) $row['label']) : '';
        $price  = isset($row['price']) ? floatval($row['price']) : 0.0;
        $mrp    = isset($row['mrp']) ? floatval($row['mrp']) : 0.0;
        $sku    = isset($row['sku']) ? sanitize_text_field((string) $row['sku']) : '';
        $weight = isset($row['weight']) ? floatval($row['weight']) : 0.0;
        $unit   = isset($row['unit']) ? sanitize_text_field((string) $row['unit']) : '';
        $badge  = isset($row['badge']) ? sanitize_text_field((string) $row['badge']) : '';

        $images = array();
        if (!empty($row['images']) && is_array($row['images'])) {
            foreach ($row['images'] as $img_u) {
                $clean_u = esc_url_raw(trim((string) $img_u));
                if ($clean_u !== '') {
                    $images[] = $clean_u;
                }
            }
        } elseif (!empty($row['image'])) {
            $clean_u = esc_url_raw(trim((string) $row['image']));
            if ($clean_u !== '') {
                $images[] = $clean_u;
            }
        }
        $image = !empty($images) ? $images[0] : '';

        if ($label === '' || $price <= 0) {
            continue;
        }

        $clean[] = array(
            'label'  => $label,
            'slug'   => sanitize_title($label),
            'price'  => $price,
            'mrp'    => $mrp,
            'sku'    => $sku,
            'image'  => $image,
            'images' => $images,
            'weight' => $weight,
            'unit'   => $unit,
            'badge'  => $badge,
        );
    }

    return $clean;
}

/**
 * Find a matching variation for a product by variation label or slug.
 *
 * @param int    $product_id Product post ID.
 * @param string $variation  Variation label or slug.
 * @return array|null
 */
function tattvah_find_product_variation($product_id, $variation)
{
    $variation = trim((string) $variation);
    if ($variation === '') {
        return null;
    }

    $target_slug = sanitize_title($variation);
    $variations  = tattvah_get_product_variations($product_id);

    foreach ($variations as $var) {
        if ($var['slug'] === $target_slug || strcasecmp($var['label'], $variation) === 0) {
            return $var;
        }
    }

    return null;
}

/**
 * Resolve display image, price, MRP, and cart identifiers for a product card,
 * automatically falling back to the first weight variation when gallery/base fields are empty.
 *
 * @param int $product_id Product post ID.
 * @return array
 */
function tattvah_get_product_card_data($product_id)
{
    $product_id = intval($product_id);
    $variations = tattvah_get_product_variations($product_id);
    $first_var  = !empty($variations) ? $variations[0] : null;

    $image = function_exists('get_field') ? get_field('gallery_image_1', $product_id) : '';
    if (is_array($image) && isset($image['url'])) {
        $image = $image['url'];
    } elseif (is_numeric($image)) {
        $image = wp_get_attachment_image_url($image, 'large');
    }
    if (!$image) {
        $meta_img = get_post_meta($product_id, 'gallery_image_1', true);
        if ($meta_img) {
            $image = is_numeric($meta_img) ? wp_get_attachment_image_url(intval($meta_img), 'large') : $meta_img;
        }
    }
    if (!$image && has_post_thumbnail($product_id)) {
        $image = get_the_post_thumbnail_url($product_id, 'large');
    }
    if (!$image && $first_var && !empty($first_var['image'])) {
        $image = $first_var['image'];
    }

    $base_price = function_exists('get_field') ? get_field('selling_price', $product_id) : get_post_meta($product_id, 'selling_price', true);
    $base_mrp   = function_exists('get_field') ? (get_field('regular_price', $product_id) ?: get_field('mrp', $product_id)) : get_post_meta($product_id, 'regular_price', true);

    $price = $first_var ? floatval($first_var['price']) : floatval($base_price ?: 0);
    $mrp   = ($first_var && floatval($first_var['mrp']) > 0) ? floatval($first_var['mrp']) : floatval($base_mrp ?: 0);

    $raw_title  = html_entity_decode((string) get_the_title($product_id), ENT_QUOTES, 'UTF-8');
    $cart_id    = $first_var ? ($product_id . '__' . $first_var['slug']) : (string) $product_id;
    $cart_title = $first_var ? ($raw_title . ' (' . $first_var['label'] . ')') : $raw_title;

    return array(
        'image'      => $image ? (string) $image : '',
        'price'      => $price,
        'mrp'        => $mrp,
        'cart_id'    => $cart_id,
        'cart_title' => $cart_title,
    );
}

/**
 * Parse weight in kilograms from a variation label (e.g. "5 KG" -> 5.0, "500 GM" -> 0.5).
 * Returns null if no weight unit is found.
 *
 * @param string $label Variation label.
 * @return float|null
 */
function tattvah_parse_weight_kg_from_label($label)
{
    $label = strtolower(trim((string) $label));
    if ($label === '') {
        return null;
    }

    if (preg_match('/(\d+(?:\.\d+)?)\s*(?:kg|kgs|kilogram|kilograms)\b/i', $label, $m)) {
        $val = floatval($m[1]);
        return $val > 0 ? $val : null;
    }

    if (preg_match('/(\d+(?:\.\d+)?)\s*(?:g|gm|gms|gram|grams)\b/i', $label, $m)) {
        $val = floatval($m[1]) / 1000.0;
        return $val > 0 ? $val : null;
    }

    return null;
}

/**
 * Enqueue WP Media Library scripts on Product edit screen for variant image selection.
 */
add_action('admin_enqueue_scripts', function ($hook) {
    if (!in_array($hook, array('post.php', 'post-new.php'), true)) {
        return;
    }
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if ($screen && $screen->post_type === 'product') {
        wp_enqueue_media();
    }
});

/**
 * Register meta box on Product edit screen.
 */
function tattvah_register_variations_meta_box()
{
    add_meta_box(
        'tattvah_weight_variations',
        'Weight / Packaging Variations',
        'tattvah_render_variations_meta_box',
        'product',
        'normal',
        'default'
    );
}
add_action('add_meta_boxes', 'tattvah_register_variations_meta_box');

/**
 * Render the Weight / Packaging Variations meta box.
 *
 * @param WP_Post $post Current product post.
 */
function tattvah_render_variations_meta_box($post)
{
    wp_nonce_field('tattvah_save_variations_nonce', 'tattvah_variations_nonce');
    $variations = tattvah_get_product_variations($post->ID);
    ?>
    <p style="margin-bottom:12px;color:#555;">
        Add weight/size packaging options (e.g., <strong>1 KG</strong>, <strong>2 KG</strong>, <strong>5 KG</strong>). Leave empty if this product has a single fixed price.
        When a customer selects a variant on the product page, its <strong>Image</strong>, <strong>Price</strong>, <strong>SKU</strong>, and <strong>Shiprocket Weight</strong> update automatically.
    </p>
    <div style="overflow-x:auto;">
        <table class="widefat striped" id="tattvah-variations-table" style="margin-bottom:12px;min-width:860px;">
            <thead>
                <tr>
                    <th style="width:110px;">Size / Weight *</th>
                    <th style="width:95px;">Price (Rs.) *</th>
                    <th style="width:95px;">MRP (Rs.)</th>
                    <th style="width:125px;">Variant SKU</th>
                    <th style="width:85px;">Weight (kg)</th>
                    <th style="min-width:240px;">Variant Gallery Images (up to 5 URLs)</th>
                    <th style="width:105px;">Unit Rate</th>
                    <th style="width:105px;">Badge</th>
                    <th style="width:70px;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($variations)): ?>
                    <?php foreach ($variations as $var): ?>
                        <tr>
                            <td><input type="text" name="tattvah_var_label[]" value="<?php echo esc_attr($var['label']); ?>" placeholder="e.g. 1 KG" style="width:100%;"></td>
                            <td><input type="number" step="0.01" min="0" name="tattvah_var_price[]" value="<?php echo esc_attr($var['price']); ?>" placeholder="199" style="width:100%;"></td>
                            <td><input type="number" step="0.01" min="0" name="tattvah_var_mrp[]" value="<?php echo esc_attr($var['mrp'] > 0 ? $var['mrp'] : ''); ?>" placeholder="299" style="width:100%;"></td>
                            <td><input type="text" name="tattvah_var_sku[]" value="<?php echo esc_attr($var['sku']); ?>" placeholder="TAT-VC-1KG" style="width:100%;"></td>
                            <td><input type="number" step="0.01" min="0" name="tattvah_var_weight[]" value="<?php echo esc_attr($var['weight'] > 0 ? $var['weight'] : ''); ?>" placeholder="Auto" style="width:100%;"></td>
                            <td>
                                <div style="display:flex;gap:4px;align-items:flex-start;">
                                    <textarea name="tattvah_var_image[]" rows="2" placeholder="Paste image URLs (one per line or comma-separated) or click Select" style="width:100%;font-size:12px;"><?php echo esc_textarea(implode("\n", $var['images'])); ?></textarea>
                                    <button type="button" class="button tattvah-pick-var-image">Select</button>
                                </div>
                                <?php if (!empty($var['images'])): ?>
                                    <div style="display:flex;gap:4px;margin-top:4px;flex-wrap:wrap;">
                                        <?php foreach ($var['images'] as $thumb_u): ?>
                                            <img src="<?php echo esc_url($thumb_u); ?>" style="width:28px;height:28px;object-fit:cover;border-radius:3px;border:1px solid #ddd;">
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td><input type="text" name="tattvah_var_unit[]" value="<?php echo esc_attr($var['unit']); ?>" placeholder="Rs. 199/kg" style="width:100%;"></td>
                            <td><input type="text" name="tattvah_var_badge[]" value="<?php echo esc_attr($var['badge']); ?>" placeholder="BEST VALUE" style="width:100%;"></td>
                            <td><button type="button" class="button tattvah-remove-var-row">Remove</button></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <button type="button" class="button button-secondary" id="tattvah-add-var-row">+ Add Weight Variation</button>
    <script>
        (function () {
            const tableBody = document.querySelector('#tattvah-variations-table tbody');
            const addBtn = document.getElementById('tattvah-add-var-row');
            if (!tableBody || !addBtn) return;

            addBtn.addEventListener('click', function () {
                const tr = document.createElement('tr');
                tr.innerHTML =
                    '<td><input type="text" name="tattvah_var_label[]" placeholder="e.g. 2 KG" style="width:100%;"></td>' +
                    '<td><input type="number" step="0.01" min="0" name="tattvah_var_price[]" placeholder="349" style="width:100%;"></td>' +
                    '<td><input type="number" step="0.01" min="0" name="tattvah_var_mrp[]" placeholder="499" style="width:100%;"></td>' +
                    '<td><input type="text" name="tattvah_var_sku[]" placeholder="TAT-VC-2KG" style="width:100%;"></td>' +
                    '<td><input type="number" step="0.01" min="0" name="tattvah_var_weight[]" placeholder="Auto" style="width:100%;"></td>' +
                    '<td><div style="display:flex;gap:4px;align-items:flex-start;"><textarea name="tattvah_var_image[]" rows="2" placeholder="Paste image URLs (one per line) or click Select" style="width:100%;font-size:12px;"></textarea><button type="button" class="button tattvah-pick-var-image">Select</button></div></td>' +
                    '<td><input type="text" name="tattvah_var_unit[]" placeholder="Rs. 175/kg" style="width:100%;"></td>' +
                    '<td><input type="text" name="tattvah_var_badge[]" placeholder="BEST VALUE" style="width:100%;"></td>' +
                    '<td><button type="button" class="button tattvah-remove-var-row">Remove</button></td>';
                tableBody.appendChild(tr);
            });

            tableBody.addEventListener('click', function (e) {
                if (e.target && e.target.classList.contains('tattvah-remove-var-row')) {
                    const row = e.target.closest('tr');
                    if (row) row.remove();
                    return;
                }
                if (e.target && e.target.classList.contains('tattvah-pick-var-image')) {
                    const row = e.target.closest('tr');
                    const input = row ? row.querySelector('[name="tattvah_var_image[]"]') : null;
                    if (!input || typeof wp === 'undefined' || !wp.media) return;
                    const frame = wp.media({
                        title: 'Select Variant Gallery Images (hold Cmd/Ctrl for multiple)',
                        button: { text: 'Use selected images' },
                        multiple: true
                    });
                    frame.on('select', function () {
                        const selection = frame.state().get('selection').toJSON();
                        const urls = selection
                            .map(att => att && att.url ? att.url : '')
                            .filter(Boolean)
                            .slice(0, 5);
                        if (urls.length > 0) {
                            input.value = urls.join('\n');
                        }
                    });
                    frame.open();
                }
            });
        })();
    </script>
    <?php
}

/**
 * Save Weight / Packaging Variations meta box.
 *
 * @param int $post_id Product post ID.
 */
function tattvah_save_variations_meta_box($post_id)
{
    if (!isset($_POST['tattvah_variations_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['tattvah_variations_nonce'])), 'tattvah_save_variations_nonce')) {
        return;
    }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    $labels  = isset($_POST['tattvah_var_label']) && is_array($_POST['tattvah_var_label']) ? $_POST['tattvah_var_label'] : array();
    $prices  = isset($_POST['tattvah_var_price']) && is_array($_POST['tattvah_var_price']) ? $_POST['tattvah_var_price'] : array();
    $mrps    = isset($_POST['tattvah_var_mrp']) && is_array($_POST['tattvah_var_mrp']) ? $_POST['tattvah_var_mrp'] : array();
    $skus    = isset($_POST['tattvah_var_sku']) && is_array($_POST['tattvah_var_sku']) ? $_POST['tattvah_var_sku'] : array();
    $weights = isset($_POST['tattvah_var_weight']) && is_array($_POST['tattvah_var_weight']) ? $_POST['tattvah_var_weight'] : array();
    $images  = isset($_POST['tattvah_var_image']) && is_array($_POST['tattvah_var_image']) ? $_POST['tattvah_var_image'] : array();
    $units   = isset($_POST['tattvah_var_unit']) && is_array($_POST['tattvah_var_unit']) ? $_POST['tattvah_var_unit'] : array();
    $badges  = isset($_POST['tattvah_var_badge']) && is_array($_POST['tattvah_var_badge']) ? $_POST['tattvah_var_badge'] : array();

    $saved = array();
    $count = count($labels);
    for ($i = 0; $i < $count; $i++) {
        $label  = sanitize_text_field(wp_unslash((string) ($labels[$i] ?? '')));
        $price  = floatval($prices[$i] ?? 0);
        $mrp    = floatval($mrps[$i] ?? 0);
        $sku    = sanitize_text_field(wp_unslash((string) ($skus[$i] ?? '')));
        $weight = floatval($weights[$i] ?? 0);
        $raw_images_str = (string) ($images[$i] ?? '');
        $raw_parts      = preg_split('/[\r\n,]+/', wp_unslash($raw_images_str));
        $var_images     = array();
        if (is_array($raw_parts)) {
            foreach ($raw_parts as $part) {
                $clean_u = esc_url_raw(trim($part));
                if ($clean_u !== '') {
                    $var_images[] = $clean_u;
                }
            }
        }
        $var_images = array_slice(array_values(array_unique($var_images)), 0, 5);
        $image      = !empty($var_images) ? $var_images[0] : '';
        $unit       = sanitize_text_field(wp_unslash((string) ($units[$i] ?? '')));
        $badge      = sanitize_text_field(wp_unslash((string) ($badges[$i] ?? '')));

        if ($label === '' || $price <= 0) {
            continue;
        }

        $saved[] = array(
            'label'  => $label,
            'price'  => $price,
            'mrp'    => $mrp,
            'sku'    => $sku,
            'weight' => $weight,
            'image'  => $image,
            'images' => $var_images,
            'unit'   => $unit,
            'badge'  => $badge,
        );
    }

    if (!empty($saved)) {
        update_post_meta($post_id, '_tattvah_weight_variations', $saved);
    } else {
        delete_post_meta($post_id, '_tattvah_weight_variations');
    }
}
add_action('save_post_product', 'tattvah_save_variations_meta_box');
