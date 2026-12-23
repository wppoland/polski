<?php

declare(strict_types=1);
namespace Polski\Service;

defined('ABSPATH') || exit;

use Polski\Admin\ModulesPage;
use Polski\Contract\HasHooks;
use Polski\Enum\ConsentCategory;
use Polski\Util\SettingsCacheable;

use const Polski\PLUGIN_DIR;
use const Polski\PLUGIN_FILE;
use const Polski\VERSION;

/**
 * Consent Manager: a native cookie-consent banner with consent categories,
 * Google Consent Mode v2 signalling, and a contract for gating scripts/iframes
 * until the visitor grants the matching category.
 *
 * Flow on the front end:
 *  - At wp_head priority 0 (before DataLayerService at priority 1) the default
 *    Consent Mode state is printed with everything denied except necessary,
 *    then immediately updated from the stored `polski_consent` cookie if one
 *    exists. This guarantees gtag/GTM see the right state from their first call.
 *  - The banner is rendered in the footer. When the visitor chooses, a small
 *    inline script writes the cookie, calls `gtag('consent','update', ...)`,
 *    fires a `polskiConsentChange` window event so gated tags can react, and
 *    POSTs the decision to the REST recorder.
 *
 * These are tools that help store owners collect and honour consent choices;
 * they do not by themselves guarantee any particular legal outcome.
 */
final class ConsentManagerService implements HasHooks
{
    /** Iframe attributes carried over when a blocked embed is restored. */
    private const EMBED_ATTRS = ['width', 'height', 'title', 'allow', 'allowfullscreen', 'frameborder', 'referrerpolicy'];

    use SettingsCacheable;

    public const OPTION = 'polski_consent_manager';
    public const COOKIE = 'polski_consent';
    public const EVENT = 'polskiConsentChange';

    /**
     * window/cookie keys for the optional categories. `necessary` is implicit.
     */
    private const CONSENT_MODE_MAP = [
        'analytics' => ['analytics_storage'],
        'marketing' => ['ad_storage', 'ad_user_data', 'ad_personalization'],
        'preferences' => ['functionality_storage', 'personalization_storage'],
    ];

    public function registerHooks(): void
    {
        if (! ModulesPage::isModuleEnabled('consent_manager')) {
            return;
        }

        // Content Mode must initialise before DataLayerService (wp_head @1).
        add_action('wp_head', [$this, 'printConsentMode'], 0);

        // Content Blocker: block third-party embeds (YouTube, Vimeo, Google Maps, OpenStreetMap, SoundCloud) until consent.
        add_filter('the_content', [$this, 'filterContentEmbeds'], 20);
        add_filter('woocommerce_short_description', [$this, 'filterContentEmbeds'], 20);

        // Pasted code per category (Cookie Notice-style script blocking), gated in the head.
        add_action('wp_head', [$this, 'printCategoryScripts'], 20);
        $settings = $this->getSettings();
        if ($settings['block_known_trackers'] ?? true) {
            add_filter('script_loader_tag', [$this, 'gateKnownTracker'], 20, 3);
        }

        // Banner script + styles, and the markup in the footer.
        add_action('wp_enqueue_scripts', [$this, 'enqueueAssets']);
        add_action('wp_footer', [$this, 'renderBanner'], 20);
    }


    /**
     * Enabled optional categories, in display order. `necessary` is always on.
     *
     * @return list<string>
     */
    public function enabledCategories(): array
    {
        $settings = $this->getSettings();

        $list = [];
        foreach (ConsentCategory::optional() as $category) {
            if (! empty($settings['category_' . $category->value])) {
                $list[] = $category->value;
            }
        }

        return $list;
    }

    // ── Google Consent Mode v2 ───────────────────────────────────────────

    /**
     * Print the Consent Mode default (all denied except necessary) and then an
     * immediate update from the stored cookie. Runs before any gtag/GTM code.
     */
    public function printConsentMode(): void
    {
        if (empty($this->getSettings()['google_consent_mode'])) {
            return;
        }

        $denied = [
            'ad_storage' => 'denied',
            'ad_user_data' => 'denied',
            'ad_personalization' => 'denied',
            'analytics_storage' => 'denied',
            'functionality_storage' => 'denied',
            'personalization_storage' => 'denied',
            'security_storage' => 'granted',
            'wait_for_update' => 500,
        ];

        $script = 'window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}'
            . 'gtag("consent","default",' . wp_json_encode($denied) . ');';

        $granted = $this->consentModeFromCookie();
        if ($granted !== null) {
            $script .= 'gtag("consent","update",' . wp_json_encode($granted) . ');';
        }

        wp_print_inline_script_tag($script, ['id' => 'polski-consent-mode']);
    }

    /**
     * Build a Consent Mode update payload from the stored cookie, or null when
     * the visitor has not decided yet.
     *
     * @return array<string, string>|null
     */
    private function consentModeFromCookie(): ?array
    {
        $granted = $this->grantedCategories();
        if ($granted === null) {
            return null;
        }

        $payload = [];
        foreach (self::CONSENT_MODE_MAP as $category => $signals) {
            $state = in_array($category, $granted, true) ? 'granted' : 'denied';
            foreach ($signals as $signal) {
                $payload[$signal] = $state;
            }
        }

        return $payload;
    }

    /**
     * Categories granted in the visitor's cookie. `necessary` is always present.
     * Returns null when no valid cookie is set (visitor has not decided).
     *
     * @return list<string>|null
     */
    public function grantedCategories(): ?array
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only cookie, not a state change.
        $raw = isset($_COOKIE[self::COOKIE]) ? sanitize_text_field((string) wp_unslash($_COOKIE[self::COOKIE])) : '';
        if ($raw === '') {
            return null;
        }

        $decoded = json_decode($raw, true);
        if (! is_array($decoded) || ! isset($decoded['categories']) || ! is_array($decoded['categories'])) {
            return null;
        }

        $granted = [ConsentCategory::Necessary->value];
        foreach (ConsentCategory::optional() as $category) {
            if (in_array($category->value, $decoded['categories'], true)) {
                $granted[] = $category->value;
            }
        }

        return array_values(array_unique($granted));
    }

    /**
     * Whether a given category is currently granted by the visitor's cookie.
     * `necessary` is always granted.
     */
    public function isGranted(string $category): bool
    {
        if ($category === ConsentCategory::Necessary->value) {
            return true;
        }

        $granted = $this->grantedCategories();

        return $granted !== null && in_array($category, $granted, true);
    }

    // ── Consent-gating contract ──────────────────────────────────────────

    /**
     * Render a script that only runs after the visitor grants `$category`.
     *
     * Other modules opt in by emitting their inline JS through this helper. The
     * markup is `<script type="text/plain" data-polski-consent="CATEGORY">` so
     * the browser never executes it on load; the front-end controller rewrites
     * it to an executable script once the category is granted (immediately if
     * the cookie already allows it, otherwise on the `polskiConsentChange`
     * event).
     *
     * @return string Safe HTML to echo.
     */
    public static function gateScript(string $category, string $inlineJs): string
    {
        // Escape any literal closing tag so a snippet cannot break out of the
        // gated (text/plain) wrapper and execute before consent.
        return sprintf(
            '<script type="text/plain" data-polski-consent="%s">%s</script>',
            esc_attr($category),
            str_replace('</script>', '<\/script>', $inlineJs),
        );
    }

    /**
     * Wrap an external src in a consent-gated script tag.
     *
     * @return string Safe HTML to echo.
     */
    public static function gateSrc(string $category, string $src): string
    {
        return sprintf(
            // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript -- inert type="text/plain" consent placeholder, activated by the consent-manager JS only after opt-in; cannot be enqueued.
            '<script type="text/plain" data-polski-consent="%s" data-src="%s"></script>',
            esc_attr($category),
            esc_url($src),
        );
    }

    /**
     * Script hosts of common trackers and the category they wait for. Google's
     * hosts are only gated without Consent Mode, which is built to load them
     * early and send consent signals instead.
     */
    private const KNOWN_TRACKERS = [
        'connect.facebook.net' => 'marketing',
        'analytics.tiktok.com' => 'marketing',
        'snap.licdn.com' => 'marketing',
        's.pinimg.com' => 'marketing',
        'googleadservices.com' => 'marketing',
        'googlesyndication.com' => 'marketing',
        'doubleclick.net' => 'marketing',
        'static.hotjar.com' => 'analytics',
        'clarity.ms' => 'analytics',
    ];

    private const GOOGLE_TRACKERS = [
        'googletagmanager.com' => 'analytics',
        'google-analytics.com' => 'analytics',
    ];

    /** Prints the code pasted for each enabled category, gated until that category is granted. */
    public function printCategoryScripts(): void
    {
        $settings = $this->getSettings();
        // Category => setting key, spelled out so the keys can be found where they are read.
        $keys = ['analytics' => 'scripts_analytics', 'marketing' => 'scripts_marketing', 'preferences' => 'scripts_preferences'];
        foreach ($this->enabledCategories() as $category) {
            $code = isset($keys[$category]) ? (string) ($settings[$keys[$category]] ?? '') : '';
            if ($code !== '') {
                echo self::gateCode($category, $code); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- gateScript/gateSrc escape; the code itself is admin (unfiltered_html) input.
            }
        }
    }

    /**
     * Each <script> of pasted code as a consent-gated tag: src scripts keep only
     * their URL, inline scripts their body. Anything outside <script> is dropped,
     * since a <noscript> pixel would track before consent.
     */
    public static function gateCode(string $category, string $code): string
    {
        $out = '';
        if (preg_match_all('#<script\b([^>]*)>(.*?)</script>#is', $code, $scripts, PREG_SET_ORDER)) {
            foreach ($scripts as $script) {
                if (preg_match('#\bsrc\s*=\s*["\']([^"\']+)["\']#i', $script[1], $src)) {
                    $out .= self::gateSrc($category, html_entity_decode($src[1])) . "\n";
                } elseif (trim($script[2]) !== '') {
                    $out .= self::gateScript($category, $script[2]) . "\n";
                }
            }
        }

        return $out;
    }

    /**
     * Category Google's own tags (gtag.js, GTM) must wait for, or null when they may load at once:
     * no banner, or Consent Mode is on and signals the choice to Google instead. Same rule as
     * gateKnownTracker(), for tags printed directly rather than enqueued.
     */
    public function googleTagCategory(): ?string
    {
        if (! ModulesPage::isModuleEnabled('consent_manager') || ! empty($this->getSettings()['google_consent_mode'])) {
            return null;
        }

        return in_array('analytics', $this->enabledCategories(), true) ? 'analytics' : null;
    }

    /** script_loader_tag: an enqueued script from a known tracker host waits for its category. */
    public function gateKnownTracker(string $tag, string $handle, string $src): string
    {
        $host = (string) wp_parse_url($src, PHP_URL_HOST);
        if ($host === '' || str_contains($tag, 'data-polski-consent')) {
            return $tag;
        }
        $settings = $this->getSettings();
        $map = self::KNOWN_TRACKERS + (empty($settings['google_consent_mode']) ? self::GOOGLE_TRACKERS : []);
        foreach ($map as $tracker => $category) {
            if (($host === $tracker || str_ends_with($host, '.' . $tracker)) && in_array($category, $this->enabledCategories(), true)) {
                return self::gateSrc($category, $src);
            }
        }

        return $tag;
    }

    // ── Content Blocker (third-party embeds) ─────────────────────────────

    /**
     * Map of known third-party embed hosts to provider names.
     */
    private const KNOWN_EMBED_PROVIDERS = [
        'youtube.com' => 'YouTube',
        'youtube-nocookie.com' => 'YouTube',
        'youtu.be' => 'YouTube',
        'vimeo.com' => 'Vimeo',
        'google.com/maps' => 'Google Maps',
        'www.google.com/maps' => 'Google Maps',
        'maps.google.com' => 'Google Maps',
        'openstreetmap.org' => 'OpenStreetMap',
        'soundcloud.com' => 'SoundCloud',
    ];

    /**
     * Borlabs-style Content Blocker: intercept external media iframes in content
     * and replace them with an opt-in card before marketing consent is given.
     */
    public function filterContentEmbeds(string $content): string
    {
        if (is_admin() || ! (bool) ($this->getSettings()['block_embeds'] ?? true)) {
            return $content;
        }

        if (! str_contains($content, '<iframe')) {
            return $content;
        }

        return (string) preg_replace_callback(
            '/<iframe\s+([^>]*?)src=["\']([^"\']+)["\']([^>]*?)>(?:\s*<\/iframe>)?/is',
            [$this, 'replaceEmbedWithBlocker'],
            $content,
        );
    }

    /**
     * @param array<int, string> $matches
     */
    public function replaceEmbedWithBlocker(array $matches): string
    {
        $attrsBefore = (string) ($matches[1] ?? '');
        $src = (string) ($matches[2] ?? '');
        $attrsAfter = (string) ($matches[3] ?? '');

        $provider = $this->detectEmbedProvider($src);
        if ($provider === null) {
            return $matches[0];
        }

        $attrs = $this->parseIframeAttrs($attrsBefore . ' ' . $attrsAfter);
        $encodedAttrs = esc_attr((string) wp_json_encode($attrs));
        $encodedSrc = esc_url($src);

        $title = sprintf(
            /* translators: %s: embed provider name, e.g. YouTube */
            __('Content blocked (%s)', 'polski'),
            $provider,
        );
        $text = sprintf(
            /* translators: %s: embed provider name */
            __('To view this %s content, please accept marketing cookies or unlock it once below.', 'polski'),
            $provider,
        );
        $unblockOnce = __('Load once', 'polski');
        $unblockAlways = __('Always allow', 'polski');

        return sprintf(
            '<div class="polski-content-blocker" data-polski-blocker="marketing" data-polski-src="%s" data-polski-attrs="%s" role="region" aria-label="%s">' .
                '<div class="polski-content-blocker__inner">' .
                    '<p class="polski-content-blocker__title"><strong>%s</strong></p>' .
                    '<p class="polski-content-blocker__text">%s</p>' .
                    '<div class="polski-content-blocker__actions">' .
                        '<button type="button" class="polski-content-blocker__btn" data-polski-unblock="once">%s</button>' .
                        '<button type="button" class="polski-content-blocker__btn polski-content-blocker__btn--allow" data-polski-unblock="always">%s</button>' .
                    '</div>' .
                '</div>' .
            '</div>',
            $encodedSrc,
            $encodedAttrs,
            esc_attr($title),
            esc_html($title),
            esc_html($text),
            esc_html($unblockOnce),
            esc_html($unblockAlways),
        );
    }

    public function detectEmbedProvider(string $src): ?string
    {
        $host = strtolower((string) wp_parse_url($src, PHP_URL_HOST));
        $path = (string) wp_parse_url($src, PHP_URL_PATH);
        foreach (self::KNOWN_EMBED_PROVIDERS as $known => $name) {
            [$knownHost, $knownPath] = array_pad(explode('/', $known, 2), 2, '');
            // A path entry names one exact host: *.google.com also serves Sites and Forms, which authors control.
            $hostMatches = $host === $knownHost || ($knownPath === '' && str_ends_with($host, '.' . $knownHost));
            if ($hostMatches && ($knownPath === '' || str_starts_with($path, '/' . $knownPath))) {
                return $name;
            }
        }

        return null;
    }

    /**
     * @return array<string, string>
     */
    public function parseIframeAttrs(string $attrString): array
    {
        $attrs = [];
        if (preg_match_all('/([a-zA-Z0-9_-]+)(?:=["\']([^"\']*)["\'])?/i', $attrString, $m, PREG_SET_ORDER)) {
            foreach ($m as $item) {
                $name = strtolower($item[1]);
                // Only what an embed needs: event handlers or srcdoc would run script on unblock.
                if (! in_array($name, self::EMBED_ATTRS, true)) {
                    continue;
                }
                $attrs[$name] = $item[2] ?? '';
            }
        }

        return $attrs;
    }

    // ── Banner ───────────────────────────────────────────────────────────

    /**
     * Stable hash of the current banner wording, so each stored decision is tied
     * to the exact text the visitor saw.
     */
    public function consentVersion(): string
    {
        $settings = $this->getSettings();

        $material = wp_json_encode([
            $settings['heading'] ?? '',
            $settings['banner_text'] ?? '',
            $this->enabledCategories(),
        ]);

        return substr(md5((string) $material), 0, 16);
    }

    /**
     * Runtime config consumed by the front-end controller (window.polskiConsent).
     *
     * @return array<string, mixed>
     */
    private function bannerConfig(): array
    {
        $settings = $this->getSettings();

        return [
            'cookie' => self::COOKIE,
            'event' => self::EVENT,
            'version' => $this->consentVersion(),
            'categories' => $this->enabledCategories(),
            'consentMode' => ! empty($settings['google_consent_mode']),
            'consentModeMap' => self::CONSENT_MODE_MAP,
            'restUrl' => esc_url_raw(rest_url('polski/v1/consent')),
            'nonce' => wp_create_nonce('wp_rest'),
            'embedHosts' => array_keys(self::KNOWN_EMBED_PROVIDERS),
        ];
    }

    /**
     * Enqueue the banner bundle + styles early on the storefront and localise
     * the runtime config, REST URL, and nonce. Reads the built asset.php for the
     * script dependencies and version when present.
     */
    public function enqueueAssets(): void
    {
        if (is_admin()) {
            return;
        }

        $deps = [];
        $version = VERSION;

        $assetFile = PLUGIN_DIR . '/build/frontend-consent.asset.php';
        if (is_readable($assetFile)) {
            /** @var array{dependencies?: list<string>, version?: string} $asset */
            $asset = require $assetFile;
            $deps = is_array($asset['dependencies'] ?? null) ? $asset['dependencies'] : [];
            $version = isset($asset['version']) ? (string) $asset['version'] : VERSION;
        }

        wp_enqueue_style(
            'polski-consent-banner',
            plugins_url('assets/css/consent-banner.css', PLUGIN_FILE),
            [],
            VERSION,
        );

        wp_enqueue_script(
            'polski-consent-banner',
            plugins_url('build/frontend-consent.js', PLUGIN_FILE),
            $deps,
            $version,
            true,
        );

        wp_localize_script('polski-consent-banner', 'polskiConsent', $this->bannerConfig());

        // Withdrawing consent has to be as easy as giving it (GDPR Art. 7(3)).
        // Once a choice is stored, the "Cookie settings" button (or any element
        // with data-polski-consent-open) reopens the banner with the choice ticked.
        // Also unblocks third-party embeds (Borlabs-style) on demand or upon consent.
        wp_add_inline_script('polski-consent-banner', <<<'JS'
(function () {
    var cfg = window.polskiConsent || {};

    var embedAttrs = ['width', 'height', 'title', 'allow', 'allowfullscreen', 'frameborder', 'referrerpolicy'];
    var embedHosts = cfg.embedHosts || [];

    function isKnownEmbed(src) {
        var u;
        try { u = new URL(src); } catch (err) { return false; }
        var h = u.hostname.toLowerCase();
        for (var j = 0; j < embedHosts.length; j++) {
            // Same rule as detectEmbedProvider(): an entry with a path matches its exact host only.
            var cut = embedHosts[j].indexOf('/');
            var kh = cut === -1 ? embedHosts[j] : embedHosts[j].slice(0, cut);
            if (cut === -1 ? (h === kh || h.slice(-(kh.length + 1)) === '.' + kh) : (h === kh && u.pathname.indexOf(embedHosts[j].slice(cut)) === 0)) { return true; }
        }
        return false;
    }

    function unblockEmbeds(granted, single) {
        var targets = single ? [single] : document.querySelectorAll('.polski-content-blocker');
        for (var i = 0; i < targets.length; i++) {
            var b = targets[i];
            var req = b.getAttribute('data-polski-blocker') || 'marketing';
            if (!single && req !== 'necessary' && granted.indexOf(req) === -1) {
                continue;
            }
            var src = b.getAttribute('data-polski-src');
            // The blocker markup can be written by any post author (class and data-* pass kses), so trust nothing in it.
            if (!src || !/^https?:\/\//i.test(src) || !isKnownEmbed(src)) { continue; }
            var iframe = document.createElement('iframe');
            iframe.src = src;
            var rawAttrs = b.getAttribute('data-polski-attrs');
            if (rawAttrs) {
                try {
                    var attrs = JSON.parse(rawAttrs);
                    for (var k in attrs) {
                        if (Object.prototype.hasOwnProperty.call(attrs, k) && embedAttrs.indexOf(String(k).toLowerCase()) !== -1) {
                            iframe.setAttribute(k, String(attrs[k]));
                        }
                    }
                } catch (err) {}
            }
            if (b.parentNode) {
                b.parentNode.replaceChild(iframe, b);
            }
        }
    }

    var m = document.cookie.match(new RegExp('(?:^|; )' + cfg.cookie + '=([^;]*)'));
    var initialGranted = [];
    try { initialGranted = JSON.parse(decodeURIComponent(m ? m[1] : '')).categories || []; } catch (x) {}
    if (initialGranted.indexOf('marketing') !== -1) {
        unblockEmbeds(initialGranted);
    }

    window.addEventListener(cfg.event, function (e) {
        var reopen = document.querySelector('[data-polski-consent-open]');
        if (reopen) { reopen.hidden = false; }
        var cats = (e && e.detail && e.detail.categories) || [];
        if (cats.indexOf('marketing') !== -1) {
            unblockEmbeds(cats);
        }
    });

    document.addEventListener('click', function (e) {
        var t = e.target && e.target.closest ? e.target.closest('[data-polski-consent-open]') : null;
        if (t) {
            var banner = document.getElementById('polski-consent-banner');
            if (!banner) { return; }
            e.preventDefault();
            var granted = [];
            var match = document.cookie.match(new RegExp('(?:^|; )' + cfg.cookie + '=([^;]*)'));
            try { granted = JSON.parse(decodeURIComponent(match ? match[1] : '')).categories || []; } catch (x) {}
            banner.querySelectorAll('[data-polski-consent-category]').forEach(function (i) { i.checked = granted.indexOf(i.value) !== -1; });
            banner.querySelector('.polski-consent-banner__categories').hidden = false;
            banner.querySelector('[data-polski-consent-action="save"]').hidden = false;
            banner.hidden = false;
            (banner.querySelector('input:not([disabled])') || banner).focus();
            return;
        }

        var unblockBtn = e.target && e.target.closest ? e.target.closest('[data-polski-unblock]') : null;
        if (unblockBtn) {
            e.preventDefault();
            var act = unblockBtn.getAttribute('data-polski-unblock');
            var blocker = unblockBtn.closest('.polski-content-blocker');
            if (!blocker) { return; }
            if (act === 'once') {
                unblockEmbeds([], blocker);
            } else if (act === 'always') {
                var cur = [];
                var cMatch = document.cookie.match(new RegExp('(?:^|; )' + cfg.cookie + '=([^;]*)'));
                try { cur = JSON.parse(decodeURIComponent(cMatch ? cMatch[1] : '')).categories || []; } catch (err) {}
                if (cur.indexOf('necessary') === -1) { cur.unshift('necessary'); }
                if (cur.indexOf('marketing') === -1) { cur.push('marketing'); }
                var exp = new Date();
                exp.setTime(exp.getTime() + 180 * 24 * 60 * 60 * 1000);
                var sec = location.protocol === 'https:' ? '; Secure' : '';
                document.cookie = cfg.cookie + '=' + encodeURIComponent(JSON.stringify({ categories: cur, version: cfg.version })) + '; expires=' + exp.toUTCString() + '; path=/; SameSite=Lax' + sec;
                if (cfg.consentMode && typeof window.gtag === 'function') {
                    window.gtag('consent', 'update', { ad_storage: 'granted', ad_user_data: 'granted', ad_personalization: 'granted' });
                }
                if (cfg.restUrl) {
                    try {
                        fetch(cfg.restUrl, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce },
                            credentials: 'same-origin',
                            keepalive: true,
                            body: JSON.stringify({ categories: cur, version: cfg.version })
                        }).catch(function () {});
                    } catch (err) {}
                }
                try {
                    window.dispatchEvent(new CustomEvent(cfg.event, { detail: { categories: cur } }));
                } catch (err) {}
                var bn = document.getElementById('polski-consent-banner');
                if (bn) {
                    var cb = bn.querySelector('[data-polski-consent-category="marketing"]');
                    if (cb) { cb.checked = true; }
                }
                unblockEmbeds(cur);
            }
        }
    });
})();
JS);
    }

    public function renderBanner(): void
    {
        if (is_admin()) {
            return;
        }

        $settings = $this->getSettings();
        $categories = $this->enabledCategories();
        $position = in_array($settings['position'] ?? 'bottom', ['top', 'bottom', 'center'], true)
            ? (string) $settings['position']
            : 'bottom';

        $heading = (string) ($settings['heading'] ?? '');
        ?>
        <div
            id="polski-consent-banner"
            class="polski-consent-banner polski-consent-banner--<?php echo esc_attr($position); ?>"
            role="dialog"
            aria-modal="false"
            aria-label="<?php esc_attr_e('Consent settings', 'polski'); ?>"
            hidden
        >
            <div class="polski-consent-banner__body">
                <?php if ($heading !== '') : ?>
                    <p class="polski-consent-banner__heading"><strong><?php echo esc_html($heading); ?></strong></p>
                <?php endif; ?>
                <p class="polski-consent-banner__text"><?php echo wp_kses_post((string) $settings['banner_text']); ?></p>

                <div class="polski-consent-banner__categories" hidden>
                    <label class="polski-consent-banner__category">
                        <input type="checkbox" checked disabled value="necessary">
                        <?php echo esc_html(ConsentCategory::Necessary->label()); ?>
                    </label>
                    <?php foreach ($categories as $category) :
                        $enum = ConsentCategory::tryFrom($category);
                        if ($enum === null) {
                            continue;
                        }
                        ?>
                        <label class="polski-consent-banner__category">
                            <input type="checkbox" data-polski-consent-category value="<?php echo esc_attr($category); ?>">
                            <?php echo esc_html($enum->label()); ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="polski-consent-banner__actions">
                <button type="button" class="polski-consent-banner__btn" data-polski-consent-action="manage">
                    <?php echo esc_html((string) $settings['manage_label']); ?>
                </button>
                <button type="button" class="polski-consent-banner__btn" data-polski-consent-action="reject">
                    <?php echo esc_html((string) $settings['reject_label']); ?>
                </button>
                <button type="button" class="polski-consent-banner__btn polski-consent-banner__btn--save" data-polski-consent-action="save" hidden>
                    <?php echo esc_html((string) $settings['save_label']); ?>
                </button>
                <button type="button" class="polski-consent-banner__btn polski-consent-banner__btn--accept" data-polski-consent-action="accept">
                    <?php echo esc_html((string) $settings['accept_label']); ?>
                </button>
            </div>
        </div>
        <button type="button" class="polski-consent-reopen" data-polski-consent-open hidden>
            <?php esc_html_e('Cookie settings', 'polski'); ?>
        </button>
        <?php
    }
}
