<?php

namespace Elemacy\Tests\Integration;

use Elemacy\Core\Migrations\DatabaseLease;
use Elemacy\Core\Migrator;

require_once __DIR__ . '/IntegrationTestCase.php';
require_once __DIR__ . '/fixtures/MigrationLeaseFixture.php';

final class MigrationLeasesTest extends IntegrationTestCase
{
    public function testIndependentProcessesExecuteDueMutationOnlyOnce(): void
    {
        global $wpdb;
        $prefix = 'elemacy_fixture_lease_' . wp_generate_uuid4();
        $barrier = dirname($GLOBALS['elemacy_test_environment']['root']) . '/' . $prefix;
        add_option($prefix . '_schema', '0.0.0', '', false);
        add_option($prefix . '_counter', '0', '', false);
        $workers = [];
        try {
            for ($number = 0; $number < 8; ++$number) {
                $process = proc_open([PHP_BINARY, __DIR__ . '/fixtures/migration-lease-request.php'], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
                self::assertIsResource($process);
                fwrite($pipes[0], wp_json_encode(['prefix' => $prefix, 'barrier' => $barrier, 'worker' => $number]));
                fclose($pipes[0]);
                $workers[] = [$process, $pipes];
            }
            $deadline = microtime(true) + 20;
            while (count(glob($barrier . '-*')) !== 8 && microtime(true) < $deadline) {
                usleep(10000);
            }
            self::assertCount(8, glob($barrier . '-*'));
            file_put_contents($barrier, 'go');
            foreach ($workers as [$process, $pipes]) {
                $body = stream_get_contents($pipes[1]);
                $errors = stream_get_contents($pipes[2]);
                fclose($pipes[1]);
                fclose($pipes[2]);
                self::assertSame(0, proc_close($process), $errors);
                self::assertSame('completed', $body, $errors);
            }
            $workers = [];
            self::assertSame('1', $wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $prefix . '_counter')));
            // This process still cached the old marker: claiming a new lease must reread it.
            (new Fixtures\MigrationLeaseFixture($prefix))->sync(false);
            self::assertSame('1', $wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $prefix . '_counter')));
        } finally {
            foreach ($workers as [$process, $pipes]) {
                if (is_resource($process)) {
                    proc_terminate($process);
                    proc_close($process);
                }
            }
            foreach (glob($barrier . '*') as $file) {
                unlink($file);
            }
            foreach (['_schema', '_counter', '_schema_lock'] as $suffix) {
                delete_option($prefix . $suffix);
            }
        }
    }

    public function testExpiredLeaseRecoversWithoutOldOwnerDeletingIt(): void
    {
        global $wpdb;
        $key = 'elemacy_fixture_lease_' . wp_generate_uuid4();
        $old = new DatabaseLease($key);
        $new = new DatabaseLease($key);
        self::assertTrue($old->acquire(30));
        self::assertFalse($new->acquire(30));
        $wpdb->update($wpdb->options, ['option_value' => (time() - 1) . ':expired'], ['option_name' => $key]);
        self::assertTrue($new->acquire(30));
        $old->release();
        try {
            $new->assert_owned();
            self::assertSame('no', $wpdb->get_var($wpdb->prepare("SELECT autoload FROM {$wpdb->options} WHERE option_name = %s", $key)));
        } finally {
            $new->release();
        }
    }

    /**
     * A real 31 second step: longer than the lease lasted before, so it was
     * never recorded and a second request could run it at the same time.
     */
    public function testSlowStepKeepsItsLeaseAndIsRecorded(): void
    {
        $prefix = 'elemacy_fixture_slow_' . wp_generate_uuid4();
        $state = (object) ['second_claim' => null];
        $migrator = new class($prefix, $state) extends Migrator {
            private string $prefix;
            private object $state;

            public function __construct(string $prefix, object $state)
            {
                $this->prefix = $prefix;
                $this->state = $state;
            }

            protected function option_key(): string
            {
                return $this->prefix . '_schema';
            }

            protected function migrations(): array
            {
                return ['1' => function (): void {
                    sleep(31);
                    $other = new DatabaseLease($this->lock_key());
                    $this->state->second_claim = $other->acquire(30);
                    $other->release();
                }];
            }
        };

        try {
            $migrator->sync(false);
            self::assertFalse($state->second_claim, 'Nobody else may claim the lease while the step still runs.');
            self::assertSame('1', get_option($prefix . '_schema'));
        } finally {
            delete_option($prefix . '_schema');
            delete_option($prefix . '_schema_lock');
        }
    }

    /**
     * The lease lasts LOCK_TTL for each step, not for the whole run, so
     * several pending steps cannot add up to an expired lease.
     */
    public function testEveryStepStartsWithAFullLease(): void
    {
        $prefix = 'elemacy_fixture_renew_' . wp_generate_uuid4();
        $state = (object) ['seconds_left' => null];
        $migrator = $this->migrator($prefix, static function (string $lock_key) use ($state): array {
            return [
                '1' => static function (): void {
                    sleep(2);
                },
                '2' => static function () use ($state, $lock_key): void {
                    global $wpdb;
                    $lease = $wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $lock_key));
                    $state->seconds_left = (int) $lease - time();
                },
            ];
        });

        try {
            $migrator->sync(false);
            self::assertGreaterThanOrEqual(Migrator::LOCK_TTL - 1, $state->seconds_left);
            self::assertSame('2', get_option($prefix . '_schema'));
        } finally {
            delete_option($prefix . '_schema');
            delete_option($prefix . '_schema_lock');
        }
    }

    public function testFailedStepWaitsForTheLeaseToExpireBeforeItRunsAgain(): void
    {
        global $wpdb;
        $prefix = 'elemacy_fixture_failed_' . wp_generate_uuid4();
        $state = (object) ['runs' => 0];
        $migrator = $this->migrator($prefix, static function () use ($state): array {
            return ['1' => static function () use ($state): void {
                ++$state->runs;
                throw new \RuntimeException('Fixture step failed.');
            }];
        });
        $attempt = static function () use ($migrator): void {
            try {
                $migrator->sync(false);
            } catch (\RuntimeException $error) {
                self::assertSame('Fixture step failed.', $error->getMessage());
            }
        };

        try {
            $attempt();
            $attempt();
            self::assertSame(1, $state->runs, 'The kept lease holds the retry back.');

            $wpdb->update($wpdb->options, ['option_value' => (time() - 1) . ':expired'], ['option_name' => $prefix . '_schema_lock']);
            $attempt();
            self::assertSame(2, $state->runs, 'An expired lease lets the step run again.');
            self::assertSame(Migrator::BASELINE_VERSION, get_option($prefix . '_schema'));
        } finally {
            delete_option($prefix . '_schema');
            delete_option($prefix . '_schema_lock');
        }
    }

    /**
     * A migrator with its own marker and lease, built from the given steps.
     */
    private function migrator(string $prefix, callable $steps): Migrator
    {
        return new class($prefix, $steps) extends Migrator {
            private string $prefix;
            private $steps;

            public function __construct(string $prefix, callable $steps)
            {
                $this->prefix = $prefix;
                $this->steps = $steps;
            }

            protected function option_key(): string
            {
                return $this->prefix . '_schema';
            }

            protected function migrations(): array
            {
                return ($this->steps)($this->lock_key());
            }
        };
    }

    public function testSchemaMarkerIsAutoloadedOnFreshInstallAndUpdate(): void
    {
        global $wpdb;
        $prefix = 'elemacy_fixture_autoload_' . wp_generate_uuid4();
        add_option($prefix . '_counter', '0', '', false);
        $autoload = static function (string $key) use ($wpdb): string {
            return (string) $wpdb->get_var($wpdb->prepare("SELECT autoload FROM {$wpdb->options} WHERE option_name = %s", $key));
        };
        // WordPress writes `yes` before 6.6 and `on` from 6.6 for an explicit true.
        $autoloaded = ['yes', 'on'];
        try {
            // A fresh install seeds the marker at the latest version, autoloaded.
            (new Fixtures\MigrationLeaseFixture($prefix))->sync(true);
            self::assertSame('1', get_option($prefix . '_schema'));
            self::assertContains($autoload($prefix . '_schema'), $autoloaded, 'sync() reads the marker on every request, so a fresh install stores it autoloaded.');

            // An upgrade from before the marker advances it, still autoloaded.
            delete_option($prefix . '_schema');
            (new Fixtures\MigrationLeaseFixture($prefix))->sync(false);
            self::assertSame('1', get_option($prefix . '_schema'));
            self::assertContains($autoload($prefix . '_schema'), $autoloaded, 'An advanced marker stays autoloaded.');

            // The real markers of both plugins on this site.
            foreach (['elemacy_schema_version', 'elemacy_pro_schema_version'] as $key) {
                if (false !== get_option($key)) {
                    self::assertContains($autoload($key), $autoloaded, $key . ' is autoloaded.');
                }
            }
        } finally {
            foreach (['_schema', '_counter', '_schema_lock'] as $suffix) {
                delete_option($prefix . $suffix);
            }
        }
    }
}
