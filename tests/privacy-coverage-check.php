<?php

/**
 * Run: php tests/privacy-coverage-check.php
 *
 * existing-checked: tests/datalayer-consent-check.php - same standalone stub style, different subject.
 *
 * The privacy service prunes user-less guest rows daily, and must register an exporter and an eraser for the waitlist,
 * DSA reports, wishlist and comparison tables, delete (or for DSA reports,
 * anonymise) in batches of 100 and report done only on a short batch.
 */

declare(strict_types=1);

namespace Polski\Contract {
    interface HasHooks
    {
        public function registerHooks(): void;
    }
}

namespace Polski\Repository {
    final class ConsentLogRepository
    {
    }
    final class WithdrawalRepository
    {
    }
}

namespace {
    define('ABSPATH', __DIR__ . '/');
    function __($s)
    {
        return $s;
    }
    function get_user_by($f, $v)
    {
        return null;
    }
    function add_filter()
    {
    }
    function add_action()
    {
    }
    function apply_filters($h, $v)
    {
        return $v;
    }
    const MONTH_IN_SECONDS = 2592000;

    final class FakeDb
    {
        public string $prefix = 'wp_';
        public array $queries = [];
        public int $affected = 100;

        public function prepare(string $q, ...$args): string
        {
            foreach ($args as $a) {
                $q = preg_replace('/%[isd]/', is_int($a) ? (string) $a : "'" . $a . "'", $q, 1);
            }

            return $q;
        }

        public function query(string $q): int
        {
            $this->queries[] = $q;
            if ($this->affected === 1000 && count($this->queries) >= 4) {
                return 0;
            }

            return $this->affected;
        }

        public function get_results(string $q): array
        {
            $this->queries[] = $q;

            return [];
        }
    }

    require dirname(__DIR__) . '/src/Enum/CheckboxContext.php';
    require dirname(__DIR__) . '/src/Privacy/WithdrawalPrivacyService.php';

    $fail = 0;
    $check = static function (bool $ok, string $what) use (&$fail): void {
        echo ($ok ? 'ok   ' : 'FAIL ') . $what . "\n";
        $fail += $ok ? 0 : 1;
    };

    $svc = new \Polski\Privacy\WithdrawalPrivacyService(new \Polski\Repository\WithdrawalRepository(), new \Polski\Repository\ConsentLogRepository());
    $ex = $svc->registerExporters([]);
    $er = $svc->registerErasers([]);
    foreach (['waitlist', 'dsa-reports', 'wishlist', 'compare'] as $k) {
        $check(isset($ex['polski-' . $k], $er['polski-' . $k]), "exporter and eraser for $k");
    }

    $wpdb = new FakeDb();

    // Guest email: waitlist and DSA match on the address; wishlist has no email column, so no query.
    $r = $svc->eraseTable('waitlist', 'a@example.com');
    $check(str_starts_with($wpdb->queries[0], "DELETE FROM 'wp_polski_waitlist' WHERE") && ! $r['done'] && $r['items_removed'] === 100, 'waitlist deletes a batch, not done on full batch');
    $wpdb->affected = 3;
    $r = $svc->eraseTable('waitlist', 'a@example.com');
    $check($r['done'] && $r['items_removed'] === 3, 'waitlist done on short batch');
    $r = $svc->eraseTable('dsa-reports', 'a@example.com');
    $check(str_contains(end($wpdb->queries), "UPDATE 'wp_polski_dsa_reports' SET 'reporter_name' = '', 'reporter_email' = ''") && $r['items_retained'] === 3 && $r['items_removed'] === 0, 'DSA report is anonymised, not deleted');
    $n = count($wpdb->queries);
    $r = $svc->eraseTable('wishlist', 'a@example.com');
    $check(count($wpdb->queries) === $n && $r['done'], 'wishlist: guest email without account touches nothing');
    $check($svc->exportTable('compare', 'a@example.com')['done'] === true, 'export without match is empty and done');

    // Retention prune: user-less rows only, each table with its own cutoff, batched.
    $wpdb->queries = [];
    $wpdb->affected = 0;
    $svc->pruneAnonymousRows();
    $check(count($wpdb->queries) === 3, 'prune runs one delete per table when nothing is left');
    foreach (['wishlist_items', 'compare_items'] as $i => $tbl) {
        $check(str_contains($wpdb->queries[$i], "DELETE FROM 'wp_polski_$tbl' WHERE user_id IS NULL AND created_at < '"), "prune $tbl: guest rows only, by age");
    }
    $check(str_contains($wpdb->queries[2], "DELETE FROM 'wp_polski_consent_log' WHERE user_id IS NULL AND context = 'cookie_banner' AND created_at < '"), 'prune consent_log: cookie banner rows only, checkout consents kept');
    $wpdb->queries = [];
    $wpdb->affected = 1000;
    $svc->pruneAnonymousRows();
    $check(count($wpdb->queries) > 3, 'prune repeats while batches are full');

    exit($fail ? 1 : 0);
}
