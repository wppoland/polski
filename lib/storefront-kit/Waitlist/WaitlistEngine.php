<?php

declare(strict_types=1);

namespace Polski\Vendor\StorefrontKit\Waitlist;

defined('ABSPATH') || exit;

use Polski\Vendor\StorefrontKit\Support\Formatter;

final class WaitlistEngine
{
    /**
     * @param \Closure(): bool $isEnabled
     * @param \Closure(): array<string, mixed> $settings
     * @param \Closure(string, array<string, mixed>): void $renderTemplate
     * @param array<string, string> $defaultMessages
     */
    public function __construct(
        private readonly WaitlistRepository $repository,
        private readonly string $ajaxAction,
        private readonly string $nonceAction,
        private readonly string $scriptObjectName,
        private readonly string $assetHandle,
        private readonly string $styleUrl,
        private readonly string $scriptUrl,
        private readonly string $version,
        private readonly string $templateName,
        private readonly array $defaultMessages,
        private readonly \Closure $isEnabled,
        private readonly \Closure $settings,
        private readonly \Closure $renderTemplate,
    ) {
    }

    public function registerHooks(): void
    {
        add_action('woocommerce_single_product_summary', [$this, 'renderForm'], 32);
        add_action('wp_ajax_' . $this->ajaxAction, [$this, 'handleSubscribe']);
        add_action('wp_ajax_nopriv_' . $this->ajaxAction, [$this, 'handleSubscribe']);
        add_action('woocommerce_product_set_stock_status', [$this, 'notifySubscribers'], 10, 3);
        add_action('wp_enqueue_scripts', [$this, 'enqueueAssets']);
    }

    public function enqueueAssets(): void
    {
        if (! $this->isEnabled() || ! is_product()) {
            return;
        }

        wp_enqueue_style($this->assetHandle, $this->styleUrl, [], $this->version);
        wp_enqueue_script($this->assetHandle, $this->scriptUrl, [], $this->version, [
            'in_footer' => true,
            'strategy' => 'defer',
        ]);

        wp_localize_script($this->assetHandle, $this->scriptObjectName, [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'action' => $this->ajaxAction,
            'nonce' => wp_create_nonce($this->nonceAction),
            'errorText' => $this->defaultMessage('generic_error'),
        ]);
    }

    public function renderForm(): void
    {
        global $product;

        if (! $product instanceof \WC_Product || ! $this->shouldRenderForProduct($product)) {
            return;
        }

        ($this->renderTemplate)($this->templateName, [
            'product' => $product,
            'settings' => $this->getSettings(),
            'email' => is_user_logged_in() ? wp_get_current_user()->user_email : '',
        ]);
    }

    public function handleSubscribe(): void
    {
        check_ajax_referer($this->nonceAction, 'nonce');

        $productId = isset($_POST['product_id']) ? absint(wp_unslash($_POST['product_id'])) : 0;
        $email = isset($_POST['email']) ? sanitize_email((string) wp_unslash($_POST['email'])) : '';
        $privacy = isset($_POST['privacy']) ? sanitize_text_field((string) wp_unslash($_POST['privacy'])) : '';
        $product = wc_get_product($productId);

        if (! $product instanceof \WC_Product) {
            wp_send_json_error(['message' => (string) ($this->getSettings()['product_not_found_text'] ?? $this->defaultMessage('product_not_found'))], 404);
        }

        if (! $this->shouldRenderForProduct($product)) {
            wp_send_json_error(['message' => (string) ($this->getSettings()['disabled_text'] ?? $this->defaultMessage('disabled'))], 400);
        }

        if ($email === '' || ! is_email($email)) {
            wp_send_json_error(['message' => (string) ($this->getSettings()['invalid_email_text'] ?? $this->defaultMessage('invalid_email'))], 422);
        }

        if ($privacy !== '1') {
            wp_send_json_error(['message' => (string) ($this->getSettings()['privacy_error_text'] ?? $this->defaultMessage('privacy_error'))], 422);
        }

        if (! ($this->getSettings()['allow_guests'] ?? true) && ! is_user_logged_in()) {
            wp_send_json_error(['message' => (string) ($this->getSettings()['login_required_text'] ?? $this->defaultMessage('login_required'))], 403);
        }

        // Signups over the cap get the same success reply with nothing stored,
        // so the cap cannot be used to tell which addresses are already listed.
        if (! $this->signupThrottled($email)) {
            $this->repository->subscribe($productId, $email, get_current_user_id() ?: null);
        }

        wp_send_json_success([
            'message' => (string) ($this->getSettings()['success_text'] ?? $this->defaultMessage('success')),
        ]);
    }

    public function notifySubscribers(int $productId, string $stockStatus, \WC_Product $product): void
    {
        if (! $this->isEnabled() || $stockStatus !== 'instock') {
            return;
        }

        $targetProductIds = [$productId];
        $parentId = $product->get_parent_id();

        if ($parentId > 0 && ! in_array($parentId, $targetProductIds, true)) {
            $targetProductIds[] = $parentId;
        }

        $processedSubscriptions = [];

        foreach ($targetProductIds as $targetProductId) {
            foreach ($this->repository->findPendingByProduct($targetProductId) as $subscription) {
                if (isset($processedSubscriptions[$subscription->id])) {
                    continue;
                }

                $processedSubscriptions[$subscription->id] = true;

                $subject = Formatter::interpolate(
                    (string) ($this->getSettings()['notify_subject'] ?? $this->defaultMessage('notify_subject')),
                    ['product_name' => $product->get_name()],
                );

                $message = sprintf(
                    "%s\n\n%s\n%s",
                    str_replace('{product_name}', $product->get_name(), (string) ($this->getSettings()['notify_intro_text'] ?? $this->defaultMessage('notify_intro'))),
                    get_permalink($targetProductId),
                    (string) ($this->getSettings()['notify_outro_text'] ?? $this->defaultMessage('notify_outro')),
                );

                if (wp_mail($subscription->email, $subject, $message)) {
                    $this->repository->markNotified($subscription->id);
                }
            }
        }
    }

    private function shouldRenderForProduct(\WC_Product $product): bool
    {
        if (! $this->isEnabled() || ! ($this->getSettings()['show_on_single'] ?? true)) {
            return false;
        }

        return ! $product->is_in_stock() || $product->get_stock_status() === 'onbackorder';
    }

    private function isEnabled(): bool
    {
        return (bool) ($this->isEnabled)();
    }

    /**
     * @return array<string, mixed>
     */
    private function getSettings(): array
    {
        $settings = ($this->settings)();

        return is_array($settings) ? $settings : [];
    }

    private function defaultMessage(string $key): string
    {
        return $this->defaultMessages[$key] ?? '';
    }

    /**
     * Counts a signup against a per-IP cap (10 an hour, IPv6 grouped by /64)
     * and a per-address cap (5 a day). True once either cap is reached.
     * Shop managers are exempt. A customer signing up their own account address
     * gets a per-account cap (30 a day) instead, because WordPress does not
     * verify that address and anyone can usually register an account.
     */
    private function signupThrottled(string $email): bool
    {
        if (current_user_can('manage_woocommerce')) {
            return false;
        }

        if (is_user_logged_in() && strcasecmp($email, (string) wp_get_current_user()->user_email) === 0) {
            $caps = [$this->ajaxAction . '_u_' . get_current_user_id() => [30, DAY_IN_SECONDS]];
        } else {
            $ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash((string) $_SERVER['REMOTE_ADDR'])) : '';
            $packed = $ip !== '' ? @inet_pton($ip) : false;
            if (is_string($packed) && strlen($packed) === 16) {
                $ip = bin2hex(substr($packed, 0, 8));
            }
            $caps = [
                $this->ajaxAction . '_ip_' . md5($ip) => [10, HOUR_IN_SECONDS],
                $this->ajaxAction . '_em_' . md5(strtolower($email)) => [5, DAY_IN_SECONDS],
            ];
        }

        $throttled = false;
        foreach ($caps as $key => [$limit, $ttl]) {
            $count = (int) get_transient($key);
            if ($count >= $limit) {
                $throttled = true;
                continue;
            }
            set_transient($key, $count + 1, $ttl);
        }

        return $throttled;
    }
}
