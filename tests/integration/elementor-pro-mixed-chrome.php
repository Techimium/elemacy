<?php

namespace Elemacy\Tests\Integration;

use Elemacy\Tests\Integration\Fixtures\LibraryDocument;
use Elemacy\Tests\Integration\Fixtures\ThemePageRequest;

require_once __DIR__ . '/IntegrationTestCase.php';
require_once __DIR__ . '/fixtures/ThemePageRequest.php';

/**
 * A page whose header and footer come from two builders, Elementor Pro's
 * Theme Builder on one side and Elemacy's on the other, keeps exactly one
 * document shell (design D10 of make-1-0-release-ready).
 *
 * Each page is rendered as a signed-out visitor in its own PHP process
 * (ThemePageRequest), since a theme's header.php/footer.php are
 * require_once'd and the generic adapter empties the shell hooks once its
 * shell has run them.
 *
 * The themes are classic themes Elemacy has no dedicated adapter for, so the
 * generic adapter (ClassicThemeCompatibility) serves them, and that do not
 * register Elementor Pro's locations, so Pro's own Theme_Support prints
 * Pro's side: `theme-generic-chrome` (an Underscores-style fixture setup.py
 * always installs) and Twenty Twenty-One (installed with setup.py --theme,
 * skipped when absent). Hello Elementor is not used: it has a dedicated
 * Elemacy adapter and registers Pro's locations itself.
 *
 * The third-party markers are the plugin-style callbacks theme-page-request.php
 * registers on wp_head, wp_body_open and wp_footer before WordPress loads.
 *
 * Runs in the Elementor Pro profile only (setup.py --elementor-pro-plugin, a
 * paid plugin the owner provides); elsewhere it skips with that reason.
 */
final class ElementorProMixedChromeTest extends IntegrationTestCase
{
    private const PRO_HEADER = 'Elementor Pro mixed-chrome header';
    private const PRO_FOOTER = 'Elementor Pro mixed-chrome footer';
    private const HEADER = 'Elemacy mixed-chrome header';
    private const FOOTER = 'Elemacy mixed-chrome footer';
    private const CONTENT = 'Mixed chrome post content.';

    /** Printed by theme-page-request.php's third-party callbacks. */
    private const HEAD_MARKER = '<meta name="elemacy-third-party-head">';
    private const BODY_OPEN_MARKER = '<!-- elemacy-third-party-body-open -->';
    private const FOOTER_MARKER = '<!-- elemacy-third-party-footer -->';

    /** @var int[] */
    private array $owned = [];

    protected function setUp(): void
    {
        parent::setUp();

        if (!function_exists('elementor_location_exits') || !class_exists('\ElementorPro\Modules\ThemeBuilder\Module')) {
            self::markTestSkipped('Elementor Pro is not active; provision with setup.py --elementor-pro-plugin to run the coexistence profile.');
        }
    }

    protected function tearDown(): void
    {
        try {
            foreach ($this->owned as $id) {
                wp_delete_post($id, true);
            }
            $this->owned = [];
            if (class_exists('\ElementorPro\Modules\ThemeBuilder\Module')) {
                \ElementorPro\Modules\ThemeBuilder\Module::instance()->get_conditions_manager()->get_cache()->regenerate();
            }
        } finally {
            parent::tearDown();
        }
    }

    /** @return array<string, array{string}> */
    public function themes(): array
    {
        return [
            'theme-generic-chrome (fixture)' => ['theme-generic-chrome'],
            'twentytwentyone (real)' => ['twentytwentyone'],
        ];
    }

    /** @dataProvider themes */
    public function testElementorProHeaderWithElemacyFooterHasOneDocumentShell(string $theme): void
    {
        $this->require_theme($theme);
        $this->pro_template('header', self::PRO_HEADER);
        $this->documents->create_everywhere(self::FOOTER, 'footer', 'publish', LibraryDocument::heading(self::FOOTER));

        $page = ThemePageRequest::render($theme, get_permalink($this->post()));
        $html = $page['html'];

        $this->assertOneDocumentShell($page, [self::PRO_HEADER, self::FOOTER]);
        $this->assertInOrder($html, ['<body', self::PRO_HEADER, self::CONTENT, self::FOOTER, '</body>'], 'Pro header, content, then the Elemacy footer, all inside the body.');
    }

    /** @dataProvider themes */
    public function testElemacyHeaderWithElementorProFooterHasOneDocumentShell(string $theme): void
    {
        $this->require_theme($theme);
        $this->documents->create_everywhere(self::HEADER, 'header', 'publish', LibraryDocument::heading(self::HEADER));
        $this->pro_template('footer', self::PRO_FOOTER);

        $page = ThemePageRequest::render($theme, get_permalink($this->post()));
        $html = $page['html'];

        $this->assertOneDocumentShell($page, [self::HEADER, self::PRO_FOOTER]);
        $this->assertInOrder($html, ['<body', self::HEADER, self::CONTENT, self::PRO_FOOTER, '</body>'], 'The Elemacy header, content, then the Pro footer, all inside the body.');
    }

    /**
     * Control: Elementor Pro serving both sides alone, with no Elemacy
     * template. If this fails too, a failure above is Elementor Pro's own
     * shell handling on this theme, not Elemacy's.
     *
     * @dataProvider themes
     */
    public function testElementorProAloneHasOneDocumentShell(string $theme): void
    {
        $this->require_theme($theme);
        $this->pro_template('header', self::PRO_HEADER);
        $this->pro_template('footer', self::PRO_FOOTER);

        $page = ThemePageRequest::render($theme, get_permalink($this->post()));

        $this->assertOneDocumentShell($page, [self::PRO_HEADER, self::PRO_FOOTER]);
        $this->assertInOrder($page['html'], ['<body', self::PRO_HEADER, self::CONTENT, self::PRO_FOOTER, '</body>'], 'Pro header, content, then Pro footer, all inside the body.');
    }

    private function require_theme(string $theme): void
    {
        if (!wp_get_theme($theme)->exists()) {
            self::markTestSkipped("Theme '$theme' is not installed; provision with setup.py (and --theme for a real theme).");
        }
    }

    /** A published Elementor Pro $type ('header' or 'footer') template shown on the entire site. */
    private function pro_template(string $type, string $marker): int
    {
        $document = \Elementor\Plugin::instance()->documents->create($type, [
            'post_title' => $marker,
            'post_status' => 'publish',
        ]);
        self::assertFalse(is_wp_error($document), is_wp_error($document) ? $document->get_error_message() : '');
        $id = $document->get_main_id();
        $this->owned[] = $id;
        $document->save(['elements' => LibraryDocument::heading($marker), 'settings' => ['post_status' => 'publish']]);

        $saved = \ElementorPro\Modules\ThemeBuilder\Module::instance()->get_conditions_manager()->save_conditions($id, [
            ['type' => 'include', 'name' => 'general', 'sub_name' => '', 'sub_id' => ''],
        ]);
        self::assertTrue((bool) $saved, "Sanity: Elementor Pro saved the $type template's conditions.");

        return $id;
    }

    private function post(): int
    {
        $id = wp_insert_post(['post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'Mixed chrome post', 'post_content' => self::CONTENT], true);
        self::assertIsInt($id);
        $this->owned[] = $id;

        return $id;
    }

    /**
     * One doctype, one opening and closing html, head and body, nothing but
     * whitespace after </html>, each third-party shell marker printed once,
     * wp_head and wp_footer run once (discarded runs included), and each
     * template once. Compared as one array so a failure shows every count.
     *
     * wp_body_open's run count is not asserted: Elementor Pro's
     * Theme_Support::get_header() empties only wp_head before it loads the
     * theme's header.php into a discarded buffer, so that file's
     * wp_body_open() runs the callbacks a second time on every page Pro's
     * shell serves, with or without Elemacy. Its marker must still be printed
     * once.
     *
     * @param array{html: string, calls: array<string, int>} $page
     * @param string[] $templates Markers of the two templates on the page.
     */
    private function assertOneDocumentShell(array $page, array $templates): void
    {
        $html = $page['html'];
        $closing = preg_match('~</html\s*>~i', $html, $match, PREG_OFFSET_CAPTURE) ? $match[0][1] + strlen($match[0][0]) : null;
        $after = null === $closing ? '(no </html>)' : substr(trim(substr($html, $closing)), 0, 400);

        $actual = [
            '<!doctype' => preg_match_all('~<!doctype\s~i', $html),
            '<html' => preg_match_all('~<html[\s>]~i', $html),
            '</html>' => preg_match_all('~</html\s*>~i', $html),
            '<head' => preg_match_all('~<head[\s>]~i', $html),
            '</head>' => preg_match_all('~</head\s*>~i', $html),
            '<body' => preg_match_all('~<body[\s>]~i', $html),
            '</body>' => preg_match_all('~</body\s*>~i', $html),
            'after </html>' => $after,
            'wp_head marker' => substr_count($html, self::HEAD_MARKER),
            'wp_body_open marker' => substr_count($html, self::BODY_OPEN_MARKER),
            'wp_footer marker' => substr_count($html, self::FOOTER_MARKER),
            'wp_head runs' => $page['calls']['wp_head'],
            'wp_footer runs' => $page['calls']['wp_footer'],
        ];
        $expected = [
            '<!doctype' => 1,
            '<html' => 1,
            '</html>' => 1,
            '<head' => 1,
            '</head>' => 1,
            '<body' => 1,
            '</body>' => 1,
            'after </html>' => '',
            'wp_head marker' => 1,
            'wp_body_open marker' => 1,
            'wp_footer marker' => 1,
            'wp_head runs' => 1,
            'wp_footer runs' => 1,
        ];
        foreach ($templates as $template) {
            $actual["template '$template'"] = substr_count($html, $template);
            $expected["template '$template'"] = 1;
        }

        self::assertSame($expected, $actual, "One document shell (wp_body_open ran {$page['calls']['wp_body_open']} times). Page:\n" . $html);
    }

    /** Each needle's first occurrence comes after the previous one's. */
    private function assertInOrder(string $html, array $needles, string $message): void
    {
        $offsets = [];
        foreach ($needles as $needle) {
            $offset = strpos($html, $needle);
            $offsets[$needle] = false === $offset ? -1 : $offset;
        }
        $sorted = array_filter($offsets, static function (int $offset): bool {
            return $offset >= 0;
        });
        asort($sorted);

        self::assertSame(array_keys($offsets), array_keys($sorted), $message . ' First offsets: ' . wp_json_encode($offsets));
    }
}
