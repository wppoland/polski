<?php

declare(strict_types=1);
namespace Polski\Service;

defined('ABSPATH') || exit;

use Polski\Admin\ModulesPage;
use Polski\Contract\HasHooks;

/**
 * Expert product reviews - custom post type for editorial reviews.
 *
 * Creates a dedicated CPT for expert/editorial reviews linked to products.
 * Displays reviews on product pages with rating, author info, and rich schema.
 * Good for SEO authority and differentiation from customer reviews.
 */
final class ExpertReviewService implements HasHooks
{
    private const CPT = 'expert_review';
    private const META_PRODUCT = '_expert_review_product_id';
    private const META_RATING = '_expert_review_rating';
    private const META_VERDICT = '_expert_review_verdict';

    /**
     * Per-request memo for `getReviewsForProduct()`. The single product page
     * calls the query twice (once from `displayOnProduct` and once from
     * `addSchemaReviews`) so memoising on the productId saves a duplicate WP_Query.
     *
     * @var array<int, list<\WP_Post>>
     */
    private array $reviewsCache = [];

    public function registerHooks(): void
    {
        if (! ModulesPage::isModuleEnabled('expert_reviews')) {
            return;
        }

        add_action('init', [$this, 'registerPostType']);
        add_action('add_meta_boxes', [$this, 'addMetaBoxes']);
        add_action('admin_enqueue_scripts', [$this, 'enqueueProductSearch']);
        add_action('save_post_' . self::CPT, [$this, 'saveMetaBoxes']);

        // Display on product page.
        add_action('woocommerce_after_single_product_summary', [$this, 'displayOnProduct'], 15);

        // Schema.org markup, merged into WooCommerce's own Product node.
        add_filter('woocommerce_structured_data_product', [$this, 'addSchemaReviews'], 10, 2);
    }

    public function registerPostType(): void
    {
        register_post_type(self::CPT, [
            'labels' => [
                'name' => __('Expert Reviews', 'polski'),
                'singular_name' => __('Expert Review', 'polski'),
                'add_new' => __('Add review', 'polski'),
                'add_new_item' => __('Add expert review', 'polski'),
                'edit_item' => __('Edit expert review', 'polski'),
                'search_items' => __('Search expert reviews', 'polski'),
            ],
            'public' => false,
            'show_ui' => true,
            'show_in_menu' => 'edit.php?post_type=product',
            'supports' => ['title', 'editor', 'thumbnail', 'author'],
            'menu_icon' => 'dashicons-star-filled',
            // Reviews publish onto products, so writing one takes the product capabilities.
            'capability_type' => 'product',
            'map_meta_cap' => true,
        ]);
    }

    public function addMetaBoxes(): void
    {
        add_meta_box(
            'expert_review_details',
            __('Review Details', 'polski'),
            [$this, 'renderMetaBox'],
            self::CPT,
            'side',
            'high',
        );
    }

    /**
     * Load WooCommerce's own product search on this CPT's edit screen.
     *
     * The picker below is an AJAX search, so the screen no longer reads the
     * catalogue to draw itself.
     */
    public function enqueueProductSearch(): void
    {
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;

        if ($screen === null || $screen->post_type !== self::CPT) {
            return;
        }

        wp_enqueue_script('wc-enhanced-select');
        wp_enqueue_style('woocommerce_admin_styles');
    }

    public function renderMetaBox(\WP_Post $post): void
    {
        wp_nonce_field('polski_expert_review', '_polski_er_nonce');

        $productId = (int) get_post_meta($post->ID, self::META_PRODUCT, true);
        $rating = (float) get_post_meta($post->ID, self::META_RATING, true);
        $verdict = get_post_meta($post->ID, self::META_VERDICT, true);

        // Product selector. WooCommerce's own AJAX search, so a store with
        // 20000 products does not load all of them to draw one dropdown. The
        // only option in the markup is the one already chosen.
        $selected = $productId > 0 ? wc_get_product($productId) : null;

        echo '<p><label><strong>' . esc_html__('Product', 'polski') . '</strong></label><br>';
        printf(
            '<select class="wc-product-search" name="expert_review_product_id" style="width:100%%" data-placeholder="%s" data-action="woocommerce_json_search_products_and_variations" data-allow_clear="true">',
            esc_attr__('Search for a product...', 'polski'),
        );

        if ($selected instanceof \WC_Product) {
            printf(
                '<option value="%s" selected="selected">%s</option>',
                esc_attr((string) $selected->get_id()),
                esc_html(wp_strip_all_tags($selected->get_formatted_name())),
            );
        }

        echo '</select></p>';

        // Rating.
        printf(
            '<p><label><strong>%s</strong></label><br><input type="number" name="expert_review_rating" value="%s" min="1" max="10" step="0.5" style="width:80px"> / 10</p>',
            esc_html__('Rating', 'polski'),
            esc_attr($rating > 0 ? (string) $rating : ''),
        );

        // Verdict.
        printf(
            '<p><label><strong>%s</strong></label><br><input type="text" name="expert_review_verdict" value="%s" style="width:100%%" placeholder="%s"></p>',
            esc_html__('Verdict', 'polski'),
            esc_attr($verdict),
            esc_attr__('e.g. Recommended, Best in class', 'polski'),
        );
    }

    public function saveMetaBoxes(int $postId): void
    {
        if (! isset($_POST['_polski_er_nonce']) || ! wp_verify_nonce(sanitize_text_field((string) wp_unslash($_POST['_polski_er_nonce'])), 'polski_expert_review')) {
            return;
        }

        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        if (! current_user_can('edit_post', $postId)) {
            return;
        }

        $productId = isset($_POST['expert_review_product_id']) ? absint(wp_unslash($_POST['expert_review_product_id'])) : 0;
        // Attaching a review publishes onto that product, so the user must be allowed to edit it.
        $postType = $productId > 0 ? get_post_type($productId) : '';
        $targetId = $postType === 'product_variation' ? (int) wp_get_post_parent_id($productId) : $productId;
        if ($productId > 0 && (! in_array($postType, ['product', 'product_variation'], true) || $targetId <= 0 || ! current_user_can('edit_post', $targetId))) {
            return;
        }
        $ratingInput = isset($_POST['expert_review_rating']) ? sanitize_text_field((string) wp_unslash($_POST['expert_review_rating'])) : '0';
        $rating = min(10.0, max(0.0, (float) $ratingInput));
        $verdict = isset($_POST['expert_review_verdict']) ? sanitize_text_field((string) wp_unslash($_POST['expert_review_verdict'])) : '';

        update_post_meta($postId, self::META_PRODUCT, $productId);
        update_post_meta($postId, self::META_RATING, $rating);
        update_post_meta($postId, self::META_VERDICT, $verdict);
    }

    /**
     * Display expert reviews on the single product page.
     */
    public function displayOnProduct(): void
    {
        global $product;

        if (! $product instanceof \WC_Product) {
            return;
        }

        $reviews = $this->getReviewsForProduct($product);

        if (empty($reviews)) {
            return;
        }

        echo '<div class="polski-expert-reviews" style="margin:32px 0">';
        printf('<h2>%s</h2>', esc_html__('Expert Reviews', 'polski'));

        foreach ($reviews as $review) {
            $rating = (float) get_post_meta($review->ID, self::META_RATING, true);
            $verdict = get_post_meta($review->ID, self::META_VERDICT, true);
            $author = get_the_author_meta('display_name', (int) $review->post_author);
            $date = get_the_date('', $review);
            $thumbnailId = (int) get_post_thumbnail_id($review);
            $alt = $thumbnailId > 0 ? trim((string) get_post_meta($thumbnailId, '_wp_attachment_image_alt', true)) : '';
            $thumbnail = $thumbnailId > 0 ? get_the_post_thumbnail($review->ID, 'thumbnail', ['alt' => $alt !== '' ? $alt : $review->post_title]) : '';

            echo '<div class="polski-expert-review" style="border:1px solid #e2e8f0;border-radius:8px;padding:20px;margin-bottom:16px">';

            // Header.
            echo '<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px">';
            printf('<div><strong>%s</strong> <span style="color:#64748b">%s %s</span></div>', esc_html($review->post_title), esc_html__('by', 'polski'), esc_html($author));

            if ($rating > 0) {
                $color = $rating >= 8 ? '#16a34a' : ($rating >= 5 ? '#ca8a04' : '#dc2626');
                printf(
                    '<div style="background:%s;color:#fff;padding:4px 12px;border-radius:6px;font-weight:700;font-size:18px">%s/10</div>',
                    esc_attr($color),
                    esc_html(number_format($rating, 1)),
                );
            }

            echo '</div>';

            if ($thumbnail !== '') {
                echo '<div class="polski-expert-review-image" style="margin-bottom:12px">' . wp_kses_post($thumbnail) . '</div>';
            }

            // Content.
            echo '<div class="polski-expert-review-content">' . wp_kses_post(wpautop($review->post_content)) . '</div>';

            // Verdict.
            if (! empty($verdict)) {
                printf(
                    '<div style="margin-top:12px;padding:8px 12px;background:#f0f9ff;border-radius:6px"><strong>%s:</strong> %s</div>',
                    esc_html__('Verdict', 'polski'),
                    esc_html(is_string($verdict) ? $verdict : ''),
                );
            }

            printf('<div style="color:#94a3b8;font-size:12px;margin-top:8px">%s</div>', esc_html(is_scalar($date) ? (string) $date : ''));

            echo '</div>';
        }

        echo '</div>';
    }

    /**
     * Add expert reviews to WooCommerce's Product JSON-LD. A second standalone
     * Product node (no @id, no offers) would be a duplicate product to Google.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function addSchemaReviews(array $data, \WC_Product $product): array
    {
        $reviews = $this->getReviewsForProduct($product);

        if (empty($reviews)) {
            return $data;
        }

        $schemaReviews = [];

        foreach ($reviews as $review) {
            $rating = (float) get_post_meta($review->ID, self::META_RATING, true);
            $author = get_the_author_meta('display_name', (int) $review->post_author);

            $schemaReview = [
                '@type' => 'Review',
                'author' => ['@type' => 'Person', 'name' => $author],
                'datePublished' => get_the_date('c', $review),
                'reviewBody' => wp_strip_all_tags($review->post_content),
                'name' => $review->post_title,
            ];

            if ($rating > 0) {
                $schemaReview['reviewRating'] = [
                    '@type' => 'Rating',
                    'ratingValue' => $rating,
                    'bestRating' => 10,
                    'worstRating' => 1,
                ];
            }

            $schemaReviews[] = $schemaReview;
        }

        $existing = isset($data['review']) && is_array($data['review']) ? $data['review'] : [];
        $data['review'] = array_merge($existing, $schemaReviews);

        return $data;
    }

    /**
     * @return list<\WP_Post>
     */
    private function getReviewsForProduct(\WC_Product $product): array
    {
        $productId = $product->get_id();

        if (isset($this->reviewsCache[$productId])) {
            return $this->reviewsCache[$productId];
        }

        $query = new \WP_Query([
            'post_type' => self::CPT,
            'post_status' => 'publish',
            // The picker also offers variations, so a variable product shows the reviews linked to any of its variations.
            // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Filtering reviews by plugin's product meta; acceptable scope (per-product list).
            'meta_query' => [[
                'key' => self::META_PRODUCT,
                'value' => $product->is_type('variable') ? array_merge([$productId], array_map('intval', $product->get_children())) : [$productId],
                'compare' => 'IN',
            ]],
            'posts_per_page' => 10,
            'orderby' => 'date',
            'order' => 'DESC',
        ]);

        $posts = is_array($query->posts) ? $query->posts : [];

        $this->reviewsCache[$productId] = array_values(
            array_filter($posts, static fn ($post): bool => $post instanceof \WP_Post)
        );

        return $this->reviewsCache[$productId];
    }
}
