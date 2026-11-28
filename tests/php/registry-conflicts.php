<?php

/**
 * A refused registration never stops the request: the entry already registered
 * keeps being served, a developer notice is raised, and later registrations go
 * through. Included by run.php, whose fixture classes this file reuses.
 */

use Elemacy\Conditions\ConditionManager;
use Elemacy\Loop\Address\AddressStepResolverRegistry;
use Elemacy\Loop\Contracts\AddressStepResolverInterface;
use Elemacy\Loop\LoopDataSourceRegistry;
use Elemacy\Modules\Popups\Services\RuleManager;
use Elemacy\Modules\Popups\Services\TriggerManager;
use Elemacy\TemplateLibrary\TypeDefinition;
use Elemacy\TemplateLibrary\TypeRegistry;

final class RegistryConflictStepResolver implements AddressStepResolverInterface
{
    private string $kind;
    private string $label;

    public function __construct(string $kind, string $label)
    {
        $this->kind  = $kind;
        $this->label = $label;
    }

    public function get_kind(): string
    {
        return $this->kind;
    }

    public function resolve(\Elemacy\Loop\Address\AddressStep $step, ?\Elemacy\Loop\Contracts\LoopItemInterface $parent): ?\Elemacy\Loop\Contracts\LoopItemInterface
    {
        return null;
    }

    public function fingerprint(\Elemacy\Loop\Contracts\LoopItemInterface $item): ?string
    {
        return $this->label;
    }
}

/**
 * Runs one registry through the same collision: a first real entry, a second
 * distinct entry under the same identifier, then a third under a free one.
 *
 * @param callable $register  fn(object $entry): void
 * @param callable $get       fn(string $identifier): ?object
 */
$registry_conflict = static function (callable $register, callable $get, object $first, object $second, object $third, string $taken, string $free): bool {
    $GLOBALS['__doing_it_wrong'] = [];

    $register($first);
    $register($second);
    $register($third);

    $notices = $GLOBALS['__doing_it_wrong'];
    $GLOBALS['__doing_it_wrong'] = [];

    return $get($taken) === $first
        && $get($free) === $third
        && 1 === count($notices)
        && false !== strpos($notices[0], $taken)
        && false !== strpos($notices[0], get_class($first))
        && false !== strpos($notices[0], get_class($second));
};

check('ConditionManager keeps the first condition, warns and carries on when a second claims its name', static function () use ($registry_conflict) {
    $registry = new ConditionManager();

    return $registry_conflict(
        static function ($entry) use ($registry) {
            $registry->register($entry);
        },
        static fn (string $name) => $registry->get($name),
        new FixedCondition('conflict/condition', true),
        new FixedCondition('conflict/condition', false),
        new FixedCondition('conflict/other', true),
        'conflict/condition',
        'conflict/other'
    );
});

check('RuleManager keeps the first rule, warns and carries on when a second claims its name', static function () use ($registry_conflict) {
    $registry = new RuleManager();

    return $registry_conflict(
        static function ($entry) use ($registry) {
            $registry->register($entry);
        },
        static fn (string $name) => $registry->get($name),
        new NamedFixtureRule('conflict/rule', 'A'),
        new NamedFixtureRule('conflict/rule', 'B'),
        new NamedFixtureRule('conflict/other-rule', 'C'),
        'conflict/rule',
        'conflict/other-rule'
    );
});

check('TriggerManager keeps the first trigger, warns and carries on when a second claims its name', static function () use ($registry_conflict) {
    $registry = new TriggerManager();

    return $registry_conflict(
        static function ($entry) use ($registry) {
            $registry->register($entry);
        },
        static fn (string $name) => $registry->get($name),
        new NamedFixtureTrigger('conflict/trigger', 'A'),
        new NamedFixtureTrigger('conflict/trigger', 'B'),
        new NamedFixtureTrigger('conflict/other-trigger', 'C'),
        'conflict/trigger',
        'conflict/other-trigger'
    );
});

check('LoopDataSourceRegistry keeps the first source, warns and carries on when a second claims its key', static function () use ($registry_conflict) {
    $registry = new LoopDataSourceRegistry();

    return $registry_conflict(
        static function ($entry) use ($registry) {
            $registry->register($entry);
        },
        static fn (string $key) => $registry->get($key),
        new FixedLoopDataSource('conflict-source'),
        new ConflictingFixedLoopDataSource('conflict-source'),
        new FixedLoopDataSource('conflict-other-source'),
        'conflict-source',
        'conflict-other-source'
    );
});

check('AddressStepResolverRegistry keeps the first resolver, warns and carries on when a second claims its kind', static function () use ($registry_conflict) {
    $registry = new AddressStepResolverRegistry();

    return $registry_conflict(
        static function ($entry) use ($registry) {
            $registry->register($entry);
        },
        static fn (string $kind) => $registry->get($kind),
        new RegistryConflictStepResolver('conflict_kind', 'A'),
        new RegistryConflictStepResolver('conflict_kind', 'B'),
        new RegistryConflictStepResolver('conflict_other', 'C'),
        'conflict_kind',
        'conflict_other'
    );
});

check('TypeRegistry keeps the first type, warns and carries on when a second claims its name', static function () use ($registry_conflict) {
    $registry = new TypeRegistry();

    return $registry_conflict(
        static function ($entry) use ($registry) {
            $registry->register($entry);
        },
        static fn (string $name) => $registry->get($name),
        new TypeDefinition('conflict/type', 'A', 'block', 'fixture-extension'),
        new TypeDefinition('conflict/type', 'B', 'block', 'fixture-extension'),
        new TypeDefinition('conflict/other-type', 'C', 'block', 'fixture-extension'),
        'conflict/type',
        'conflict/other-type'
    );
});

check('a reserved identifier is refused with a notice instead of an exception, and the registry stays usable', static function () {
    $GLOBALS['__doing_it_wrong'] = [];

    $registry = new ConditionManager();
    $registry->register(new FixedCondition('type', true));
    $registry->register(new FixedCondition('conflict/after-reserved', true));

    $notices = $GLOBALS['__doing_it_wrong'];
    $GLOBALS['__doing_it_wrong'] = [];

    return null === $registry->get('type')
        && null !== $registry->get('conflict/after-reserved')
        && 1 === count($notices)
        && false !== strpos($notices[0], 'reserved');
});

check('a placeholder arriving after the real implementation is refused with a notice that names it as a stand-in', static function () {
    $GLOBALS['__doing_it_wrong'] = [];

    $registry = new ConditionManager();
    $real     = new FixedCondition('mock/locked', true);
    $registry->register($real);
    $registry->register(new FixedMockCondition());

    $notices = $GLOBALS['__doing_it_wrong'];
    $GLOBALS['__doing_it_wrong'] = [];

    return $registry->get('mock/locked') === $real
        && $registry->get_availability('mock/locked')->is_available()
        && 1 === count($notices)
        && false !== strpos($notices[0], 'stand-in');
});

check('a real implementation still replaces a placeholder, and an identical re-registration is silent', static function () {
    $GLOBALS['__doing_it_wrong'] = [];

    $registry = new ConditionManager();
    $registry->register(new FixedMockCondition());
    $registry->register(new FixedCondition('mock/locked', true));
    $registry->register(new FixedCondition('mock/locked', true));

    $notices = $GLOBALS['__doing_it_wrong'];
    $GLOBALS['__doing_it_wrong'] = [];

    return $registry->get('mock/locked') instanceof FixedCondition && [] === $notices;
});
