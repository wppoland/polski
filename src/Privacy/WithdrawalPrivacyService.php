<?php

declare(strict_types=1);
namespace Polski\Privacy;

defined('ABSPATH') || exit;

use Polski\Contract\HasHooks;
use Polski\Enum\CheckboxContext;
use Polski\Repository\ConsentLogRepository;
use Polski\Repository\WithdrawalRepository;

/**
 * Wires WordPress core Personal Data Exporters and Erasers for the records that
 * Polski maintains: withdrawal declarations, consent log rows, waitlist
 * sign-ups, DSA reports and wishlist / comparison lists.
 *
 * Withdrawals are kept on disk for accounting and tax retention reasons; the
 * eraser anonymises them (clears email, free-text reason) instead of deleting.
 * Consent log rows, waitlist sign-ups and wishlist / comparison rows have no
 * statutory retention requirement and are deleted. DSA reports are kept with the
 * reporter name and email cleared.
 */
final class WithdrawalPrivacyService implements HasHooks
{
    /**
     * WordPress core invokes exporters and erasers iteratively with $page
     * starting at 1 and increasing until the callback returns `done: true`.
     * Keep the per-page batch small enough that even very large customer
     * histories do not exhaust PHP memory in a single request.
     */
    private const PAGE_SIZE = 100;

    /**
     * Tables keyed by email or user ID, read and erased the same way. `by`
     * lists the columns that identify a person; `anonymise` rows stay (a DSA
     * report is a record of a notice), the rest are deleted.
     *
     * @var array<string, array{table: string, label: string, by: array<string, string>, fields: array<string, string>, anonymise?: array<string, string>}>
     */
    private const TABLES = [
        'waitlist' => [
            'table' => 'polski_waitlist',
            'label' => 'labelWaitlist',
            'by' => ['email' => 'email', 'user_id' => 'user'],
            'fields' => ['product_id' => 'labelProduct', 'email' => 'labelEmail', 'created_at' => 'labelCreated', 'notified_at' => 'labelNotified'],
        ],
        'dsa-reports' => [
            'table' => 'polski_dsa_reports',
            'label' => 'labelDsa',
            'by' => ['reporter_email' => 'email'],
            'fields' => ['reporter_name' => 'labelName', 'reporter_email' => 'labelEmail', 'content_url' => 'labelUrl', 'description' => 'labelDescription', 'created_at' => 'labelCreated'],
            'anonymise' => ['reporter_name' => '', 'reporter_email' => ''],
        ],
        'wishlist' => [
            'table' => 'polski_wishlist_items',
            'label' => 'labelWishlist',
            'by' => ['user_id' => 'user'],
            'fields' => ['product_id' => 'labelProduct', 'created_at' => 'labelCreated'],
        ],
        'compare' => [
            'table' => 'polski_compare_items',
            'label' => 'labelCompare',
            'by' => ['user_id' => 'user'],
            'fields' => ['product_id' => 'labelProduct', 'created_at' => 'labelCreated'],
        ],
    ];

    public function __construct(
        private readonly WithdrawalRepository $withdrawals,
        private readonly ConsentLogRepository $consentLog,
    ) {
    }

    public function registerHooks(): void
    {
        add_filter('wp_privacy_personal_data_exporters', [$this, 'registerExporters']);
        add_filter('wp_privacy_personal_data_erasers', [$this, 'registerErasers']);
        add_action('polski_daily_maintenance', [$this, 'pruneAnonymousRows']);
    }

    /**
     * Retention for rows that carry no user and no email, so no export or erase
     * request can ever reach them: guest wishlist and comparison rows (cookie
     * lifetime, 6 months) and consent log rows keyed by session only (12 months,
     * filterable). Runs on the daily maintenance event.
     */
    public function pruneAnonymousRows(): void
    {
        global $wpdb;

        $months = max(1, (int) apply_filters('polski/consent_log/retention_months', 12));
        $jobs = [
            'polski_wishlist_items' => 6,
            'polski_compare_items' => 6,
            'polski_consent_log' => $months,
        ];

        foreach ($jobs as $table => $age) {
            $cutoff = gmdate('Y-m-d H:i:s', time() - $age * MONTH_IN_SECONDS);
            do {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin table.
                // Only cookie banner choices age out of the consent log; checkout consents stay as the proof for their order.
                $count = 'polski_consent_log' === $table
                    ? (int) $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE user_id IS NULL AND context = %s AND created_at < %s LIMIT %d', $wpdb->prefix . $table, CheckboxContext::CookieBanner->value, $cutoff, 1000))
                    : (int) $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE user_id IS NULL AND created_at < %s LIMIT %d', $wpdb->prefix . $table, $cutoff, 1000));
            } while ($count >= 1000);
        }
    }

    /**
     * @param array<string, array<string, mixed>> $exporters
     * @return array<string, array<string, mixed>>
     */
    public function registerExporters(array $exporters): array
    {
        $exporters['polski-withdrawals'] = [
            'exporter_friendly_name' => __('Polski Withdrawal Declarations', 'polski'),
            'callback' => [$this, 'exportWithdrawals'],
        ];

        $exporters['polski-consents'] = [
            'exporter_friendly_name' => __('Polski Consent Log', 'polski'),
            'callback' => [$this, 'exportConsents'],
        ];

        foreach (self::TABLES as $key => $def) {
            $exporters['polski-' . $key] = [
                'exporter_friendly_name' => self::{$def['label']}(),
                'callback' => fn (string $email, int $page = 1): array => $this->exportTable($key, $email, $page),
            ];
        }

        return $exporters;
    }

    /**
     * @param array<string, array<string, mixed>> $erasers
     * @return array<string, array<string, mixed>>
     */
    public function registerErasers(array $erasers): array
    {
        $erasers['polski-withdrawals'] = [
            'eraser_friendly_name' => __('Polski Withdrawal Declarations', 'polski'),
            'callback' => [$this, 'eraseWithdrawals'],
        ];

        $erasers['polski-consents'] = [
            'eraser_friendly_name' => __('Polski Consent Log', 'polski'),
            'callback' => [$this, 'eraseConsents'],
        ];

        foreach (self::TABLES as $key => $def) {
            $erasers['polski-' . $key] = [
                'eraser_friendly_name' => self::{$def['label']}(),
                'callback' => fn (string $email, int $page = 1): array => $this->eraseTable($key, $email, $page),
            ];
        }

        return $erasers;
    }

    /**
     * @return array{data: list<array<string, mixed>>, done: bool}
     */
    public function exportWithdrawals(string $email, int $page = 1): array
    {
        $page = max(1, $page);
        $offset = ($page - 1) * self::PAGE_SIZE;

        $items = [];
        $customerRowsFetched = 0;
        $guestRowsFetched = 0;

        $user = get_user_by('email', $email);

        if ($user instanceof \WP_User) {
            $customerRows = $this->withdrawals->findByCustomer((int) $user->ID, self::PAGE_SIZE, $offset);
            $customerRowsFetched = count($customerRows);
            foreach ($customerRows as $row) {
                $items[] = $this->formatWithdrawal($row);
            }
        }

        $guestRows = $this->withdrawals->findByGuestEmail($email, self::PAGE_SIZE, $offset);
        $guestRowsFetched = count($guestRows);
        foreach ($guestRows as $row) {
            $items[] = $this->formatWithdrawal($row);
        }

        // Done when *both* sources returned fewer than a full page on this
        // iteration. WP core keeps calling with page+1 until done is true.
        $done = $customerRowsFetched < self::PAGE_SIZE && $guestRowsFetched < self::PAGE_SIZE;

        return ['data' => $items, 'done' => $done];
    }

    /**
     * @return array{data: list<array<string, mixed>>, done: bool}
     */
    public function exportConsents(string $email, int $page = 1): array
    {
        $user = get_user_by('email', $email);

        if (! $user instanceof \WP_User) {
            return ['data' => [], 'done' => true];
        }

        $page = max(1, $page);
        $offset = ($page - 1) * self::PAGE_SIZE;

        $records = $this->consentLog->findByUser((int) $user->ID, self::PAGE_SIZE, $offset);

        $items = [];

        foreach ($records as $record) {
            $items[] = [
                'group_id' => 'polski-consents',
                'group_label' => __('Polski Consent Records', 'polski'),
                'item_id' => 'consent-' . (int) $record->id,
                'data' => [
                    ['name' => __('Checkbox', 'polski'), 'value' => (string) $record->checkboxId],
                    ['name' => __('Context', 'polski'), 'value' => (string) $record->context->value],
                    ['name' => __('Consented', 'polski'), 'value' => $record->consented ? __('Yes', 'polski') : __('No', 'polski')],
                    ['name' => __('Recorded at', 'polski'), 'value' => $record->createdAt->format('Y-m-d H:i:s')],
                    ['name' => __('IP address (anonymised)', 'polski'), 'value' => (string) $record->ipAddress],
                    ['name' => __('User agent', 'polski'), 'value' => (string) $record->userAgent],
                ],
            ];
        }

        return ['data' => $items, 'done' => count($records) < self::PAGE_SIZE];
    }

    /**
     * @return array{items_removed: int, items_retained: int, messages: list<string>, done: bool}
     */
    public function eraseWithdrawals(string $email, int $page = 1): array
    {
        $retained = 0;
        $messages = [];

        $user = get_user_by('email', $email);

        if ($user instanceof \WP_User) {
            $retained += $this->withdrawals->anonymizeForCustomer((int) $user->ID);
        }

        $retained += $this->withdrawals->anonymizeForGuestEmail($email);

        if ($retained > 0) {
            $messages[] = __('Polski withdrawal declarations were anonymised. The records themselves were retained to comply with statutory accounting retention requirements.', 'polski');
        }

        return [
            'items_removed' => 0,
            'items_retained' => $retained,
            'messages' => $messages,
            'done' => true,
        ];
    }

    /**
     * @return array{items_removed: int, items_retained: int, messages: list<string>, done: bool}
     */
    public function eraseConsents(string $email, int $page = 1): array
    {
        $user = get_user_by('email', $email);

        if (! $user instanceof \WP_User) {
            return ['items_removed' => 0, 'items_retained' => 0, 'messages' => [], 'done' => true];
        }

        $removed = $this->consentLog->deleteByUser((int) $user->ID);

        return [
            'items_removed' => $removed,
            'items_retained' => 0,
            'messages' => [],
            'done' => true,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatWithdrawal(\Polski\Model\WithdrawalRequest $row): array
    {
        return [
            'group_id' => 'polski-withdrawals',
            'group_label' => __('Polski Withdrawal Declarations', 'polski'),
            'item_id' => 'withdrawal-' . $row->id,
            'data' => [
                ['name' => __('Order ID', 'polski'), 'value' => (string) $row->orderId],
                ['name' => __('Status', 'polski'), 'value' => (string) $row->status->value],
                ['name' => __('Channel', 'polski'), 'value' => (string) $row->channel],
                ['name' => __('Filed at', 'polski'), 'value' => $row->requestedAt->format('Y-m-d H:i:s')],
                ['name' => __('Language', 'polski'), 'value' => (string) $row->languageCode],
            ],
        ];
    }

    /**
     * WHERE clause matching the person: email columns by the address, user_id
     * columns by the account of that address (none for a guest).
     *
     * @param array<string, string> $by
     */
    private function whereFor(array $by, string $email): ?string
    {
        global $wpdb;

        $user = get_user_by('email', $email);
        $parts = [];

        foreach ($by as $column => $kind) {
            if ($kind === 'email') {
                $parts[] = $wpdb->prepare('%i = %s', $column, $email);
            } elseif ($user instanceof \WP_User) {
                $parts[] = $wpdb->prepare('%i = %d', $column, (int) $user->ID);
            }
        }

        return $parts === [] ? null : '(' . implode(' OR ', $parts) . ')';
    }

    /**
     * @return array{data: list<array<string, mixed>>, done: bool}
     */
    public function exportTable(string $key, string $email, int $page = 1): array
    {
        global $wpdb;

        $def = self::TABLES[$key];
        $where = $this->whereFor($def['by'], $email);

        if ($where === null) {
            return ['data' => [], 'done' => true];
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared -- Custom plugin table; WHERE built from prepared fragments.
        $rows = (array) $wpdb->get_results(
            $wpdb->prepare('SELECT * FROM %i WHERE ', $wpdb->prefix . $def['table'])
            . $where
            . $wpdb->prepare(' ORDER BY id LIMIT %d OFFSET %d', self::PAGE_SIZE, (max(1, $page) - 1) * self::PAGE_SIZE),
        );

        $items = [];

        foreach ($rows as $row) {
            $data = [];
            foreach ($def['fields'] as $column => $label) {
                if (isset($row->{$column}) && $row->{$column} !== '') {
                    $data[] = ['name' => self::{$label}(), 'value' => (string) $row->{$column}];
                }
            }
            $items[] = [
                'group_id' => 'polski-' . $key,
                'group_label' => self::{$def['label']}(),
                'item_id' => $key . '-' . (int) $row->id,
                'data' => $data,
            ];
        }

        return ['data' => $items, 'done' => count($rows) < self::PAGE_SIZE];
    }

    /**
     * Deletes (or anonymises) one batch of rows per call; WordPress calls again
     * until done.
     *
     * @return array{items_removed: int, items_retained: int, messages: list<string>, done: bool}
     */
    public function eraseTable(string $key, string $email, int $page = 1): array
    {
        global $wpdb;

        $def = self::TABLES[$key];
        $where = $this->whereFor($def['by'], $email);
        $result = ['items_removed' => 0, 'items_retained' => 0, 'messages' => [], 'done' => true];

        if ($where === null) {
            return $result;
        }

        $table = $wpdb->prefix . $def['table'];

        if (isset($def['anonymise'])) {
            // Anonymised rows no longer match $where, so the next call finds only the rest.
            $set = [];
            foreach ($def['anonymise'] as $column => $value) {
                $set[] = $wpdb->prepare('%i = %s', $column, $value);
            }
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared -- Custom plugin table; fragments are prepared.
            $count = (int) $wpdb->query($wpdb->prepare('UPDATE %i SET ', $table) . implode(', ', $set) . ' WHERE ' . $where . $wpdb->prepare(' LIMIT %d', self::PAGE_SIZE));
            $result['items_retained'] = $count;
            $result['done'] = $count < self::PAGE_SIZE;
            if ($count > 0) {
                $result['messages'][] = __('Polski DSA reports were kept, with the reporter name and email removed.', 'polski');
            }

            return $result;
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared -- Custom plugin table; fragments are prepared.
        $count = (int) $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE ', $table) . $where . $wpdb->prepare(' LIMIT %d', self::PAGE_SIZE));
        $result['items_removed'] = $count;
        $result['done'] = $count < self::PAGE_SIZE;

        return $result;
    }

    private static function labelWaitlist(): string
    {
        return __('Polski Waitlist Sign-ups', 'polski');
    }

    private static function labelDsa(): string
    {
        return __('Polski DSA Reports', 'polski');
    }

    private static function labelWishlist(): string
    {
        return __('Polski Wishlist', 'polski');
    }

    private static function labelCompare(): string
    {
        return __('Polski Product Comparison', 'polski');
    }

    private static function labelProduct(): string
    {
        return __('Product ID', 'polski');
    }

    private static function labelEmail(): string
    {
        return __('Email', 'polski');
    }

    private static function labelName(): string
    {
        return __('Name', 'polski');
    }

    private static function labelUrl(): string
    {
        return __('Reported content URL', 'polski');
    }

    private static function labelDescription(): string
    {
        return __('Description', 'polski');
    }

    private static function labelCreated(): string
    {
        return __('Created at', 'polski');
    }

    private static function labelNotified(): string
    {
        return __('Notified at', 'polski');
    }
}
