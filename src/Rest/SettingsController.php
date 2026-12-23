<?php

declare(strict_types=1);
namespace Polski\Rest;

defined('ABSPATH') || exit;

use Polski\Admin\ModulesPage;
use Polski\Contract\HasHooks;
use Polski\Util\Sanitizer;
use WP_REST_Request;
use WP_REST_Response;

/**
 * REST API controller for plugin settings.
 *
 * GET  /polski/v1/settings          - All settings
 * GET  /polski/v1/settings/{group}  - Settings by group
 * PUT  /polski/v1/settings/{group}  - Update settings group
 */
final class SettingsController extends RestController implements HasHooks
{
    /** @var array<string, array<string, mixed>> */
    private array $defaults = [];

    public function __construct()
    {
        $defaultsFile = \Polski\PLUGIN_DIR . '/config/defaults.php';

        if (file_exists($defaultsFile)) {
            $this->defaults = require $defaultsFile;
        }
    }

    public function registerHooks(): void
    {
        add_action('rest_api_init', [$this, 'register_routes']);
    }

    public function register_routes(): void
    {
        register_rest_route($this->namespace, '/settings', [
            [
                'methods' => \WP_REST_Server::READABLE,
                'callback' => [$this, 'getAllSettings'],
                'permission_callback' => [$this, 'adminPermissionCheck'],
            ],
        ]);

        register_rest_route($this->namespace, '/wizard/complete', [
            [
                'methods' => \WP_REST_Server::CREATABLE,
                'callback' => [$this, 'completeWizard'],
                'permission_callback' => [$this, 'adminPermissionCheck'],
            ],
        ]);

        register_rest_route($this->namespace, '/settings/(?P<group>[a-z_]+)', [
            [
                'methods' => \WP_REST_Server::READABLE,
                'callback' => [$this, 'getGroupSettings'],
                'permission_callback' => [$this, 'adminPermissionCheck'],
                'args' => [
                    'group' => [
                        'required' => true,
                        'type' => 'string',
                        'sanitize_callback' => 'sanitize_key',
                    ],
                ],
            ],
            [
                'methods' => \WP_REST_Server::EDITABLE,
                'callback' => [$this, 'updateGroupSettings'],
                'permission_callback' => [$this, 'adminPermissionCheck'],
                'args' => [
                    'group' => [
                        'required' => true,
                        'type' => 'string',
                        'sanitize_callback' => 'sanitize_key',
                    ],
                ],
            ],
        ]);
    }

    public function getAllSettings(WP_REST_Request $request): WP_REST_Response
    {
        $allSettings = [];

        foreach ($this->defaults as $key => $defaults) {
            $group = str_replace('polski_', '', $key);
            $allSettings[$group] = $this->getSettings($key, $defaults);
        }

        return new WP_REST_Response($allSettings, 200);
    }

    public function getGroupSettings(WP_REST_Request $request): WP_REST_Response
    {
        $group = $request->get_param('group');
        $optionKey = 'polski_' . $group;

        if (! isset($this->defaults[$optionKey])) {
            return new WP_REST_Response(
                ['message' => __('Unknown settings group.', 'polski')],
                404,
            );
        }

        return new WP_REST_Response(
            $this->getSettings($optionKey, $this->defaults[$optionKey]),
            200,
        );
    }

    /**
     * Complete the setup wizard: save all initial settings in one request.
     */
    public function completeWizard(WP_REST_Request $request): WP_REST_Response
    {
        $params = $request->get_json_params();

        // Save company/general settings.
        $general = get_option('polski_general', []);
        if (! is_array($general)) {
            $general = [];
        }

        $general['company_name'] = sanitize_text_field((string) ($params['company_name'] ?? ''));
        $general['company_address'] = sanitize_text_field((string) ($params['company_address'] ?? ''));
        $general['company_email'] = sanitize_email((string) ($params['company_email'] ?? ''));
        $general['company_phone'] = sanitize_text_field((string) ($params['company_phone'] ?? ''));
        $general['company_nip'] = sanitize_text_field((string) ($params['company_nip'] ?? ''));
        $general['small_business'] = (bool) ($params['small_business'] ?? false);

        update_option('polski_general', $general);

        // Save checkout settings.
        $checkout = get_option('polski_checkout', []);
        if (! is_array($checkout)) {
            $checkout = [];
        }

        // Empty means the translated statutory wording (CheckoutHooks).
        $checkout['order_button_text'] = sanitize_text_field((string) ($params['order_button_text'] ?? ''));
        $checkout['terms_checkbox_enabled'] = (bool) ($params['terms_enabled'] ?? true);
        $checkout['privacy_checkbox_enabled'] = (bool) ($params['privacy_enabled'] ?? true);
        $checkout['withdrawal_checkbox_enabled'] = (bool) ($params['withdrawal_enabled'] ?? true);
        $checkout['digital_waiver_checkbox_enabled'] = (bool) ($params['digital_waiver_enabled'] ?? false);
        $checkout['marketing_checkbox_enabled'] = (bool) ($params['marketing_enabled'] ?? false);

        update_option('polski_checkout', $checkout);

        // Save Omnibus setting.
        $omnibus = get_option('polski_omnibus', []);
        if (! is_array($omnibus)) {
            $omnibus = [];
        }

        $omnibus['enabled'] = (bool) ($params['omnibus_enabled'] ?? true);
        update_option('polski_omnibus', $omnibus);

        $currentModules = get_option('polski_modules', []);
        if (! is_array($currentModules)) {
            $currentModules = [];
        }

        $modules = array_merge(ModulesPage::getDefaultModuleStates(), $currentModules);
        $modules['omnibus'] = $omnibus['enabled'];
        $modules['oss_observer'] = (bool) ($params['oss_observer_enabled'] ?? false);

        if (
            ! empty($params['terms_enabled'])
            || ! empty($params['privacy_enabled'])
            || ! empty($params['withdrawal_enabled'])
            || ! empty($params['marketing_enabled'])
            || ! empty($params['digital_waiver_enabled'])
        ) {
            $modules['legal_checkboxes'] = true;
        }

        if (! empty($params['withdrawal_enabled'])) {
            $modules['withdrawal'] = true;
        }

        if (! empty($params['generate_legal_pages'])) {
            $modules['legal_pages'] = true;
        }

        // Empty text is the statutory default, so the field being present is
        // what switches the module on.
        if (isset($params['order_button_text'])) {
            $modules['checkout_button'] = true;
        }

        $modules['tax_display'] = true;
        update_option('polski_modules', $modules);

        // Save withdrawal-flow specific settings (introduced in 1.16.0). When the
        // wizard runs on an existing install we merge with the current option so
        // we don't clobber per-store tweaks made directly in
        // Polski > Withdrawal settings.
        $withdrawal = get_option('polski_withdrawal', []);
        if (! is_array($withdrawal)) {
            $withdrawal = [];
        }

        $withdrawal['period_days'] = isset($params['withdrawal_period_days'])
            ? max(1, (int) $params['withdrawal_period_days'])
            : ($withdrawal['period_days'] ?? 14);

        if (isset($params['withdrawal_trigger_statuses']) && is_array($params['withdrawal_trigger_statuses'])) {
            $triggers = [];
            foreach ($params['withdrawal_trigger_statuses'] as $status) {
                $key = sanitize_key((string) $status);
                if ($key !== '') {
                    $triggers[] = str_starts_with($key, 'wc-') ? substr($key, 3) : $key;
                }
            }
            $withdrawal['trigger_statuses'] = $triggers !== [] ? $triggers : ['completed'];
        }

        if (isset($params['withdrawal_digital_consent_mode'])) {
            $mode = sanitize_key((string) $params['withdrawal_digital_consent_mode']);
            if (in_array($mode, ['required', 'optional', 'hidden'], true)) {
                $withdrawal['digital_consent_mode'] = $mode;
            }
        }

        // Auto-create the lookup page if the wizard asked for it (and it's not
        // already configured to point somewhere else).
        if (! empty($params['withdrawal_create_lookup_page']) && empty($withdrawal['lookup_page_id'])) {
            $lookupPageId = wp_insert_post([
                'post_title' => __('Withdrawal from the contract', 'polski'),
                'post_content' => '[polski_withdrawal_lookup]',
                'post_status' => 'publish',
                'post_type' => 'page',
                'post_name' => 'odstapienie',
                'post_author' => get_current_user_id() ?: 1,
            ]);

            if (is_int($lookupPageId) && $lookupPageId > 0) {
                $withdrawal['lookup_page_id'] = $lookupPageId;
            }
        }

        update_option('polski_withdrawal', $withdrawal);

        // Generate legal pages if requested.
        if (! empty($params['generate_legal_pages'])) {
            $legalService = \Polski\Plugin::instance()->container()->get(
                \Polski\Service\LegalPageService::class,
            );

            $variables = [
                'company_name' => sanitize_text_field($params['company_name'] ?? ''),
                'company_address' => sanitize_text_field($params['company_address'] ?? ''),
                'company_email' => sanitize_email($params['company_email'] ?? ''),
                'company_phone' => sanitize_text_field($params['company_phone'] ?? ''),
            ];

            $legalService->generateDefaultPages($variables);
        }

        // Mark wizard as complete.
        update_option('polski_wizard_complete', true);

        return new WP_REST_Response([
            'success' => true,
            'message' => __('Wizard completed.', 'polski'),
        ], 200);
    }

    public function updateGroupSettings(WP_REST_Request $request): WP_REST_Response
    {
        $group = $request->get_param('group');
        $optionKey = 'polski_' . $group;

        if (! isset($this->defaults[$optionKey])) {
            return new WP_REST_Response(
                ['message' => __('Unknown settings group.', 'polski')],
                404,
            );
        }

        $input = $request->get_json_params();
        if (! is_array($input)) {
            // get_json_params() is null for an empty or non-JSON body; the
            // sanitizer is strictly typed, so normalize to avoid a TypeError.
            $input = [];
        }
        if (! current_user_can('unfiltered_html')) {
            // Code fields print raw on the storefront; settingsArray keeps the stored value for missing keys.
            unset($input['snippets'], $input['scripts_analytics'], $input['scripts_marketing'], $input['scripts_preferences']);
        }
        $stored = get_option($optionKey, []);
        $sanitized = Sanitizer::settingsArray(
            $input,
            $this->defaults[$optionKey],
            is_array($stored) ? $stored : [],
        );

        update_option($optionKey, $sanitized);

        return new WP_REST_Response($sanitized, 200);
    }
}
