<?php

namespace Elemacy\Modules\ThemeBuilder\Compatibility\Themes;

defined('ABSPATH') || exit;

use Elemacy\Modules\ThemeBuilder\Compatibility\ElementorProLocations;
use Elemacy\Modules\ThemeBuilder\Compatibility\LayoutWrapperReader;
use Elemacy\Modules\ThemeBuilder\Contracts\ThemeChromeInterface;
use Elemacy\Modules\ThemeBuilder\Contracts\ThemeCompatibilityInterface;

/**
 * Generic adapter for any classic theme without a dedicated one. See
 * docs/features/theme-builder.md.
 *
 * For each replaced side it prints Elemacy's own document shell, then loads
 * the theme's header.php/footer.php into a discarded buffer. The load is a
 * require_once, so WordPress's own get_header()/get_footer() — which runs
 * right after this — finds the file already loaded and prints nothing: the
 * theme's chrome never reaches the response. Its content template, sidebars
 * and comments are untouched.
 *
 * Layout wrappers that file opened and never closed (or closed without
 * opening) are read from what was discarded and printed around the Elemacy
 * template, so the page stays balanced and keeps the theme's layout. See
 * LayoutWrapperReader.
 *
 * When another owner prints the document shell for a side (Elementor Pro's
 * own fallback, which on such a theme opens and closes the document whenever
 * it has a header or a footer template), the adapter prints only the Elemacy
 * template there, inside that owner's shell: after its body-open on the
 * header side, before its wp_footer on the footer side. The owner already
 * discards the theme file, so nothing else is done on that side.
 *
 * @since 1.0.0
 */
class ClassicThemeCompatibility implements ThemeCompatibilityInterface
{
    /**
     * Late, so other get_header/get_footer listeners (Elementor's
     * image-loading output buffer among them) still run before the shell, as
     * they would before the theme's own template.
     *
     * @since 1.0.0
     */
    private const PRIORITY = 1000;

    /**
     * Just before the default priority, where Elementor Pro's fallback prints
     * the footer shell, so the Footer template lands inside the body it is
     * about to close.
     *
     * @since 1.0.0
     */
    private const BEFORE_FOREIGN_SHELL = 9;

    /**
     * Shell hooks each side's view runs to completion. They are neutralized
     * only once that has happened, so the discarded native template cannot
     * run any callback a second time — every callback still runs exactly once.
     *
     * @since 1.0.0
     */
    private const SHELL_HOOKS = [
        'header' => ['wp_head', 'wp_body_open'],
        'footer' => ['wp_footer'],
    ];

    /**
     * Theme chrome manager this adapter was registered with.
     *
     * @since 1.0.0
     *
     * @var ThemeChromeInterface
     */
    private $manager;

    /**
     * Sides already printed inside a document shell owned by someone else.
     *
     * @since 1.0.0
     *
     * @var array<string, bool> Sides already printed into another owner's shell.
     */
    private $printed_into_foreign_shell = [];

    /**
     * Hooks get_header and get_footer for each side a template replaces.
     *
     * @since 1.0.0
     */
    public function register(ThemeChromeInterface $manager): void
    {
        $this->manager = $manager;

        if ($manager->replaces_native_chrome('header')) {
            add_action('get_header', function ($name = null, $args = []) {
                $this->replace('header', $name, (array) $args);
            }, self::PRIORITY, 2);
        }

        if ($manager->replaces_native_chrome('footer')) {
            add_action('get_footer', function () {
                $this->print_before_foreign_footer_shell();
            }, self::BEFORE_FOREIGN_SHELL, 0);
            add_action('get_footer', function ($name = null, $args = []) {
                $this->replace('footer', $name, (array) $args);
            }, self::PRIORITY, 2);
        }
    }

    /**
     * The order matters and is pinned by tests: the shell's hooks run first
     * (so every callback runs once and its output is in the response), then
     * they are emptied, then the theme file is discarded. The Elemacy
     * template and the footer's closing are held back only so the wrappers
     * read from the discarded file can be printed around them.
     *
     * @since 1.0.0
     *
     * @param string      $side 'header' or 'footer'.
     * @param string|null $name The name passed to get_header()/get_footer().
     * @param array       $args The args passed to get_header()/get_footer().
     */
    protected function replace(string $side, $name, array $args): void
    {
        if (!empty($this->printed_into_foreign_shell[$side])) {
            return;
        }
        // Another owner's shell already opened the document (header), or
        // closed it before the early footer hook could print (a priority
        // below it): print only the template, never a second shell.
        if (null !== $this->foreign_shell_priority($side)) {
            $this->printed_into_foreign_shell[$side] = true;
            $this->print_template($side);

            return;
        }

        if ('header' === $side) {
            $this->print_shell_open();
        }
        $template = $this->capture(function () use ($side) {
            $this->print_template($side);
        });
        $closing = 'footer' === $side ? $this->capture(function () {
            $this->print_shell_close();
        }) : '';

        foreach (self::SHELL_HOOKS[$side] as $hook) {
            remove_all_actions($hook);
        }

        $templates = [];
        $name = (string) $name;
        if ('' !== $name) {
            $templates[] = "{$side}-{$name}.php";
        }
        $templates[] = "{$side}.php";

        // Also resolves WordPress's deprecated theme-compat stub when the
        // theme has no file of its own, so that stub is discarded too.
        $discarded = $this->capture(static function () use ($templates, $args) {
            locate_template($templates, true, true, $args);
        });

        $wrappers = (new LayoutWrapperReader())->read($discarded, $side) ?? [
            'before' => '',
            'after' => '',
        ];

        // PHPCS - the template and shell are already escaped output; the wrappers are theme markup.
        echo $wrappers['before'], $template, $wrappers['after'], $closing; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }

    /**
     * Prints the Footer template ahead of another owner's footer shell, which
     * would otherwise close the document before the late replacement runs.
     *
     * @since 1.0.0
     */
    private function print_before_foreign_footer_shell(): void
    {
        $priority = $this->foreign_shell_priority('footer');
        if (null === $priority || $priority <= self::BEFORE_FOREIGN_SHELL) {
            return;
        }

        $this->printed_into_foreign_shell['footer'] = true;
        $this->print_template('footer');
    }

    /**
     * The get_header/get_footer priority at which another owner prints the
     * document shell for $side, or null when none does. Only Elementor Pro's
     * fallback is known to.
     *
     * @since 1.0.0
     */
    protected function foreign_shell_priority(string $side): ?int
    {
        return ElementorProLocations::shell_priority($side);
    }

    /**
     * Returns what $render printed, closing the buffer even if it throws.
     *
     * @since 1.0.0
     */
    private function capture(callable $render): string
    {
        ob_start();
        try {
            $render();

            return (string) ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }

    /**
     * The document opening through wp_body_open(), printed before the Header template.
     *
     * @since 1.0.0
     */
    protected function print_shell_open(): void
    {
        require ELEMACY_PATH . 'src/Modules/ThemeBuilder/Views/theme-shell-open.php';
    }

    /**
     * The Elemacy template for $side ('header' or 'footer').
     *
     * @since 1.0.0
     */
    protected function print_template(string $side): void
    {
        'header' === $side ? $this->manager->render_header() : $this->manager->render_footer();
    }

    /**
     * The footer hook and the document closing, printed after the Footer template.
     *
     * @since 1.0.0
     */
    protected function print_shell_close(): void
    {
        require ELEMACY_PATH . 'src/Modules/ThemeBuilder/Views/theme-shell-close.php';
    }
}
