<?php

namespace Elemacy\Widgets;

defined('ABSPATH') || exit;

use Elemacy\Core\Hooks;
use Elemacy\Core\ModuleManager;
use Elemacy\Elementor\Support\CoreWidgetClass;
use Elemacy\Http\Exceptions\NotFoundException;
use Elemacy\Integrations\Acf\AcfRepeaterResolver;
use Elemacy\Support\Utils;
use Elemacy\Widgets\DTO\WidgetDTO;
use Elemacy\Widgets\Services\WidgetSettings;

/**
 * The one list of widgets: the platform's own (Config/widgets.php), then the
 * widgets of every active module (Module::get_widgets()), then add-ons through
 * Hooks::WIDGETS_REGISTER_FILTER. Elementor registration and the Widgets
 * screen both read it, so a widget is listed exactly when it can be
 * registered.
 *
 * @since 1.0.0
 */
class WidgetRegistry
{
    /**
     * Owner of the platform's own widgets, and of add-on entries that name none.
     *
     * @since 1.0.0
     */
    public const PLATFORM_OWNER = 'widgets';

    /**
     * Module manager that supplies the widgets of active modules.
     *
     * @since 1.0.0
     *
     * @var ModuleManager
     */
    private ModuleManager $modules;

    /**
     * Stored on and off switches of the widgets.
     *
     * @since 1.0.0
     *
     * @var WidgetSettings
     */
    private WidgetSettings $settings;

    /**
     * Stores the module manager and widget settings.
     *
     * @since 1.0.0
     */
    public function __construct(ModuleManager $modules, WidgetSettings $settings)
    {
        $this->modules  = $modules;
        $this->settings = $settings;
    }

    /**
     * Every widget whose owner is available and whose runtime requirements
     * (e.g. ACF) are met, each with its `owner`.
     *
     * @since 1.0.0
     *
     * @return array<int, array<string, mixed>>
     */
    public function get_available_widgets(): array
    {
        $widgets = [];

        foreach (require Utils::get_plugin_path('src/Widgets/Config/widgets.php') as $widget) {
            $widgets[] = array_merge($widget, ['owner' => self::PLATFORM_OWNER]);
        }

        foreach ($this->modules->get_active_modules() as $name => $module) {
            foreach ($module->get_widgets() as $widget) {
                $widgets[] = array_merge($widget, ['owner' => $name]);
            }
        }

        /**
         * Filters the list of widget definitions, so add-ons can add their own.
         *
         * @since 1.0.0
         */
        $widgets = (array) apply_filters(Hooks::WIDGETS_REGISTER_FILTER, $widgets);

        $available = [];

        foreach ($widgets as $widget) {
            if (is_array($widget) && $this->meets_requirements($widget)) {
                $available[] = $widget + ['owner' => self::PLATFORM_OWNER];
            }
        }

        return $available;
    }

    /**
     * Registers every available, switched-on widget with Elementor.
     *
     * @since 1.0.0
     *
     * @param \Elementor\Widgets_Manager $widgets_manager
     */
    public function register_with_elementor($widgets_manager): void
    {
        foreach ($this->get_available_widgets() as $widget) {
            if ($this->settings->is_enabled($widget['name'])) {
                $class = $widget['class'];
                $widgets_manager->register(new $class());
            }
        }
    }

    /**
     * Adds the Elemacy category to Elementor's widget panel.
     *
     * @since 1.0.0
     *
     * @param \Elementor\Elements_Manager $elements_manager
     */
    public function register_category($elements_manager): void
    {
        $elements_manager->add_category(
            'elemacy',
            [
                'title' => esc_html__('Elemacy', 'elemacy'),
                'icon' => 'fa fa-plug',
            ]
        );
    }

    /**
     * Every available widget with its switch, for the Widgets screen.
     *
     * @since 1.0.0
     *
     * @return WidgetDTO[]
     */
    public function get_all_widgets(): array
    {
        $widgets = [];

        foreach ($this->get_available_widgets() as $widget) {
            $dto = new WidgetDTO();
            $dto->name = $widget['name'];
            $dto->title = $widget['title'];
            $dto->icon = $widget['icon'];
            $dto->description = (string) ($widget['description'] ?? '');
            $dto->class = $widget['class'];
            $dto->is_enabled = $this->settings->is_enabled($widget['name']);
            $widgets[] = $dto;
        }

        return $widgets;
    }

    /**
     * Switches one available widget on or off.
     *
     * @since 1.0.0
     *
     * @param string $name   The widget name.
     * @param string $action Either `enable` or `disable`.
     * @throws NotFoundException If no available widget matches `$name`.
     */
    public function toggle_widget(string $name, string $action): void
    {
        if (!in_array($name, array_column($this->get_available_widgets(), 'name'), true)) {
            throw new NotFoundException(esc_html__('Widget not found', 'elemacy'));
        }

        $this->settings->set_enabled($name, $action === 'enable');
    }

    /**
     * `requires` names a plugin the widget needs ('acf'). `extends` names the
     * Elementor class the widget is built on: Elementor retires its own
     * widgets over time, and loading a widget whose parent class is gone
     * would be a fatal error on every request, so it is left out instead.
     * Elementor loads its widget classes lazily, so the check goes through
     * CoreWidgetClass rather than a plain class_exists().
     *
     * @since 1.0.0
     *
     * @param array<string, mixed> $widget The widget config entry.
     */
    private function meets_requirements(array $widget): bool
    {
        $extends = $widget['extends'] ?? null;

        if (is_string($extends) && '' !== $extends && !CoreWidgetClass::exists($extends)) {
            return false;
        }

        if (($widget['requires'] ?? null) === 'acf') {
            return AcfRepeaterResolver::is_acf_active();
        }

        return true;
    }
}
