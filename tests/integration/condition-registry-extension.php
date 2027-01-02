<?php

namespace Elemacy\Tests\Integration;

use Elemacy\Conditions\ConditionEvaluator;
use Elemacy\Conditions\ConditionManager;
use Elemacy\Conditions\DTO\ConditionRuleDTO;

require_once __DIR__ . '/IntegrationTestCase.php';

/**
 * Registries expose supported values/availability to consumers, and a test
 * extension can add a supported feature without editing any central consumer. fixtures/mu-plugins/condition-registry-
 * extension.php registers `elemacy_fixture/registered_condition` purely
 * through the public Hooks::CONDITIONS_REGISTER_ACTION hook — the exact
 * mechanism elemacy-pro's real ProConditions.php uses — with no change to
 * ConditionManager, ConditionEvaluator or ConditionsBootstrap.
 *
 * Also verifies RegistryIdentifierGuard: a reserved identifier and a
 * genuinely conflicting duplicate registration are both refused with a
 * developer notice and never an exception, so a clash between two plugins
 * cannot stop a request, while the fixture's own real registration above was
 * accepted.
 */
final class ConditionRegistryExtensionTest extends IntegrationTestCase
{
    public function testExtensionRegisteredConditionIsAvailableWithNoCentralFileEdited(): void
    {
        $availability = ConditionManager::instance()->get_availability('elemacy_fixture/registered_condition');

        self::assertTrue($availability->is_available(), 'The mu-plugin fixture must have registered this condition through the public hook alone.');
    }

    public function testExtensionRegisteredConditionParticipatesInEvaluationLikeAnyBuiltInCondition(): void
    {
        $matches = ConditionEvaluator::instance()->evaluate([
            ConditionRuleDTO::from_array(['type' => 'elemacy_fixture/registered_condition', 'operator' => 'include']),
        ]);

        self::assertTrue($matches, 'ConditionEvaluator must run the extension condition exactly like a built-in one.');
    }

    /**
     * Runs $register and returns the incorrect-usage notices it raised, with
     * WordPress's own error trigger silenced so a notice is not a test error.
     *
     * @return string[]
     */
    private function notices_from(callable $register): array
    {
        $notices = [];
        $record  = static function ($function_name, $message) use (&$notices): void {
            $notices[] = (string) $message;
        };

        add_action('doing_it_wrong_run', $record, 10, 2);
        add_filter('doing_it_wrong_trigger_error', '__return_false');

        try {
            $register();
        } finally {
            remove_action('doing_it_wrong_run', $record, 10);
            remove_filter('doing_it_wrong_trigger_error', '__return_false');
        }

        return $notices;
    }

    public function testRegisteringTheReservedIdentifierTypeIsRefused(): void
    {
        $registry = new ConditionManager();

        $notices = $this->notices_from(static function () use ($registry): void {
            $registry->register(new class extends \Elemacy\Conditions\BaseCondition {
            public function get_name(): string
            {
                return 'type';
            }

            public function get_type(): string
            {
                return 'general';
            }

            public function get_label(): string
            {
                return 'Reserved';
            }

            public function check(ConditionRuleDTO $rule): bool
            {
                return true;
            }
            });
        });

        self::assertNull($registry->get('type'), 'A reserved identifier must not be registered.');
        self::assertCount(1, $notices);
        self::assertStringContainsString('reserved', $notices[0]);
    }

    public function testTwoDistinctImplementationsCannotSilentlyClaimTheSameConditionName(): void
    {
        $registry = new ConditionManager();
        $first    = new class extends \Elemacy\Conditions\BaseCondition {
            public function get_name(): string
            {
                return 'elemacy_fixture/collision_condition';
            }

            public function get_type(): string
            {
                return 'general';
            }

            public function get_label(): string
            {
                return 'First';
            }

            public function check(ConditionRuleDTO $rule): bool
            {
                return true;
            }
        };
        $second = new class extends \Elemacy\Conditions\BaseCondition {
            public function get_name(): string
            {
                return 'elemacy_fixture/collision_condition';
            }

            public function get_type(): string
            {
                return 'general';
            }

            public function get_label(): string
            {
                return 'Second, unrelated implementation';
            }

            public function check(ConditionRuleDTO $rule): bool
            {
                return false;
            }
        };
        $third = new class extends \Elemacy\Conditions\BaseCondition {
            public function get_name(): string
            {
                return 'elemacy_fixture/registered_after_collision';
            }

            public function get_type(): string
            {
                return 'general';
            }

            public function get_label(): string
            {
                return 'Registered after the refused one';
            }

            public function check(ConditionRuleDTO $rule): bool
            {
                return true;
            }
        };

        $notices = $this->notices_from(static function () use ($registry, $first, $second, $third): void {
            $registry->register($first);
            $registry->register($second);
            $registry->register($third);
        });

        self::assertSame($first, $registry->get('elemacy_fixture/collision_condition'), 'The first implementation must keep the name.');
        self::assertSame($third, $registry->get('elemacy_fixture/registered_after_collision'), 'A registration after a refused one must still go through.');
        self::assertCount(1, $notices, 'The clash must be reported once, as a developer notice.');
        self::assertStringContainsString('elemacy_fixture/collision_condition', $notices[0]);
    }
}
