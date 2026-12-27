<?php

namespace Elemacy\Tests\Integration;

use Elemacy\Core\Container;
use Elemacy\Widgets\Services\WidgetSettings;
use Elemacy\Widgets\WidgetsBootstrap;

require_once __DIR__ . '/IntegrationTestCase.php';

/**
 * With a block theme active, the Nav Menu widget turns on WordPress's Menus
 * screen, so an author can create the menu the widget shows.
 */
final class BlockThemeMenusTest extends IntegrationTestCase
{
    private string $theme = '';

    protected function setUp(): void
    {
        parent::setUp();
        $this->theme = get_stylesheet();
        if (!wp_get_theme('twentytwentyfive')->exists()) {
            self::markTestSkipped('Twenty Twenty-Five is not installed on the test site.');
        }
        switch_theme('twentytwentyfive');
        _remove_theme_support('menus'); // remove_theme_support() refuses 'menus'.
    }

    protected function tearDown(): void
    {
        try {
            (new WidgetSettings())->set_enabled('elemacy-nav-menu', true);
            _remove_theme_support('menus'); // remove_theme_support() refuses 'menus'.
            switch_theme($this->theme);
        } finally {
            parent::tearDown();
        }
    }

    public function test_a_block_theme_gets_menu_support_while_the_widget_is_on(): void
    {
        self::assertTrue(wp_is_block_theme(), 'Sanity: a block theme.');
        self::assertFalse(current_theme_supports('menus'), 'Sanity: the theme declares no menus.');

        Container::instance()->make(WidgetsBootstrap::class)->support_menus_on_block_themes();

        self::assertTrue(current_theme_supports('menus'));
    }

    public function test_a_switched_off_widget_adds_nothing(): void
    {
        (new WidgetSettings())->set_enabled('elemacy-nav-menu', false);
        _remove_theme_support('menus'); // remove_theme_support() refuses 'menus'.
        self::assertFalse(current_theme_supports('menus'), 'Sanity: no menus before the call.');

        Container::instance()->make(WidgetsBootstrap::class)->support_menus_on_block_themes();

        self::assertFalse(current_theme_supports('menus'));
    }
}
