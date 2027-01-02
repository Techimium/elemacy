<?php

namespace Elemacy\Tests\Integration;

use Elementor\Plugin;

require_once __DIR__ . '/IntegrationTestCase.php';

/**
 * Every Elemacy widget can be told apart from Elementor's and WordPress's own
 * widgets in the editor panel, and keeps its stored type name.
 */
final class WidgetTitlesTest extends IntegrationTestCase
{
    public function testNoElemacyWidgetSharesItsTitleWithAnotherWidget(): void
    {
        $titles = [];
        foreach (Plugin::$instance->widgets_manager->get_widget_types() as $name => $widget) {
            $titles[strtolower(trim(wp_strip_all_tags((string) $widget->get_title())))][] = $name;
        }

        $clashes = [];
        foreach ($titles as $title => $names) {
            // The test site's own fixture widgets are not shipped.
            $ours = array_filter($names, static fn (string $name): bool => 0 === strpos($name, 'elemacy-') && 0 !== strpos($name, 'elemacy-fixture-'));
            if ($ours && count($names) > 1) {
                $clashes[] = $title . ': ' . implode(', ', $names);
            }
        }

        self::assertSame([], $clashes, 'An Elemacy widget title must be distinct in the panel.');
    }

    public function testTheRenamedWidgetsKeepTheirTypeNames(): void
    {
        $widgets = Plugin::$instance->widgets_manager->get_widget_types();

        foreach ([
            'elemacy-search' => 'Elemacy Search',
            'elemacy-site-logo' => 'Elemacy Site Logo',
            'elemacy-post-comments' => 'Elemacy Post Comments',
            'elemacy-loop-grid' => 'Elemacy Loop Grid',
            'elemacy-loop-carousel' => 'Elemacy Loop Carousel',
        ] as $name => $title) {
            self::assertArrayHasKey($name, $widgets);
            self::assertSame($title, $widgets[$name]->get_title());
        }
    }
}
