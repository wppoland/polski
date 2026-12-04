<?php

/**
 * Run: php tests/datalayer-consent-check.php
 *
 * The Data Layer module prints gtag.js and the GTM snippet itself, so the consent
 * manager's script_loader_tag gate never sees them. With the banner on, an analytics
 * category and Consent Mode off, both must wait for consent; with Consent Mode on or
 * no banner they load at once, as before.
 */

declare(strict_types=1);

namespace Polski {
    const PLUGIN_FILE = __FILE__;
    const VERSION = 'test';
}

namespace Polski\Contract {
    interface HasHooks
    {
        public function registerHooks(): void;
    }
}

namespace Polski\Admin {
    final class ModulesPage
    {
        public static function isModuleEnabled(string $id): bool
        {
            return ! empty($GLOBALS['modules'][$id]);
        }
    }
}

namespace {
    define('ABSPATH', __DIR__ . '/');
    define('Polski\\PLUGIN_DIR', sys_get_temp_dir() . '/polski-datalayer-consent');
    function wp_parse_args($args, $defaults = [])
    {
        return array_merge((array) $defaults, (array) $args);
    }
    function get_option($key, $default = false)
    {
        return $GLOBALS['options'][$key] ?? $default;
    }
    function get_locale(): string
    {
        return 'en_US';
    }
    function esc_attr($s)
    {
        return htmlspecialchars((string) $s, ENT_QUOTES);
    }
    function esc_url($s)
    {
        return (string) $s;
    }
    function wp_json_encode($v)
    {
        return json_encode($v);
    }
    function wp_print_inline_script_tag($js): void
    {
        echo '<script>' . $js . "</script>\n";
    }
    function wp_print_script_tag($attrs): void
    {
        echo '<script src="' . $attrs['src'] . "\"></script>\n";
    }
    function __($s)
    {
        return $s;
    }

    if (! is_dir(\Polski\PLUGIN_DIR . '/config')) {
        mkdir(\Polski\PLUGIN_DIR . '/config', 0777, true);
    }
    file_put_contents(\Polski\PLUGIN_DIR . '/config/defaults.php', '<?php return [];');

    require __DIR__ . '/../src/Enum/ConsentCategory.php';
    require __DIR__ . '/../src/Util/SettingsCacheable.php';
    require __DIR__ . '/../src/Service/ConsentManagerService.php';
    require __DIR__ . '/../src/Service/DataLayerService.php';

    $render = static function (bool $banner, bool $consentMode): string {
        $GLOBALS['modules'] = ['consent_manager' => $banner, 'datalayer' => true];
        $GLOBALS['options'] = [
            'polski_consent_manager' => ['google_consent_mode' => $consentMode, 'category_analytics' => true],
            'polski_datalayer' => ['ga4_measurement_id' => 'G-TEST', 'gtm_container_id' => 'GTM-TEST'],
        ];
        $service = new \Polski\Service\DataLayerService(new \Polski\Service\ConsentManagerService());
        ob_start();
        $service->initDataLayer();
        $service->renderGtmHead();
        $service->renderGtmBody();

        return (string) ob_get_clean();
    };

    $gated = $render(true, false);
    assert(str_contains($gated, 'data-polski-consent="analytics" data-src="https://www.googletagmanager.com/gtag/js?id=G-TEST"'), 'gtag.js must wait for analytics consent');
    assert(! preg_match('#<script src="https://www\.googletagmanager#', $gated), 'no executable Google script before consent');
    assert(substr_count($gated, 'type="text/plain" data-polski-consent="analytics"') === 3, 'gtag src, gtag config and GTM snippet all gated');
    assert(! str_contains($gated, '<noscript>'), 'GTM noscript iframe left out while gated');

    $consentMode = $render(true, true);
    assert(str_contains($consentMode, '<script src="https://www.googletagmanager.com/gtag/js?id=G-TEST"></script>'), 'Consent Mode on: gtag.js loads early');
    assert(str_contains($consentMode, '<noscript>'), 'Consent Mode on: GTM noscript stays');

    $noBanner = $render(false, false);
    assert(! str_contains($noBanner, 'data-polski-consent'), 'no banner: nothing gated');

    echo "datalayer consent: ok\n";
}
