<?php
/**
 * Tattvah Product URL Slug Sync
 * - Ensures every product's URL slug (post_name) matches its Product Name (post_title)
 * - Runs a one-time sync for existing products and keeps slugs synced on future product saves
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * One-time sync of all existing product slugs to match their post_title.
 */
function tattvah_sync_existing_product_slugs()
{
    $sync_version = '1.0.0';
    if (get_option('tattvah_product_slug_sync_version') === $sync_version) {
        return;
    }

    $products = get_posts(array(
        'post_type'      => 'product',
        'post_status'    => array('publish', 'draft', 'pending', 'private'),
        'posts_per_page' => -1,
    ));

    if (!empty($products)) {
        // Temporarily unhook our save filter to avoid recursion
        remove_filter('wp_insert_post_data', 'tattvah_keep_product_slug_synced', 10);

        foreach ($products as $prod) {
            $clean_title = html_entity_decode((string) $prod->post_title, ENT_QUOTES, 'UTF-8');
            $desired     = sanitize_title($clean_title);
            if ($desired === '' || $prod->post_name === $desired) {
                continue;
            }

            $unique_slug = wp_unique_post_slug(
                $desired,
                $prod->ID,
                $prod->post_status,
                $prod->post_type,
                $prod->post_parent
            );

            if ($unique_slug !== $prod->post_name) {
                wp_update_post(array(
                    'ID'        => $prod->ID,
                    'post_name' => $unique_slug,
                ));
            }
        }

        add_filter('wp_insert_post_data', 'tattvah_keep_product_slug_synced', 10, 2);
    }

    update_option('tattvah_product_slug_sync_version', $sync_version);
}
add_action('init', 'tattvah_sync_existing_product_slugs', 20);

/**
 * Keep product URL slug synced with its Product Name whenever a product is saved.
 *
 * @param array $data    Sanitized post data.
 * @param array $postarr Raw post data.
 * @return array
 */
function tattvah_keep_product_slug_synced($data, $postarr)
{
    if (!isset($data['post_type']) || $data['post_type'] !== 'product') {
        return $data;
    }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return $data;
    }
    if (isset($data['post_status']) && in_array($data['post_status'], array('auto-draft', 'trash'), true)) {
        return $data;
    }

    $title = isset($data['post_title']) ? wp_unslash((string) $data['post_title']) : '';
    $clean_title = html_entity_decode($title, ENT_QUOTES, 'UTF-8');
    $desired = sanitize_title($clean_title);

    if ($desired !== '') {
        $post_id = isset($postarr['ID']) ? intval($postarr['ID']) : 0;
        $data['post_name'] = wp_unique_post_slug(
            $desired,
            $post_id,
            $data['post_status'] ?? 'publish',
            'product',
            intval($data['post_parent'] ?? 0)
        );
    }

    return $data;
}
add_filter('wp_insert_post_data', 'tattvah_keep_product_slug_synced', 10, 2);
