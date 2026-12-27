<?php
namespace Elemacy\Modules\ThemeBuilder;

if (!defined('ABSPATH')) {
    exit;
}

use Elemacy\Core\Admin\AdminMenu;
use Elemacy\Core\Admin\DTO\SubMenuDTO;
use Elemacy\Core\Hooks;
use Elemacy\Core\Module;
use Elemacy\Modules\ThemeBuilder\Compatibility\CompatibilityManager;
use Elemacy\Modules\ThemeBuilder\Compatibility\ElementorProLocations;
use Elemacy\Modules\ThemeBuilder\Documents\DocumentManager;
use Elemacy\Modules\ThemeBuilder\Services\LocationRegistry;
use Elemacy\Modules\ThemeBuilder\Services\PagedTemplateGuard;
use Elemacy\Modules\ThemeBuilder\Services\Placement\ThemeBuilderPlacementResolver;
use Elemacy\Modules\ThemeBuilder\Services\ThemeBuilderManager;
use Elemacy\Loop\Placement\PlacementResolverRegistry;
use Elemacy\Support\Utils;
use Elemacy\TemplateLibrary\TypeDefinition;
use Elemacy\TemplateLibrary\TypeRegistry;
use Elemacy\Core\Contracts\ContainerInterface;
use Elemacy\Modules\ThemeBuilder\Contracts\ThemeLocationRegistrarInterface;
use Elemacy\Modules\ThemeBuilder\Contracts\ThemeCompatibilityRegistrarInterface;
use Elemacy\Modules\ThemeBuilder\Contracts\ThemeChromeInterface;

/**
 * Module for header, footer, single, archive, search and 404 templates.
 *
 * @since 1.0.0
 */
class ThemeBuilder extends Module
{
    /**
     * Returns the Theme Builder module's slug.
     *
     * @since 1.0.0
     */
    public function get_name(): string
    {
        return 'theme-builder';
    }

    /**
     * Returns true, as Theme Builder is active by default.
     *
     * @since 1.0.0
     */
    public function is_default_active(): bool
    {
        return true;
    }

    /**
     * Returns the Theme Builder module's title.
     *
     * @since 1.0.0
     */
    public function get_title(): string
    {
        return __('Theme Builder', 'elemacy');
    }

    /**
     * Returns the Theme Builder module's icon name.
     *
     * @since 1.0.0
     */
    public function get_icon(): string
    {
        return 'layers';
    }

    /**
     * Returns the Theme Builder module's description.
     *
     * @since 1.0.0
     */
    public function get_description(): string
    {
        return __('Design headers, footers, archives and other site-wide templates that apply across your theme.', 'elemacy');
    }

    /**
     * Binds the Theme Builder registries and public contracts in the container.
     *
     * @since 1.0.0
     */
    public function register(ContainerInterface $container): void
    {
        foreach ([LocationRegistry::class, CompatibilityManager::class, ThemeBuilderManager::class] as $registry) {
            $container->bind($registry, static fn () => $registry::instance());
        }

        // Published contracts: each resolves to the live instance Free uses.
        $container->bind(ThemeLocationRegistrarInterface::class, static fn () => LocationRegistry::instance());
        $container->bind(ThemeCompatibilityRegistrarInterface::class, static fn () => CompatibilityManager::instance());
        $container->bind(ThemeChromeInterface::class, static fn () => ThemeBuilderManager::instance());
    }

    /**
     * Sets up documents, rendering hooks, menu, types and locations.
     *
     * @since 1.0.0
     */
    public function boot(): void
    {
        new DocumentManager();
        ThemeBuilderManager::instance()->register_hooks();
        (new PagedTemplateGuard())->register_hooks();

        $this->register_admin_menu();
        $this->register_admin_data();
        $this->register_types();
        $this->register_locations();
        $this->register_placement_resolver();
    }

    /**
     * Contributes the Theme Builder placement resolver into Widgets' public
     * pagination registry, mirroring how register_locations() below contributes
     * to Widgets' own THEME_BUILDER_LOCATIONS_REGISTER_ACTION consumers.
     *
     * @since 1.0.0
     */
    protected function register_placement_resolver(): void
    {
        add_action(Hooks::LOOP_PLACEMENT_RESOLVERS_REGISTER_ACTION, static function (PlacementResolverRegistry $registry) {
            $registry->register(new ThemeBuilderPlacementResolver());
        });
    }

    /**
     * The template types this module owns. The CPT itself is registered by
     * Core. Hooked on `init` because the labels are translated — calling __
     * before `init` trips WP 6.7's "translation loaded too early" notice.
     *
     * Which Elementor document backs each type is read from
     * Config/documents.php, the same map DocumentManager registers those
     * documents from, so the registry and Elementor can never disagree about
     * a type's document.
     *
     * Every type but 404 is displayed only where an inclusion condition
     * matches, and starts from its broadest one. 404 offers no conditions and
     * covers every not-found request.
     *
     * @since 1.0.0
     */
    protected function register_types(): void
    {
        add_action('init', function () {
            $registry = TypeRegistry::instance();

            // Label, the condition a new template starts with (none: a location
            // type), and its value. A new Single starts with Posts, so building
            // one with its defaults never takes over Pages or the shop's pages.
            $types = [
                'header'  => [__('Header', 'elemacy'), 'general/entire_site', ''],
                'footer'  => [__('Footer', 'elemacy'), 'general/entire_site', ''],
                'single'  => [__('Single', 'elemacy'), 'singular/post_type', 'post'],
                'archive' => [__('Archive', 'elemacy'), 'archive/post_type', ''],
                '404'     => [__('404 Page', 'elemacy'), null, ''],
                'search'  => [__('Search Results', 'elemacy'), 'search/all', ''],
            ];

            // `require`, never `require_once`: DocumentManager reads the same
            // file, and the second reader of a `require_once` gets `true`.
            $documents = require Utils::get_plugin_path('src/Modules/ThemeBuilder/Config/documents.php');

            foreach ($types as $name => [$label, $broadest, $starting_value]) {
                $starts_with = [];

                if ($broadest !== null) {
                    $starts_with[] = [
                        'type'     => $broadest,
                        'operator' => 'include',
                        'value'    => $starting_value,
                    ];
                }

                $registry->register(new TypeDefinition(
                    $name,
                    $label,
                    'theme',
                    $this->get_name(),
                    $documents[$name] ?? null,
                    $broadest === null ? TypeDefinition::TARGETS_LOCATION : TypeDefinition::TARGETS_CONDITIONS,
                    $starts_with
                ));
            }
        });
    }

    /**
     * Map requests to the content template type. Specific locations get lower
     * priority numbers so they win over generic ones; pro can add more via
     * THEME_BUILDER_LOCATIONS_REGISTER_ACTION.
     *
     * @since 1.0.0
     */
    protected function register_locations(): void
    {
        $registry = LocationRegistry::instance();

        $registry->register('404', static fn (): bool => is_404(), 5);
        $registry->register('single', static fn (): bool => is_singular(), 10);
        $registry->register('search', static fn (): bool => is_search(), 15);
        $registry->register('archive', static fn (): bool => is_archive() || is_home(), 20);

        /**
         * Fires after the built-in locations are registered, so add-ons can add more.
         *
         * @since 1.0.0
         */
        do_action(Hooks::THEME_BUILDER_LOCATIONS_REGISTER_ACTION, $registry);
    }

    /**
     * Registers the Theme Builder REST routes.
     *
     * @since 1.0.0
     */
    public function register_routes()
    {
        require_once Utils::get_plugin_path('src/Modules/ThemeBuilder/Config/api.php');
    }

    /**
     * What the Theme Builder screen needs to know about this site, added to
     * the admin app's boot data: whether Elementor Pro's Theme Builder is
     * active, so the screen can say which builder serves a location.
     *
     * @since 1.0.0
     */
    protected function register_admin_data(): void
    {
        add_filter(Hooks::ADMIN_SCRIPT_DATA_FILTER, static function (array $data): array {
            $data['theme_builder'] = ['elementor_pro_active' => ElementorProLocations::is_active()];

            return $data;
        });
    }

    /**
     * Adds the Theme Builder submenu to the Elemacy admin menu.
     *
     * @since 1.0.0
     */
    public function register_admin_menu()
    {
        add_action('init', function () {
            $submenu_dto = new SubMenuDTO();
            $submenu_dto->page_title = __('Theme Builder', 'elemacy');
            $submenu_dto->menu_title = __('Theme Builder', 'elemacy');
            $submenu_dto->menu_slug = 'theme-builder';
            AdminMenu::add_submenu($submenu_dto);
        });
    }
}
