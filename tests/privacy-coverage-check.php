<?php

/**
 * Run: php tests/privacy-coverage-check.php
 *
 * existing-checked: tests/datalayer-consent-check.php - same standalone stub style, different subject.
 *
 * The privacy service must register an exporter and an eraser for the waitlist,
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

            return $this->affected;
        }

        public function get_results(string $q): array
        {
            $this->queries[] = $q;

            return [];
        }
    }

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

    exit($fail ? 1 : 0);
}
