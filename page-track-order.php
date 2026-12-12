<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="/wp-content/themes/tattvah/build/frontPage/frontPage.css?v=82933">
    <link rel="stylesheet" href="/wp-content/themes/tattvah/build/trackOrder/trackOrder.css?v=82933">
    <script type="module" defer src="/wp-content/themes/tattvah/build/trackOrder/trackOrder.bundle.js?v=82933"></script>
    <?php
    $prefill_order = isset($_GET['order_id']) ? sanitize_text_field(wp_unslash($_GET['order_id'])) : '';
    get_header();
    ?>

    <main class="w-full bg-tattvah-bg font-openSans text-gray-800 min-h-[60vh]">
        <!-- Page Header -->
        <section class="pt-16 md:pt-24 pb-12 max-w-7xl mx-auto px-4 md:px-8 text-center" data-aos="fade-up">
            <h1 class="text-4xl md:text-5xl font-lora text-tattvah-maroon mb-4"><?php echo get_the_title() ? esc_html(get_the_title()) : 'Track Your Order'; ?></h1>
            <div class="w-16 h-1 bg-tattvah-peach mx-auto mb-6"></div>
            <p class="text-gray-600 text-xl max-w-2xl mx-auto">
                Enter your Tattvah Order ID (e.g. <strong>TAT-XXXXXX</strong>) or Shiprocket AWB Tracking Number to check your live shipment status.
            </p>
        </section>

        <!-- Content -->
        <section class="pb-24 max-w-4xl mx-auto px-4 md:px-8">
            <div class="bg-white p-8 md:p-12 rounded-md shadow-sm border border-gray-100">
                <form id="tattvah-track-form" class="flex flex-col sm:flex-row gap-4">
                    <input type="text" id="tattvah-track-input" name="order_query"
                        value="<?php echo esc_attr($prefill_order); ?>"
                        placeholder="Enter Order ID (TAT-XXXXXX) or AWB Number" required
                        class="flex-1 border border-solid border-gray-300 bg-white p-4 text-xl rounded-md focus:outline-none focus:border-brand-primary focus:ring-1 focus:ring-brand-primary">
                    <button type="submit" id="tattvah-track-btn"
                        class="px-8 py-4 bg-brand-primary text-white font-semibold uppercase tracking-widest text-sm rounded-md hover:bg-brand-secondary transition-colors shadow-sm cursor-pointer">
                        Track Order
                    </button>
                </form>

                <div id="tattvah-track-error" class="hidden mt-6 p-4 bg-red-50 border border-red-200 rounded-md text-red-700 text-lg font-medium text-center"></div>
                <div id="tattvah-track-result" class="hidden mt-8 border-t border-gray-200 pt-8"></div>

                <?php if (have_posts()):
                    while (have_posts()):
                        the_post();
                        $page_content = trim(get_the_content());
                        if ($page_content !== ''): ?>
                            <div class="mt-8 pt-8 border-t border-gray-100 prose prose-lg max-w-none text-gray-600 leading-relaxed font-openSans text-center">
                                <?php the_content(); ?>
                            </div>
                        <?php endif;
                    endwhile;
                endif; ?>
            </div>
        </section>
    </main>

    <?php get_footer(); ?>

</body>

</html>
