<?php

declare(strict_types=1);

/**
 * PHPUnit bootstrap file.
 */

// Define ABSPATH for plugin files that guard against direct access.
if (! defined('ABSPATH')) {
    define('ABSPATH', dirname(__DIR__) . '/');
}

if (! defined('Polski\\PLUGIN_DIR')) {
    define('Polski\\PLUGIN_DIR', dirname(__DIR__));
}

// Composer autoloader.
require_once dirname(__DIR__) . '/vendor/autoload.php';

// WordPress time constants (used as class-constant values in some services).
if (! defined('MINUTE_IN_SECONDS')) {
    define('MINUTE_IN_SECONDS', 60);
}
if (! defined('HOUR_IN_SECONDS')) {
    define('HOUR_IN_SECONDS', 60 * 60);
}
if (! defined('DAY_IN_SECONDS')) {
    define('DAY_IN_SECONDS', 60 * 60 * 24);
}
if (! defined('WEEK_IN_SECONDS')) {
    define('WEEK_IN_SECONDS', 60 * 60 * 24 * 7);
}

// ── Minimal WordPress function stubs for unit tests ─────────────────────────
// These stubs allow services to be instantiated without a full WordPress load.
// They return sensible defaults and are intentionally simple.

if (! function_exists('get_option')) {
    function get_locale(): string
    {
        return 'en_US';
    }
    function get_option(string $option, mixed $default = false): mixed
    {
        if (isset($GLOBALS['polski_test_options']) && is_array($GLOBALS['polski_test_options'])
            && array_key_exists($option, $GLOBALS['polski_test_options'])) {
            return $GLOBALS['polski_test_options'][$option];
        }

        return $default;
    }
}

if (! function_exists('current_user_can')) {
    function current_user_can(string $capability, mixed ...$args): bool
    {
        unset($args);

        return in_array($capability, $GLOBALS['polski_test_caps'] ?? [], true);
    }
}

if (! function_exists('update_option')) {
    function update_option(string $option, mixed $value, string|bool $autoload = 'yes'): bool
    {
        unset($autoload);
        if (! isset($GLOBALS['polski_test_options']) || ! is_array($GLOBALS['polski_test_options'])) {
            $GLOBALS['polski_test_options'] = [];
        }
        $GLOBALS['polski_test_options'][$option] = $value;

        return true;
    }
}

if (! function_exists('delete_option')) {
    function delete_option(string $option): bool
    {
        if (isset($GLOBALS['polski_test_options']) && is_array($GLOBALS['polski_test_options'])) {
            unset($GLOBALS['polski_test_options'][$option]);
        }

        return true;
    }
}

if (! function_exists('__')) {
    function __(string $text, string $domain = 'default'): string
    {
        return $text;
    }
}

if (! function_exists('_e')) {
    function _e(string $text, string $domain = 'default'): void
    {
        echo $text;
    }
}

if (! function_exists('_n')) {
    function _n(string $single, string $plural, int $number, string $domain = 'default'): string
    {
        // English plural rule is enough for unit tests; real pluralisation is
        // the .mo file's job at runtime.
        return $number === 1 ? $single : $plural;
    }
}

if (! function_exists('esc_html')) {
    function esc_html(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}

if (! function_exists('esc_attr')) {
    function esc_attr(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}

if (! function_exists('wp_parse_url')) {
    function wp_parse_url(string $url, int $component = -1): mixed
    {
        return parse_url($url, $component);
    }
}

if (! function_exists('esc_url')) {
    function esc_url(string $url): string
    {
        return filter_var($url, FILTER_SANITIZE_URL) ?: '';
    }
}

if (! function_exists('esc_html__')) {
    function esc_html__(string $text, string $domain = 'default'): string
    {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}

if (! function_exists('esc_html_e')) {
    function esc_html_e(string $text, string $domain = 'default'): void
    {
        echo htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}

if (! function_exists('esc_attr__')) {
    function esc_attr__(string $text, string $domain = 'default'): string
    {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}

if (! function_exists('esc_attr_e')) {
    function esc_attr_e(string $text, string $domain = 'default'): void
    {
        echo htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}

if (! function_exists('wp_kses')) {
    function wp_kses(string $string, array $allowed = []): string
    {
        unset($allowed);
        return strip_tags($string);
    }
}

if (! function_exists('wp_kses_post')) {
    function wp_kses_post(string $data): string
    {
        return $data;
    }
}

if (! function_exists('admin_url')) {
    function admin_url(string $path = '', string $scheme = 'admin'): string
    {
        return 'https://example.test/wp-admin/' . ltrim($path, '/');
    }
}

if (! function_exists('wp_salt')) {
    function wp_salt(string $scheme = 'auth'): string
    {
        return 'polski-test-salt-' . $scheme;
    }
}

if (! function_exists('get_the_terms')) {
    function get_the_terms(int $postId, string $taxonomy): array|false|\WP_Error
    {
        $store = $GLOBALS['polski_test_terms'][$taxonomy][$postId] ?? null;
        if ($store === null) {
            return false;
        }
        if (is_callable($store)) {
            return $store();
        }
        return $store;
    }
}

if (! class_exists('WP_Term')) {
    class WP_Term
    {
        public int $term_id = 0;
        public string $name = '';
        public string $slug = '';
        public string $taxonomy = '';

        public function __construct(int $term_id = 0, string $name = '', string $taxonomy = '', string $slug = '')
        {
            $this->term_id = $term_id;
            $this->name = $name;
            $this->taxonomy = $taxonomy;
            $this->slug = $slug;
        }
    }
}

if (! class_exists('WP_Post')) {
    class WP_Post
    {
        public int $ID = 0;
        public string $post_type = 'post';

        public function __construct(int $id = 0, string $post_type = 'post')
        {
            $this->ID = $id;
            $this->post_type = $post_type;
        }
    }
}

if (! class_exists('WP_Query')) {
    class WP_Query
    {
        /** @var list<WP_Post> */
        public array $posts = [];

        /**
         * @param list<WP_Post> $posts
         */
        public function __construct(array $posts = [])
        {
            $this->posts = $posts;
        }
    }
}

if (! class_exists('WP_REST_Request')) {
    class WP_REST_Request
    {
        /** @var array<string, mixed> */
        private array $jsonParams = [];

        public function __construct(private string $method = 'GET', private string $route = '')
        {
        }

        public function set_header(string $key, string $value): void
        {
            unset($key, $value);
        }

        public function set_body(string $body): void
        {
            $decoded = json_decode($body, true);
            $this->jsonParams = is_array($decoded) ? $decoded : [];
        }

        /**
         * @param array<string, mixed> $params
         */
        public function set_json_params(array $params): void
        {
            $this->jsonParams = $params;
        }

        /**
         * @return array<string, mixed>
         */
        public function get_json_params(): array
        {
            return $this->jsonParams;
        }

        public function get_param(string $key): mixed
        {
            return $this->jsonParams[$key] ?? null;
        }
    }
}

if (! class_exists('WP_REST_Controller')) {
    class WP_REST_Controller
    {
        protected $namespace = '';
        protected $rest_base = '';
    }
}

if (! class_exists('WP_REST_Response')) {
    class WP_REST_Response
    {
        public function __construct(private mixed $data = null, private int $status = 200)
        {
        }

        public function get_status(): int
        {
            return $this->status;
        }

        public function get_data(): mixed
        {
            return $this->data;
        }
    }
}

if (! function_exists('wp_cache_get')) {
    function wp_cache_get(string $key, string $group = '', bool $force = false, ?bool &$found = null): mixed
    {
        unset($force);
        $store = $GLOBALS['polski_test_object_cache'][$group] ?? [];
        if (array_key_exists($key, $store)) {
            $found = true;
            return $store[$key];
        }
        $found = false;
        return false;
    }
}

if (! function_exists('wp_cache_set')) {
    function wp_cache_set(string $key, mixed $value, string $group = '', int $ttl = 0): bool
    {
        unset($ttl);
        $GLOBALS['polski_test_object_cache'][$group][$key] = $value;
        return true;
    }
}

if (! function_exists('wp_cache_delete')) {
    function wp_cache_delete(string $key, string $group = ''): bool
    {
        unset($GLOBALS['polski_test_object_cache'][$group][$key]);
        return true;
    }
}

if (! function_exists('set_transient')) {
    function set_transient(string $transient, mixed $value, int $expiration = 0): bool
    {
        $GLOBALS['polski_test_transients'][$transient] = [
            'value' => $value,
            'expires' => $expiration > 0 ? time() + $expiration : 0,
        ];
        return true;
    }
}

if (! function_exists('get_transient')) {
    function get_transient(string $transient): mixed
    {
        if (! isset($GLOBALS['polski_test_transients'][$transient])) {
            return false;
        }
        $entry = $GLOBALS['polski_test_transients'][$transient];
        if ($entry['expires'] > 0 && $entry['expires'] < time()) {
            unset($GLOBALS['polski_test_transients'][$transient]);
            return false;
        }
        return $entry['value'];
    }
}

if (! function_exists('delete_transient')) {
    function delete_transient(string $transient): bool
    {
        unset($GLOBALS['polski_test_transients'][$transient]);
        return true;
    }
}

if (! function_exists('wp_get_referer')) {
    function wp_get_referer(): string|false
    {
        return false;
    }
}

if (! function_exists('wp_mail')) {
    function wp_mail(string|array $to, string $subject, string $message, string|array $headers = '', string|array $attachments = []): bool
    {
        $GLOBALS['polski_test_mail'][] = compact('to', 'subject', 'message', 'headers', 'attachments');
        return true;
    }
}

if (! function_exists('wc_get_orders')) {
    /**
     * Models wc_get_orders() closely enough to expose a paging bug.
     *
     * $GLOBALS['polski_test_orders'] is a LIVE set, held in the order the query
     * returns it (newest first). A test can hand
     * $GLOBALS['polski_test_order_mutation'] a callable, which runs after every
     * query with that query's args and its result, and stands in for the
     * checkout or the trashed order that lands while an export is running.
     * Offset or page paging over that set repeats or skips a row; a caller that
     * fixes its rows up front does not.
     *
     * Supported args: limit, page, offset, post__in, return.
     */
    function wc_get_orders(array $args = []): array
    {
        $GLOBALS['polski_test_order_queries'][] = $args;

        $orders = array_values($GLOBALS['polski_test_orders'] ?? []);

        if (isset($args['post__in'])) {
            $wanted = array_map('intval', (array) $args['post__in']);
            $orders = array_values(array_filter(
                $orders,
                static fn ($order): bool => in_array((int) $order->get_id(), $wanted, true),
            ));
        } else {
            $limit = (int) ($args['limit'] ?? -1);

            if ($limit >= 1) {
                $page = max(1, (int) ($args['page'] ?? 1));
                $offset = isset($args['offset']) && $args['offset'] !== ''
                    ? (int) $args['offset']
                    : ($page - 1) * $limit;
                $orders = array_slice($orders, $offset, $limit);
            }
        }

        if (($args['return'] ?? 'objects') === 'ids') {
            $orders = array_map(static fn ($order): int => (int) $order->get_id(), $orders);
        }

        $mutation = $GLOBALS['polski_test_order_mutation'] ?? null;

        if (is_callable($mutation)) {
            $mutation($args, $orders);
        }

        return $orders;
    }
}

if (! function_exists('wc_get_products')) {
    /**
     * Models the part of wc_get_products() that decides WHICH products come
     * back, including the trap that hid a defect through a whole release:
     * WC_Product_Data_Store_CPT::get_wp_query_args() copies the 'include' query
     * var over 'post__in' before WP_Query sees either, and 'include' defaults to
     * an empty array. A caller that asks by 'post__in' therefore has its list
     * replaced with nothing, and is handed the first `limit` products of the
     * whole set instead. This stub does the same, so a hydration that goes back
     * to 'post__in' hands the test the wrong products rather than passing.
     *
     * $GLOBALS['polski_test_products'] holds the set in the order the query
     * returns it with no orderby (newest first).
     * Supported args: include, limit, return, orderby ('title'), order.
     */
    function wc_get_products(array $args = []): array
    {
        $GLOBALS['polski_test_product_queries'][] = $args;

        $products = array_values($GLOBALS['polski_test_products'] ?? []);

        // 'include' is honoured; 'post__in' is not a product query var and never
        // reaches the database.
        $include = array_map('intval', (array) ($args['include'] ?? []));

        if ($include !== []) {
            $products = array_values(array_filter(
                $products,
                static fn ($product): bool => in_array((int) $product->get_id(), $include, true),
            ));
        }

        if (($args['orderby'] ?? '') === 'title') {
            usort($products, static fn ($a, $b): int => strcmp((string) $a->get_name(), (string) $b->get_name()));

            if (strtoupper((string) ($args['order'] ?? 'ASC')) === 'DESC') {
                $products = array_reverse($products);
            }
        }

        $limit = (int) ($args['limit'] ?? -1);

        if ($limit >= 1) {
            $products = array_slice($products, 0, $limit);
        }

        if (($args['return'] ?? 'objects') === 'ids') {
            $products = array_map(static fn ($product): int => (int) $product->get_id(), $products);
        }

        return $products;
    }
}

if (! function_exists('get_users')) {
    /**
     * Slices $GLOBALS['polski_test_users'] the way WP_User_Query would, so a
     * caller that forgets to page gets everything in one go and a caller that
     * pages gets exactly its slice.
     */
    function get_users(array $args = []): array
    {
        $GLOBALS['polski_test_user_queries'][] = $args;

        // A caller that never removes or excludes the accounts it just looked at
        // asks the same question forever. Fail loudly instead of hanging.
        if (count($GLOBALS['polski_test_user_queries']) > 50) {
            throw new RuntimeException(
                'get_users() ran 50 times: the caller is not making progress through the result set.',
            );
        }

        $users = array_values($GLOBALS['polski_test_users'] ?? []);
        $exclude = array_map('intval', (array) ($args['exclude'] ?? []));

        if ($exclude !== []) {
            $users = array_values(array_filter(
                $users,
                static fn ($id): bool => ! in_array((int) $id, $exclude, true),
            ));
        }

        $number = (int) ($args['number'] ?? -1);

        if ($number < 1) {
            return $users;
        }

        return array_slice($users, (int) ($args['offset'] ?? 0), $number);
    }
}

if (! function_exists('wc_get_customer_order_count')) {
    function wc_get_customer_order_count(int $userId): int
    {
        return (int) ($GLOBALS['polski_test_customer_order_counts'][$userId] ?? 0);
    }
}

if (! function_exists('wp_delete_user')) {
    function wp_delete_user(int $userId, ?int $reassign = null): bool
    {
        // wp_delete_user() returns false when a filter or a failed query stops
        // the delete. The account then stays in the result set.
        if (in_array($userId, array_map('intval', $GLOBALS['polski_test_undeletable_users'] ?? []), true)) {
            return false;
        }

        $GLOBALS['polski_test_deleted_users'][] = $userId;
        $GLOBALS['polski_test_users'] = array_values(array_filter(
            $GLOBALS['polski_test_users'] ?? [],
            static fn ($id): bool => (int) $id !== $userId,
        ));

        return true;
    }
}

if (! function_exists('wc_get_order')) {
    function wc_get_order(int|object $order = 0): mixed
    {
        if (is_object($order)) {
            return $order;
        }
        return $GLOBALS['polski_test_order_by_id'][$order] ?? false;
    }
}

if (! function_exists('wp_generate_password')) {
    function wp_generate_password(int $length = 12, bool $specialChars = true, bool $extraSpecialChars = false): string
    {
        $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $out = '';
        for ($i = 0; $i < $length; $i++) {
            $out .= $chars[random_int(0, strlen($chars) - 1)];
        }
        return $out;
    }
}

if (! function_exists('is_email')) {
    function is_email(string $email): string|false
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) === $email ? $email : false;
    }
}

if (! function_exists('sanitize_email')) {
    function sanitize_email(string $email): string
    {
        $email = filter_var($email, FILTER_SANITIZE_EMAIL);
        return $email !== false ? $email : '';
    }
}

if (! function_exists('wp_unslash')) {
    function wp_unslash(mixed $value): mixed
    {
        if (is_string($value)) {
            return stripslashes($value);
        }
        if (is_array($value)) {
            return array_map('wp_unslash', $value);
        }
        return $value;
    }
}

if (! function_exists('wp_verify_nonce')) {
    function wp_verify_nonce(string $nonce, string $action = ''): int|false
    {
        // In unit tests we accept any non-empty nonce that matches the action prefix.
        return ($nonce !== '' && str_starts_with($nonce, 'nonce_' . $action)) ? 1 : false;
    }
}

if (! function_exists('wp_create_nonce')) {
    function wp_create_nonce(string $action = ''): string
    {
        return 'nonce_' . $action;
    }
}

if (! function_exists('home_url')) {
    function home_url(string $path = ''): string
    {
        return 'https://example.test/' . ltrim($path, '/');
    }
}

if (! function_exists('add_query_arg')) {
    function add_query_arg(string|array $key, mixed $value = null, string $url = ''): string
    {
        $args = is_array($key) ? $key : [$key => $value];
        if ($url === '') {
            $url = '/';
        }
        $separator = str_contains($url, '?') ? '&' : '?';
        return $url . $separator . http_build_query($args);
    }
}

if (! function_exists('wp_safe_redirect')) {
    function wp_safe_redirect(string $location, int $status = 302): bool
    {
        $GLOBALS['polski_test_last_redirect'] = $location;
        return true;
    }
}

if (! function_exists('absint')) {
    function absint(mixed $value): int
    {
        return abs((int) $value);
    }
}

if (! function_exists('sanitize_text_field')) {
    function sanitize_text_field(string $str): string
    {
        return trim(strip_tags($str));
    }
}

if (! function_exists('wp_json_encode')) {
    function wp_json_encode(mixed $data, int $options = 0, int $depth = 512): string|false
    {
        return json_encode($data, $options, $depth);
    }
}

if (! function_exists('wp_strip_all_tags')) {
    function wp_strip_all_tags(string $text, bool $removeBreaks = false): string
    {
        $text = strip_tags($text);
        if ($removeBreaks) {
            $text = preg_replace('/[\r\n\t ]+/', ' ', $text) ?? $text;
        }
        return trim($text);
    }
}

if (! function_exists('wp_parse_args')) {
    function wp_parse_args(array|string $args, array $defaults = []): array
    {
        if (is_string($args)) {
            parse_str($args, $parsed);
            $args = $parsed;
        }
        return array_merge($defaults, $args);
    }
}

if (! function_exists('shortcode_atts')) {
    function shortcode_atts(array $pairs, array $atts, string $shortcode = ''): array
    {
        return array_merge($pairs, array_intersect_key($atts, $pairs));
    }
}

if (! function_exists('apply_filters')) {
    function apply_filters(string $hookName, mixed $value, mixed ...$args): mixed
    {
        return $value;
    }
}

if (! function_exists('has_filter')) {
    /**
     * Nothing hooks anything in a unit test, and add_filter() above is a no-op,
     * so the honest answer is always no.
     */
    function has_filter(string $hookName = '', mixed $callback = false): bool
    {
        return false;
    }
}

if (! function_exists('get_queried_object')) {
    function get_queried_object(): mixed
    {
        return $GLOBALS['polski_test_queried_object'] ?? null;
    }
}

if (! function_exists('is_shop')) {
    function is_shop(): bool
    {
        return (bool) ($GLOBALS['polski_test_is_shop'] ?? false);
    }
}

if (! function_exists('is_post_type_archive')) {
    function is_post_type_archive(string $postType = ''): bool
    {
        return $postType === 'product' && (bool) ($GLOBALS['polski_test_is_product_archive'] ?? false);
    }
}

if (! function_exists('is_product_category')) {
    function is_product_category(): bool
    {
        return (bool) ($GLOBALS['polski_test_is_product_category'] ?? false);
    }
}

if (! function_exists('is_product_tag')) {
    function is_product_tag(): bool
    {
        return (bool) ($GLOBALS['polski_test_is_product_tag'] ?? false);
    }
}

if (! function_exists('is_product_taxonomy')) {
    function is_product_taxonomy(): bool
    {
        return (bool) ($GLOBALS['polski_test_is_product_taxonomy'] ?? false);
    }
}

if (! function_exists('add_action')) {
    function add_action(string $hookName, callable $callback, int $priority = 10, int $acceptedArgs = 1): bool
    {
        return true;
    }
}

if (! function_exists('add_filter')) {
    function add_filter(string $hookName, callable $callback, int $priority = 10, int $acceptedArgs = 1): bool
    {
        return true;
    }
}

if (! function_exists('do_action')) {
    function do_action(string $hookName, mixed ...$args): void
    {
        // No-op in unit tests.
    }
}

if (! function_exists('is_wp_error')) {
    function is_wp_error(mixed $thing): bool
    {
        return $thing instanceof \WP_Error;
    }
}

if (! class_exists('WP_Error')) {
    class WP_Error
    {
        public function __construct(public readonly string $code = '', public readonly string $message = '')
        {
        }
    }
}

if (! function_exists('get_permalink')) {
    function get_permalink(int|object $post = 0): string|false
    {
        return 'https://example.com/page/' . (is_int($post) ? $post : 0);
    }
}

if (! function_exists('get_privacy_policy_url')) {
    function get_privacy_policy_url(): string
    {
        return 'https://example.com/privacy-policy';
    }
}

if (! function_exists('wc_price')) {
    function wc_price(float|string $price, array $args = []): string
    {
        $currency = $args['currency'] ?? 'PLN';
        return '<span class="woocommerce-Price-amount">' . number_format((float) $price, 2, ',', ' ') . '&nbsp;' . $currency . '</span>';
    }
}

if (! function_exists('get_woocommerce_currency')) {
    function get_woocommerce_currency(): string
    {
        return 'PLN';
    }
}

if (! function_exists('wc_get_product')) {
    function wc_get_product(int $productId): ?object
    {
        // Tests register products by ID in this global; anything else is unknown.
        return $GLOBALS['polski_test_products'][$productId] ?? null;
    }
}

if (! function_exists('wc_get_attribute_taxonomy_names')) {
    function wc_get_attribute_taxonomy_names(): array
    {
        return ['pa_color', 'pa_size', 'pa_brand'];
    }
}

if (! function_exists('wc_attribute_label')) {
    function wc_attribute_label(string $name, mixed $product = ''): string
    {
        return match ($name) {
            'pa_color' => 'Kolor',
            'pa_size' => 'Rozmiar',
            default => $name,
        };
    }
}

if (! function_exists('get_term_by')) {
    function get_term_by(string $field, string $value, string $taxonomy = ''): object|false
    {
        return false;
    }
}

if (! function_exists('wp_get_post_terms')) {
    /**
     * @return list<int>|object
     */
    function wp_get_post_terms(int $postId, string $taxonomy = 'post_tag', array $args = []): array|object
    {
        if (! isset($GLOBALS['polski_test_post_terms'][$postId][$taxonomy])) {
            return [];
        }
        return $GLOBALS['polski_test_post_terms'][$postId][$taxonomy];
    }
}

if (! function_exists('get_term_meta')) {
    function get_term_meta(int $termId, string $key = '', bool $single = false): mixed
    {
        $store = $GLOBALS['polski_test_term_meta'][$termId] ?? [];
        if ($key === '') {
            return $store;
        }
        return $store[$key] ?? ($single ? '' : []);
    }
}

if (! function_exists('sanitize_key')) {
    function sanitize_key(string $key): string
    {
        return strtolower(preg_replace('/[^a-z0-9_\-]/i', '', $key) ?? '');
    }
}

// Intentionally not stubbing current_time() here - WaitlistRepositoryTest defines
// its own namespaced shim that returns a fixed fixture string. Withdrawal tests
// don't exercise code paths that hit current_time().

// Intentionally not stubbing get_bloginfo() here - existing tests
// (LlmsTxtServiceTest) define their own namespaced shim guarded by function_exists().
// Tests that exercise code paths reaching get_bloginfo() either seed
// polski_general.company_name (so the ?? fallback short-circuits) or define
// their own get_bloginfo() shim.

if (! function_exists('nl2br')) {
    // PHP built-in; reference for stub-only contexts.
}

if (! class_exists('wpdb')) {
    /**
     * Test stub for the WordPress wpdb class. Combines:
     *  - a generic "no-op" surface used by the withdrawal tests, which only need
     *    a type-compatible instance to satisfy reflection-set typed properties,
     *  - an in-memory row store used by WaitlistRepositoryTest (and any future
     *    test that wants to record state across prepare/insert/update calls).
     *
     * Methods accept either the WordPress contract (string $query) or the
     * specialised test contract (array $prepared = [$sql, $args]). They detect
     * which form was passed and dispatch accordingly so both patterns coexist.
     */
    class wpdb
    {
        public string $prefix = 'wp_';
        public string $posts = 'wp_posts';
        public int $insert_id = 0;

        /** @var array<int, array<string, mixed>> */
        public array $rows = [];

        /**
         * @return string|array{0: string, 1: array<int, mixed>}
         */
        public function prepare(string|array $query, mixed ...$args): string|array
        {
            // Some tests pass an array tuple; mirror it back as-is.
            if (is_array($query)) {
                return $query;
            }
            // WP-style: return a packed tuple so consumers using the test
            // wpdb can introspect (sql, args). The first arg may itself be
            // an array; flatten one level.
            if (count($args) === 1 && is_array($args[0])) {
                return [$query, $args[0]];
            }
            return [$query, $args];
        }

        public function get_var(string|array $prepared, int $col = 0, int $row = 0): mixed
        {
            return null;
        }

        /**
         * @return list<\stdClass>
         */
        public function get_col(string|array $prepared, int $col = 0): array
        {
            return [];
        }

        /**
         * @return ?\stdClass
         */
        public function get_row(string|array $prepared, mixed $output = 0): ?\stdClass
        {
            if (! is_array($prepared)) {
                return null;
            }
            [, $args] = $prepared;
            if (! is_array($args) || count($args) < 3) {
                return null;
            }
            $productId = (int) ($args[1] ?? 0);
            $email = (string) ($args[2] ?? '');

            foreach ($this->rows as $row) {
                if ((int) ($row['product_id'] ?? 0) === $productId && (string) ($row['email'] ?? '') === $email) {
                    return (object) $row;
                }
            }
            return null;
        }

        /**
         * @return list<\stdClass>
         */
        public function get_results(string|array $prepared, mixed $output = 0): array
        {
            if (! is_array($prepared)) {
                return [];
            }
            [, $args] = $prepared;
            if (! is_array($args)) {
                return [];
            }
            $productId = (int) ($args[1] ?? 0);
            $results = [];
            foreach ($this->rows as $row) {
                if ((int) ($row['product_id'] ?? 0) === $productId && (int) ($row['notified'] ?? 0) === 0) {
                    $results[] = (object) $row;
                }
            }
            return $results;
        }

        /**
         * @param array<string, mixed> $data
         * @param array<int, string>|null $format
         */
        public function insert(string $table, array $data, ?array $format = null): bool
        {
            $this->insert_id++;
            $data['id'] = $this->insert_id;
            $this->rows[] = $data;
            return true;
        }

        /**
         * @param array<string, mixed> $data
         * @param array<string, mixed> $where
         * @param array<int, string>|null $format
         * @param array<int, string>|null $whereFormat
         */
        public function update(string $table, array $data, array $where, ?array $format = null, ?array $whereFormat = null): bool
        {
            foreach ($this->rows as &$row) {
                if ((int) ($row['id'] ?? 0) === (int) ($where['id'] ?? 0)) {
                    $row = array_merge($row, $data);
                    return true;
                }
            }
            unset($row);
            return false;
        }
    }
}

// Minimal WooCommerce class stubs so type-hinted code paths (instanceof checks,
// constructor signatures) succeed in pure-PHP unit tests. They expose no behaviour;
// real WC behaviour is exercised through subclasses defined inline in tests.

if (! class_exists('WC_Product')) {
    class WC_Product
    {
        public function get_id(): int
        {
            return 0;
        }
        public function get_parent_id(): int
        {
            return 0;
        }
        public function get_meta(string $key, bool $single = true): mixed
        {
            return '';
        }
        public function is_type(string|array $type): bool
        {
            return false;
        }
        public function get_name(): string
        {
            return '';
        }
        public function get_sku(): string
        {
            return '';
        }
        public function is_downloadable(): bool
        {
            return false;
        }
        public function is_virtual(): bool
        {
            return false;
        }
        public function get_files(): array
        {
            return [];
        }
        public function get_price(): string
        {
            return '0';
        }
    }
}

if (! class_exists('WC_Product_Variable')) {
    // Tests subclass these with the methods they need.
    class WC_Product_Variable extends WC_Product
    {
    }
}

if (! class_exists('WC_Product_Variation')) {
    class WC_Product_Variation extends WC_Product
    {
    }
}

if (! class_exists('WC_Order_Item_Product')) {
    class WC_Order_Item_Product
    {
        public function get_product(): ?WC_Product
        {
            return null;
        }
        public function get_quantity(): int
        {
            return 0;
        }
        public function get_total(): string
        {
            return '0';
        }
        public function get_total_tax(): string
        {
            return '0';
        }
        public function get_name(): string
        {
            return '';
        }
        public function get_variation_id(): int
        {
            return 0;
        }
        public function get_product_id(): int
        {
            return 0;
        }
        public function get_meta(string $key, bool $single = true): mixed
        {
            return '';
        }
    }
}

if (! class_exists('WC_Order')) {
    class WC_Order
    {
        public function get_id(): int
        {
            return 0;
        }
        public function get_refunds(): array
        {
            return [];
        }
        public function get_items(string $type = 'line_item'): array
        {
            return [];
        }
        public function get_currency(): string
        {
            return 'PLN';
        }
        public function get_status(): string
        {
            return 'pending';
        }
        public function get_total(): string
        {
            return '0';
        }
        public function get_customer_id(): int
        {
            return 0;
        }
        public function get_billing_email(): string
        {
            return '';
        }
        public function get_billing_first_name(): string
        {
            return '';
        }
        public function get_billing_last_name(): string
        {
            return '';
        }
        public function get_order_number(): string
        {
            return '0';
        }
        public function get_billing_phone(): string
        {
            return '';
        }
        public function get_edit_order_url(): string
        {
            return '';
        }
        public function get_date_created(): ?object
        {
            return null;
        }
        public function get_date_completed(): ?object
        {
            return null;
        }
        public function get_meta(string $key, bool $single = true): mixed
        {
            return '';
        }
        public function update_meta_data(string $key, mixed $value): void
        {
        }
        public function save(): int
        {
            return 0;
        }
        public function update_status(string $status, string $note = '', bool $manual = false): bool
        {
            return true;
        }
        public function add_order_note(string $note, int $isCustomerNote = 0, bool $addedByUser = false): int
        {
            return 0;
        }
    }
}

if (! class_exists('WC_DateTime')) {
    class WC_DateTime extends \DateTime
    {
        public function date_i18n(string $format = 'Y-m-d'): string
        {
            return $this->format($format);
        }
    }
}

if (! class_exists('WC_Email')) {
    class WC_Email
    {
        public string $id = '';
        public bool $customer_email = false;
        public string $title = '';
        public string $description = '';
        public string $template_base = '';
        public string $template_html = '';
        public string $template_plain = '';
        public array $placeholders = [];
        public mixed $object = null;
        public string $recipient = '';

        public function __construct()
        {
        }

        public function is_enabled(): bool
        {
            return true;
        }

        public function get_recipient(): string
        {
            return $this->recipient;
        }

        public function get_option(string $key, mixed $empty_value = null): mixed
        {
            return $empty_value;
        }

        public function get_heading(): string
        {
            return method_exists($this, 'get_default_heading') ? $this->get_default_heading() : '';
        }

        public function get_subject(): string
        {
            return method_exists($this, 'get_default_subject') ? $this->get_default_subject() : '';
        }

        public function get_content(): string
        {
            return method_exists($this, 'get_content_html') ? $this->get_content_html() : '';
        }

        public function get_additional_content(): string
        {
            return method_exists($this, 'get_default_additional_content') ? $this->get_default_additional_content() : '';
        }

        public function get_headers(): string
        {
            return '';
        }

        public function get_attachments(): array
        {
            return [];
        }

        public function send(string $to, string $subject, string $message, string $headers, array $attachments): bool
        {
            return true;
        }
    }
}

if (! function_exists('wc_get_template_html')) {
    function wc_get_template_html(string $template_name, array $args = [], string $template_path = '', string $default_path = ''): string
    {
        $path = ($default_path !== '' ? rtrim($default_path, '/') . '/' : \Polski\PLUGIN_DIR . '/templates/') . $template_name;
        if (! file_exists($path)) {
            return '';
        }
        extract($args);
        ob_start();
        include $path;
        return ob_get_clean() ?: '';
    }
}

if (! defined('YEAR_IN_SECONDS')) {
    define('YEAR_IN_SECONDS', 365 * 24 * 60 * 60);
}

if (! function_exists('remove_accents')) {
    function remove_accents(string $text): string
    {
        return strtr($text, ['ą' => 'a', 'ć' => 'c', 'ę' => 'e', 'ł' => 'l', 'ń' => 'n', 'ó' => 'o', 'ś' => 's', 'ź' => 'z', 'ż' => 'z', 'Ś' => 'S', 'Ł' => 'L', 'Ż' => 'Z']);
    }
}

if (! function_exists('sanitize_title')) {
    function sanitize_title(string $title): string
    {
        return trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower(remove_accents($title))), '-');
    }
}

if (! function_exists('is_front_page')) {
    function is_front_page(): bool
    {
        return (bool) ($GLOBALS['polski_test_front_page'] ?? false);
    }
}

if (! function_exists('get_theme_mod')) {
    function get_theme_mod(string $name, mixed $default = false): mixed
    {
        return $default;
    }
}

if (! function_exists('get_site_icon_url')) {
    function get_site_icon_url(int $size = 512, string $url = ''): string
    {
        return $url;
    }
}

if (! function_exists('wc_get_price_decimals')) {
    function wc_get_price_decimals(): int
    {
        return 2;
    }
}

if (! function_exists('wc_format_decimal')) {
    function wc_format_decimal(float|string $number, int|bool $dp = false): string
    {
        return is_int($dp) ? number_format((float) $number, $dp, '.', '') : (string) $number;
    }
}

if (! function_exists('wc_get_price_to_display')) {
    /** @param array<string, mixed> $args */
    function wc_get_price_to_display(object $product, array $args = []): float
    {
        return (float) ($args['price'] ?? $product->get_price());
    }
}

if (! function_exists('wp_get_attachment_url')) {
    function wp_get_attachment_url(int $attachmentId = 0): string|false
    {
        return $attachmentId > 0 ? 'https://example.test/img-' . $attachmentId . '.jpg' : false;
    }
}

if (! function_exists('wp_date')) {
    function wp_date(string $format, int $timestamp = 0, ?\DateTimeZone $timezone = null): string
    {
        $dt = new \DateTimeImmutable('@' . $timestamp);
        if ($timezone !== null) {
            $dt = $dt->setTimezone($timezone);
        }
        return $dt->format($format);
    }
}



if (! function_exists('is_admin')) {
    function is_admin(): bool
    {
        return false;
    }
}

if (! function_exists('wp_remote_get')) {
    /**
     * Test doubles for the HTTP layer. Each call shifts the next canned answer
     * off $GLOBALS['polski_http_queue'] and records that it happened, which is
     * how SafeHttpTest can tell one attempt from two.
     *
     * @param array<string, mixed> $args
     * @return array<string, mixed>|WP_Error
     */
    function wp_remote_get(string $url, array $args = []): array|WP_Error
    {
        $GLOBALS['polski_http_calls'][] = ['GET', $url, $args];

        return array_shift($GLOBALS['polski_http_queue']) ?? ['response' => ['code' => 200], 'body' => ''];
    }

    /**
     * @param array<string, mixed> $args
     * @return array<string, mixed>|WP_Error
     */
    function wp_remote_post(string $url, array $args = []): array|WP_Error
    {
        $GLOBALS['polski_http_calls'][] = ['POST', $url, $args];

        return array_shift($GLOBALS['polski_http_queue']) ?? ['response' => ['code' => 200], 'body' => ''];
    }

    /**
     * @param array<string, mixed>|WP_Error $response
     */
    function wp_remote_retrieve_response_code(array|WP_Error $response): int
    {
        return is_array($response) ? (int) ($response['response']['code'] ?? 0) : 0;
    }

    /**
     * @param array<string, mixed>|WP_Error $response
     */
    function wp_remote_retrieve_body(array|WP_Error $response): string
    {
        return is_array($response) ? (string) ($response['body'] ?? '') : '';
    }
}
