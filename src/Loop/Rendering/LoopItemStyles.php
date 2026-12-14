<?php

namespace Elemacy\Loop\Rendering;

defined('ABSPATH') || exit;

use Elemacy\Elementor\Rendering\AtomicStylesRenderer;
use Elemacy\Elementor\Rendering\ClassicCssRenderer;

/**
 * Prints CSS at render position for a loop item template — both its shared
 * base styles and, when it uses a dynamic tag anywhere in a control or style,
 * a per-item pass scoped to that one rendered item.
 *
 * @since 1.0.0
 */
class LoopItemStyles
{
    /**
     * Templates whose base CSS was already printed in this request.
     *
     * @since 1.0.0
     *
     * @var array<string, true> Templates whose base CSS has already been
     *                           printed this request, keyed by key().
     */
    protected static array $printed_base_css = [];

    /**
     * Cached per-template checks for dynamic-tag styles, for this request.
     *
     * @since 1.0.0
     *
     * @var array<string, bool> has_dynamic_content() results, keyed by
     *                           key(), cached for the request.
     */
    protected static array $has_dynamic_content = [];

    /**
     * Forgets every template's printed base CSS and dynamic-content check.
     *
     * @since 1.0.0
     */
    public static function reset(): void
    {
        self::$printed_base_css = [];
        self::$has_dynamic_content = [];
    }

    /**
     * A template on the acting site: another site's template never shares its markers.
     *
     * @since 1.0.0
     */
    protected static function key(int $template_id): string
    {
        return get_current_blog_id() . ':' . $template_id;
    }

    /**
     * Renderer of Elementor's classic template CSS.
     *
     * @since 1.0.0
     *
     * @var ClassicCssRenderer
     */
    protected ClassicCssRenderer $classic;

    /**
     * Renderer of atomic widget template CSS.
     *
     * @since 1.0.0
     *
     * @var AtomicStylesRenderer
     */
    protected AtomicStylesRenderer $atomic;

    /**
     * Sets up the classic and atomic CSS renderers.
     *
     * @since 1.0.0
     */
    public function __construct(?ClassicCssRenderer $classic = null, ?AtomicStylesRenderer $atomic = null)
    {
        $this->classic = $classic ?? new ClassicCssRenderer();
        $this->atomic = $atomic ?? new AtomicStylesRenderer();
    }

    /**
     * The template's shared, non-dynamic CSS — printed once per template per
     * request, regardless of how many loop widgets or items reference it.
     *
     * @since 1.0.0
     *
     * @param int $template_id
     * @return void
     */
    public function print_base_css(int $template_id): void
    {
        $this->classic->suppress_automatic_dynamic_css($template_id);

        if (isset(self::$printed_base_css[self::key($template_id)])) {
            return;
        }

        self::$printed_base_css[self::key($template_id)] = true;

        $classic = $this->classic->render_base($template_id);
        $atomic_css = $this->atomic->render_base($template_id);

        // Atomic base CSS has no cached file to link to (
        // Non-Goals) — when the classic half links out, it prints
        // separately instead of being merged into the linked file's
        // content. Every other outcome merges exactly as before.
        if (ClassicCssRenderer::DELIVERY_LINK === $classic['type']) {
            $this->echo_link('elemacy-loop-base-' . $template_id, $classic['content']);
            $this->echo_style('elemacy-loop-base-atomic-' . $template_id, $atomic_css);

            return;
        }

        $this->echo_style('elemacy-loop-base-' . $template_id, $classic['content'] . $atomic_css);
    }

    /**
     * One loop item's dynamic style override, scoped to that one rendered
     * occurrence alone. A no-op when the template has no dynamic-tag-bound
     * style anywhere, so a non-dynamic template costs nothing beyond
     * print_base_css().
     *
     * @since 1.0.0
     *
     * @param int    $template_id
     * @param string $item_identity
     * @param string $render_selector
     * @return void
     */
    public function print_item_css(int $template_id, string $item_identity, string $render_selector): void
    {
        if (!$this->has_dynamic_content($template_id)) {
            return;
        }

        $selector = '.elemacy-loop-item-' . $render_selector;

        $css = $this->classic->render_dynamic($template_id, $item_identity, $selector)
            . $this->atomic->render_dynamic($template_id, $selector);

        $this->echo_style('elemacy-loop-item-' . $render_selector, $css);
    }

    /**
     * Checks whether a template has styles bound to dynamic tags.
     *
     * @since 1.0.0
     *
     * @param int $template_id
     * @return bool
     */
    protected function has_dynamic_content(int $template_id): bool
    {
        $key = self::key($template_id);

        if (!isset(self::$has_dynamic_content[$key])) {
            self::$has_dynamic_content[$key] =
                $this->classic->has_dynamic_settings($template_id)
                || $this->atomic->has_dynamic_styles($template_id);
        }

        return self::$has_dynamic_content[$key];
    }

    /**
     * Prints CSS in a style element, or nothing when the CSS is empty.
     *
     * @since 1.0.0
     *
     * @param string $id_attr
     * @param string $css
     * @return void
     */
    protected function echo_style(string $id_attr, string $css): void
    {
        if ($css === '') {
            return;
        }

        echo '<style id="' . esc_attr($id_attr) . '">' . $css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS generated by Elementor's own renderers, not user input; matches Elementor core's own convention of not escaping generated CSS content.
    }

    /**
     * Prints a stylesheet link, or nothing when the URL is empty.
     *
     * @since 1.0.0
     *
     * @param string $id_attr
     * @param string $url
     * @return void
     */
    protected function echo_link(string $id_attr, string $url): void
    {
        if ($url === '') {
            return;
        }

        echo '<link rel="stylesheet" id="' . esc_attr($id_attr) . '" href="' . esc_url($url) . '">'; // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedStylesheet -- wp_enqueue_style cannot be used here: this prints mid-body (or inside an AJAX response), after wp_head/wp_print_styles already fired, so an enqueued handle would never reach the page.
    }
}
