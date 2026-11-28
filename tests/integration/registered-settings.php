<?php

namespace Elemacy\Tests\Integration;

use Elemacy\Tests\Integration\Fixtures\RegisteredSettings;

require_once __DIR__ . '/IntegrationTestCase.php';
require_once __DIR__ . '/fixtures/RegisteredSettings.php';

/**
 * Elementor saves every widget, tag, document and injected control setting
 * inside each page, under the control's name, and stores nothing for a value
 * equal to its default. So a renamed or removed setting orphans saved data and
 * a changed default silently changes every saved page (CONTRACTS.md: "Released
 * defaults are frozen too"). This pins the name and default of every one of
 * them for each plugin: `registered-settings-free.json` and, while Pro and
 * ACF Pro are active, `registered-settings-pro.json`. What is collected, and
 * how site-dependent defaults are normalised, is in fixtures/RegisteredSettings.php.
 *
 * The loop, popup, form and nav menu fixtures stay: they also pin select
 * choices and card row fields, which this one does not.
 */
final class RegisteredSettingsTest extends IntegrationTestCase
{
    private const FIXTURES = [
        'free' => __DIR__ . '/fixtures/registered-settings-free.json',
        'pro' => __DIR__ . '/fixtures/registered-settings-pro.json',
    ];

    private const WRITE = 'ELEMACY_WRITE_REGISTERED_SETTINGS';

    /** @return array<int, array> */
    private function current(): array
    {
        return RegisteredSettings::collect($this->documents);
    }

    /** @return array<int, array> */
    private function owned(array $entries, string $owner): array
    {
        return array_values(array_filter($entries, static function (array $entry) use ($owner): bool {
            return $entry['owner'] === $owner;
        }));
    }

    /** @return array<int, array> */
    private function pinned(string $owner): array
    {
        self::assertFileExists(self::FIXTURES[$owner], "The $owner registered-settings fixture is missing. Generate it (see this class's regenerate test), then review it.");
        $frozen = json_decode((string) file_get_contents(self::FIXTURES[$owner]), true, 512, JSON_THROW_ON_ERROR);

        return $frozen['settings'];
    }

    /**
     * Changing or removing a pinned setting needs a migration that writes the
     * old value into saved pages, then a deliberate regeneration. Run it in the
     * full profile, so every conditional setting is registered: Free, Pro, ACF
     * Pro and WooCommerce active. It writes both fixtures; review the diff by hand.
     *
     *     ELEMACY_WRITE_REGISTERED_SETTINGS=1 php tests/integration/run.php --filter RegisteredSettingsTest::testRegenerateFixtures
     */
    public function testRegenerateFixtures(): void
    {
        if (!getenv(self::WRITE)) {
            self::markTestSkipped('Set ' . self::WRITE . '=1 to regenerate the registered-settings fixtures.');
        }

        $missing = [];
        if (!class_exists(\ElemacyPro\Core\ElemacyPro::class)) {
            $missing[] = 'Elemacy Pro (setup.py --with-pro)';
        }
        if (!function_exists('acf_get_options_pages')) {
            $missing[] = 'ACF Pro (setup.py --acf-plugin <advanced-custom-fields-pro>)';
        }
        if (!class_exists('WooCommerce')) {
            $missing[] = 'WooCommerce (see the integration env recipe)';
        }
        self::assertSame([], $missing, 'A fixture written without these active would leave their settings unpinned.');

        $current = $this->current();
        foreach (self::FIXTURES as $owner => $path) {
            file_put_contents($path, RegisteredSettings::encode($this->owned($current, $owner)));
        }
        self::markTestSkipped('Wrote ' . implode(' and ', self::FIXTURES) . '; review them, then run again without ' . self::WRITE . '.');
    }

    public function testEveryFreeSettingIsPinned(): void
    {
        $this->skip_while_writing();
        $current = $this->owned($this->current(), 'free');

        self::assertNotSame([], $current, 'No Elemacy setting was found; the collection is broken.');
        self::assertSame([], self::differences($current, $this->pinned('free')), 'Free settings differ from registered-settings-free.json.');
    }

    /** @group requires-acf-pro */
    public function testEveryProSettingIsPinned(): void
    {
        $this->skip_while_writing();
        if (!class_exists(\ElemacyPro\Core\ElemacyPro::class)) {
            self::markTestSkipped('Elemacy Pro is not active.');
        }
        if (!function_exists('acf_get_options_pages')) {
            self::markTestSkipped('ACF Pro is not active; Pro\'s repeater source registers its settings only with it.');
        }
        $current = $this->owned($this->current(), 'pro');

        self::assertNotSame([], $current, 'No Pro setting was found; the collection is broken.');
        self::assertSame([], self::differences($current, $this->pinned('pro')), 'Pro settings differ from registered-settings-pro.json.');

        // A renamed Pro setting is caught the same way as a Free one.
        $renamed = $current;
        $first = array_keys($renamed)[0];
        $renamed[$first]['setting'] .= '_renamed';
        $messages = self::differences($renamed, $this->pinned('pro'));
        self::assertCount(2, $messages, 'A renamed Pro setting is one pinned setting gone and one new unpinned one.');
        self::assertStringContainsString('no longer registered', implode("\n", $messages));
        self::assertStringContainsString('is not pinned', implode("\n", $messages));
    }

    /** A default that varies by time or order would make the pin flap. */
    public function testTheCollectionIsRepeatable(): void
    {
        $this->skip_while_writing();
        $first = $this->current();
        $keys = array_map([RegisteredSettings::class, 'key'], $first);

        self::assertSame(array_values(array_unique($keys)), $keys, 'Two registrations share one owner, kind, subject and setting.');
        self::assertSame($first, $this->current(), 'A setting default changed between two collections: normalise it in RegisteredSettings::normalise() or pin something stable.');
    }

    /**
     * The comparison, run on the real current settings with the edits
     * the contract promises to catch: a renamed Search setting, a changed
     * dynamic tag default, a flipped responsive flag and a new unpinned control.
     */
    public function testRenamedChangedAndUnpinnedSettingsAreCaught(): void
    {
        $this->skip_while_writing();
        $pinned = $this->pinned('free');
        $current = $this->owned($this->current(), 'free');
        self::assertSame([], self::differences($current, $pinned), 'The comparison must start clean.');

        $search = array_keys(array_filter($current, static function (array $entry): bool {
            return 'widget' === $entry['kind'] && 'elemacy-search' === $entry['subject'];
        }));
        self::assertNotSame([], $search, 'The Search widget must contribute settings.');
        $renamed = $current;
        $renamed[$search[0]]['setting'] .= '_renamed';
        $messages = self::differences($renamed, $pinned);
        self::assertCount(2, $messages, 'A rename is one pinned setting gone and one new unpinned one.');
        self::assertStringContainsString('no longer registered', implode("\n", $messages));
        self::assertStringContainsString('is not pinned', implode("\n", $messages));

        $tags = array_keys(array_filter($current, static function (array $entry): bool {
            return 'tag' === $entry['kind'];
        }));
        self::assertNotSame([], $tags, 'The dynamic tags must contribute settings.');
        $changed = $current;
        $changed[$tags[0]]['default'] = ['changed' => $changed[$tags[0]]['default']];
        $messages = self::differences($changed, $pinned);
        self::assertCount(1, $messages);
        self::assertStringContainsString('default changed from', $messages[0]);

        $flipped = $current;
        $flipped[0]['responsive'] = empty($flipped[0]['responsive']);
        if (!$flipped[0]['responsive']) {
            unset($flipped[0]['responsive']);
        }
        $messages = self::differences($flipped, $pinned);
        self::assertCount(1, $messages, 'Turning a responsive flag on or off is caught.');
        self::assertStringContainsString('responsive changed from', $messages[0]);

        $added = $current;
        $added[] = ['owner' => 'free', 'kind' => 'injected', 'subject' => 'widget:heading', 'setting' => 'elemacy_unpinned_control', 'default' => ''];
        $messages = self::differences($added, $pinned);
        self::assertCount(1, $messages);
        self::assertStringContainsString('elemacy_unpinned_control', $messages[0]);
        self::assertStringContainsString('is not pinned', $messages[0]);
    }

    /** The custom CSS control is injected into elements and page settings, so it must be among the pins. */
    public function testTheInjectedCustomCssControlIsCollected(): void
    {
        $this->skip_while_writing();
        $found = array_filter($this->current(), static function (array $entry): bool {
            return 'injected' === $entry['kind'] && 'elemacy_custom_css' === $entry['setting'];
        });
        $subjects = array_column($found, 'subject');

        self::assertContains('widget:heading', $subjects);
        self::assertContains('document:wp-page', $subjects);
    }

    private function skip_while_writing(): void
    {
        if (getenv(self::WRITE)) {
            self::markTestSkipped('Regenerating ' . self::WRITE . '; comparisons run afterwards.');
        }
    }

    /**
     * @param array<int, array> $current Settings as registered now.
     * @param array<int, array> $pinned  Settings as pinned in the fixture.
     * @return string[] What differs, one sentence each.
     */
    private static function differences(array $current, array $pinned): array
    {
        $export = static function ($value): string {
            return (string) wp_json_encode($value);
        };
        $now = [];
        foreach ($current as $entry) {
            $now[RegisteredSettings::key($entry)] = $entry;
        }
        $problems = [];

        foreach ($pinned as $entry) {
            $key = RegisteredSettings::key($entry);
            if (isset($now[$key])) {
                continue;
            }
            // A setting of a conditional widget or tag exists only while its plugin does.
            if (RegisteredSettings::requirement_met((string) ($entry['requires'] ?? ''))) {
                $problems[] = "$key: pinned setting is no longer registered; saved pages still hold it. Restore it, or ship a migration.";
            }
        }
        $pinned_keys = [];
        foreach ($pinned as $entry) {
            $pinned_keys[RegisteredSettings::key($entry)] = $entry;
        }
        foreach ($now as $key => $entry) {
            if (!isset($pinned_keys[$key])) {
                $problems[] = "$key: new setting (default " . $export($entry['default']) . ') is not pinned. Regenerate registered-settings-' . $entry['owner'] . '.json and review it.';
            } elseif ($export($pinned_keys[$key]['default']) !== $export($entry['default'])) {
                $problems[] = "$key: default changed from " . $export($pinned_keys[$key]['default']) . ' to ' . $export($entry['default']) . '. Saved pages rely on it: ship a migration, or restore it.';
            }
            if (isset($pinned_keys[$key]) && !empty($pinned_keys[$key]['responsive']) !== !empty($entry['responsive'])) {
                $problems[] = "$key: responsive changed from " . $export(!empty($pinned_keys[$key]['responsive'])) . ' to ' . $export(!empty($entry['responsive'])) . '. Saved pages hold per-device values of it: ship a migration, or restore it.';
            }
        }
        sort($problems, SORT_STRING);

        return $problems;
    }
}
