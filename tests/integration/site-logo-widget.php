<?php

namespace Elemacy\Tests\Integration;

use Elemacy\Widgets\SiteLogo\SiteLogo;

require_once __DIR__ . '/IntegrationTestCase.php';

/** Site Logo names the site and links home when the site has no logo. */
final class SiteLogoWidgetTest extends IntegrationTestCase
{
    /** @var mixed */
    private $previous_logo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->previous_logo = get_theme_mod('custom_logo');
    }

    protected function tearDown(): void
    {
        try {
            set_theme_mod('custom_logo', $this->previous_logo);
        } finally {
            parent::tearDown();
        }
    }

    public function testASiteWithNoLogoShowsItsTitleLinkedHome(): void
    {
        remove_theme_mod('custom_logo');

        $html = $this->render([]);

        self::assertStringContainsString('<a href="' . esc_url(home_url('/')) . '" rel="home">' . esc_html(get_bloginfo('name')) . '</a>', $html);
    }

    public function testALogoThatNoLongerExistsAlsoFallsBackToTheTitle(): void
    {
        set_theme_mod('custom_logo', 999999999);

        self::assertStringContainsString('elemacy-site-logo__title', $this->render([]));
    }

    /** @param array<string, mixed> $settings */
    private function render(array $settings): string
    {
        $widget = new SiteLogo(['id' => 'slw0001', 'elType' => 'widget', 'widgetType' => 'elemacy-site-logo', 'settings' => $settings], []);
        $method = new \ReflectionMethod($widget, 'render');
        $method->setAccessible(true);

        ob_start();
        try {
            $method->invoke($widget);
        } finally {
            $html = (string) ob_get_clean();
        }

        return $html;
    }
}
