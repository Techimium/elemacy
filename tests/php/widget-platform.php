<?php

/**
 * The widget platform: one widget list built from the platform's own widgets,
 * each active module's get_widgets() and the add-on filter; a module switch
 * and a widget switch combine. Required by run.php.
 */

use Elemacy\Core\Constants\OptionKeys;
use Elemacy\Core\Module;
use Elemacy\Core\ModuleManager;
use Elemacy\Widgets\Services\WidgetSettings;
use Elemacy\Widgets\WidgetRegistry;

/** A widget class the fake widgets manager can instantiate without Elementor. */
final class FixturePlatformWidget
{
}

/** A module that ships one widget and is active only when always-active. */
final class FixtureWidgetModule extends Module
{
    private string $name;
    private bool $active;

    public function __construct(string $name, bool $active)
    {
        $this->name = $name;
        $this->active = $active;
    }

    public function get_name(): string
    {
        return $this->name;
    }

    public function get_title(): string
    {
        return $this->name;
    }

    public function get_icon(): string
    {
        return '';
    }

    public function get_description(): string
    {
        return '';
    }

    public function is_always_active(): bool
    {
        return $this->active;
    }

    public function boot(): void
    {
    }

    public function get_widgets(): array
    {
        return [['name' => 'elemacy-' . $this->name . '-widget', 'title' => $this->name, 'icon' => '', 'class' => FixturePlatformWidget::class]];
    }
}

/** Collects what the platform hands Elementor's widgets manager. */
final class FixtureWidgetsManager
{
    /** @var object[] */
    public array $registered = [];

    public function register(object $widget): void
    {
        $this->registered[] = $widget;
    }
}

$widget_platform_registry = static function (): WidgetRegistry {
    delete_option(OptionKeys::ACTIVE_MODULES);
    $manager = new ModuleManager();
    $manager->register(new FixtureWidgetModule('fixture-on', true));
    $manager->register(new FixtureWidgetModule('fixture-off', false));
    $manager->init_modules();

    return new WidgetRegistry($manager, new WidgetSettings());
};

check('WidgetRegistry lists the platform widgets and each active module\'s widgets with their owner, and leaves out an inactive module\'s', static function () use ($widget_platform_registry) {
    delete_option('elemacy_widgets');
    $owners = array_column($widget_platform_registry()->get_available_widgets(), 'owner', 'name');

    return ($owners['elemacy-site-logo'] ?? null) === WidgetRegistry::PLATFORM_OWNER
        && ($owners['elemacy-fixture-on-widget'] ?? null) === 'fixture-on'
        && !isset($owners['elemacy-fixture-off-widget']);
});

check('WidgetRegistry registers with Elementor only switched-on widgets of available owners, and a widget switch survives its module being off', static function () use ($widget_platform_registry) {
    delete_option('elemacy_widgets');
    $settings = new WidgetSettings();
    $registry = $widget_platform_registry();

    foreach ($registry->get_available_widgets() as $widget) {
        $settings->set_enabled($widget['name'], false);
    }
    $settings->set_enabled('elemacy-fixture-on-widget', true);
    $settings->set_enabled('elemacy-fixture-off-widget', false);

    $elementor = new FixtureWidgetsManager();
    $registry->register_with_elementor($elementor);
    $listed = array_column(array_map(static fn ($dto) => (array) $dto, $registry->get_all_widgets()), 'is_enabled', 'name');
    $stored = (array) get_option('elemacy_widgets', []);
    delete_option('elemacy_widgets');

    return 1 === count($elementor->registered)
        && $elementor->registered[0] instanceof FixturePlatformWidget
        && true === ($listed['elemacy-fixture-on-widget'] ?? null)
        && false === ($listed['elemacy-search'] ?? null)
        && !isset($listed['elemacy-fixture-off-widget'])
        && false === $stored['elemacy-fixture-off-widget'];
});

check('WidgetRegistry::toggle_widget() refuses a widget whose owner is not available', static function () use ($widget_platform_registry) {
    try {
        $widget_platform_registry()->toggle_widget('elemacy-fixture-off-widget', 'disable');
    } catch (\Elemacy\Http\Exceptions\NotFoundException $error) {
        return true;
    }

    return false;
});

check('WidgetRegistry leaves out a widget built on an Elementor class the installed Elementor no longer ships, without loading the widget\'s class', static function () use ($widget_platform_registry) {
    delete_option('elemacy_widgets');

    $entries = static function (array $widgets): array {
        $widgets[] = ['name' => 'elemacy-fixture-orphan', 'title' => 'Orphan', 'icon' => '', 'class' => 'Elemacy\\Tests\\NeverLoadedOrphanWidget', 'extends' => 'Elementor\\Fixture_Removed_Widget'];
        $widgets[] = ['name' => 'elemacy-fixture-based', 'title' => 'Based', 'icon' => '', 'class' => FixturePlatformWidget::class, 'extends' => FixtureWidgetsManager::class];

        return $widgets;
    };

    add_filter(\Elemacy\Core\Hooks::WIDGETS_REGISTER_FILTER, $entries);

    try {
        $names = array_column($widget_platform_registry()->get_available_widgets(), 'name');
    } finally {
        remove_all_actions(\Elemacy\Core\Hooks::WIDGETS_REGISTER_FILTER);
    }

    return !in_array('elemacy-fixture-orphan', $names, true)
        && in_array('elemacy-fixture-based', $names, true)
        && !class_exists('Elemacy\\Tests\\NeverLoadedOrphanWidget', false);
});

check('CoreWidgetClass: before Elementor registers widgets, a not-yet-loaded core widget class counts as present when Elementor ships its file; afterwards only a loaded class counts', static function () {
    $root = sys_get_temp_dir() . '/elemacy-core-widget-' . uniqid('', true) . '/';
    mkdir($root . 'includes/widgets', 0777, true);
    touch($root . 'includes/widgets/image-gallery.php');
    $fired = $GLOBALS['__wp_actions_fired']['elementor/widgets/register'] ?? null;
    unset($GLOBALS['__wp_actions_fired']['elementor/widgets/register']);

    try {
        $before = \Elemacy\Elementor\Support\CoreWidgetClass::exists('Elementor\\Widget_Image_Gallery', $root)
            && \Elemacy\Elementor\Support\CoreWidgetClass::exists('\\Elementor\\Widget_Image_Gallery', $root)
            && !\Elemacy\Elementor\Support\CoreWidgetClass::exists('Elementor\\Widget_Accordion', $root)
            && !\Elemacy\Elementor\Support\CoreWidgetClass::exists('Elemacy\\Tests\\NotAnElementorWidget', $root);
        $GLOBALS['__wp_actions_fired']['elementor/widgets/register'] = 1;
        $after = !\Elemacy\Elementor\Support\CoreWidgetClass::exists('Elementor\\Widget_Image_Gallery', $root)
            && \Elemacy\Elementor\Support\CoreWidgetClass::exists(FixtureWidgetsManager::class, $root);
    } finally {
        if (null === $fired) {
            unset($GLOBALS['__wp_actions_fired']['elementor/widgets/register']);
        } else {
            $GLOBALS['__wp_actions_fired']['elementor/widgets/register'] = $fired;
        }
        unlink($root . 'includes/widgets/image-gallery.php');
        rmdir($root . 'includes/widgets');
        rmdir($root . 'includes');
        rmdir($root);
    }

    return $before && $after;
});

check('every shipped widget built on one of Elementor\'s own widget classes declares that class, so it is skipped when Elementor removes it', static function () {
    $declared = array_column(require \Elemacy\Support\Utils::get_plugin_path('src/Widgets/Config/widgets.php'), 'extends', 'name');

    return 'Elementor\\Widget_Accordion' === ($declared['elemacy-acf-accordion'] ?? null)
        && 'Elementor\\Widget_Icon_List' === ($declared['elemacy-acf-icon-list'] ?? null)
        && 'Elementor\\Widget_Image_Gallery' === ($declared['elemacy-acf-gallery'] ?? null);
});

check('BaseWidget keeps Elementor\'s inner wrapper only while the site has optimized markup off, like Elementor\'s own widgets', static function () {
    $plugin   = \Elementor\Plugin::instance();
    $previous = $plugin->experiments ?? null;
    $widget   = new class extends \Elemacy\Widgets\BaseWidget {
    };

    $with = static function (bool $optimized) use ($plugin, $widget): bool {
        $plugin->experiments = new class ($optimized) {
            private bool $optimized;

            public function __construct(bool $optimized)
            {
                $this->optimized = $optimized;
            }

            public function is_feature_active($feature)
            {
                return 'e_optimized_markup' === $feature && $this->optimized;
            }
        };

        return $widget->has_widget_inner_wrapper();
    };

    try {
        return true === $with(false) && false === $with(true);
    } finally {
        $plugin->experiments = $previous;
    }
});
