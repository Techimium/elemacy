<?php

namespace Elemacy\Tests\Integration;

use Elemacy\Core\Constants\OptionKeys;
use Elemacy\Core\Hooks;
use Elemacy\Core\Migrator;
use Elemacy\Core\Multisite\SiteBatchIterator;
use Elemacy\Core\SiteInstaller;

require_once __DIR__ . '/IntegrationTestCase.php';

/**
 * Which release a site last ran (openspec core/cache-and-schema-lifecycle):
 * stored from the first request on, announced once when it changes, and never
 * mistaken for the schema marker that decides whether migrations are due.
 */
final class ReleaseVersionTest extends IntegrationTestCase
{
    private const SCHEMA = 'elemacy_release_fixture_schema';

    /** @var mixed */
    private $stored;
    /** @var array<int, array{0: string, 1: string}> */
    private array $announced = [];
    /** @var bool[] */
    private array $scheduled = [];
    private SiteInstaller $installer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->stored = get_option(OptionKeys::DB_VERSION);
        delete_option(OptionKeys::DB_VERSION);
        delete_option(self::SCHEMA);
        add_action(Hooks::VERSION_UPDATED_ACTION, [$this, 'record_update'], 10, 2);

        $migrator = new class (self::SCHEMA, $this->scheduled) extends Migrator {
            private string $key;
            private array $scheduled;

            public function __construct(string $key, array &$scheduled)
            {
                $this->key = $key;
                $this->scheduled = &$scheduled;
            }

            protected function option_key(): string
            {
                return $this->key;
            }

            public function schedule(bool $is_fresh_install): void
            {
                $this->scheduled[] = $is_fresh_install;
            }
        };
        $this->installer = new SiteInstaller(new SiteBatchIterator(), $migrator);
    }

    protected function tearDown(): void
    {
        remove_action(Hooks::VERSION_UPDATED_ACTION, [$this, 'record_update']);
        delete_option(self::SCHEMA);
        delete_option(OptionKeys::DB_VERSION);
        if (false !== $this->stored) {
            update_option(OptionKeys::DB_VERSION, $this->stored, true);
        }
        parent::tearDown();
    }

    public function record_update(string $from, string $to): void
    {
        $this->announced[] = [$from, $to];
    }

    public function testANewSiteStoresTheVersionWithoutAnnouncingAnUpdate(): void
    {
        $this->installer->sync_version();

        self::assertSame(ELEMACY_VERSION, get_option(OptionKeys::DB_VERSION));
        self::assertSame([], $this->announced);
        self::assertSame([true], $this->scheduled);
    }

    public function testAnUpdateIsStoredAndAnnouncedOnceOverSeveralRequests(): void
    {
        update_option(OptionKeys::DB_VERSION, '0.9.0');
        update_option(self::SCHEMA, '0.9.0');

        for ($request = 0; $request < 3; ++$request) {
            $this->installer->sync_version();
        }

        self::assertSame([['0.9.0', ELEMACY_VERSION]], $this->announced);
        self::assertSame(ELEMACY_VERSION, get_option(OptionKeys::DB_VERSION));
        self::assertSame([false, false, false], $this->scheduled);
    }

    public function testASiteWhoseFirstRequestEndedBeforeTheSchemaMarkerIsStillAFreshInstall(): void
    {
        $this->installer->sync_version();
        $this->installer->sync_version();

        self::assertSame([true, true], $this->scheduled);
        self::assertSame([], $this->announced);
    }

    public function testThisSiteRecordsItsVersionByItself(): void
    {
        self::assertSame(ELEMACY_VERSION, $this->stored, 'A site that has served requests has its version stored.');
    }
}
