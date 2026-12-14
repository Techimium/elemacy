<?php

namespace Elemacy\Elementor\Compatibility;

defined('ABSPATH') || exit;

/**
 * The one place AtomicStylesRenderer reaches into Elementor's Atomic
 * styles-to-CSS renderer (Modules\AtomicWidgets\Styles\Styles_Renderer) and
 * its breakpoints configuration — "small adapters for
 * version-specific calls".
 *
 * @since 1.0.0
 */
class StylesRendererAdapter
{
    /**
     * Checks which Elementor features are available.
     *
     * @since 1.0.0
     *
     * @var Capabilities
     */
    protected Capabilities $capabilities;

    /**
     * Sets up the adapter with an Elementor capability checker.
     *
     * @since 1.0.0
     */
    public function __construct(?Capabilities $capabilities = null)
    {
        $this->capabilities = $capabilities ?? new Capabilities();
    }

    /**
     * Whether the Atomic styles-renderer capability this adapter wraps is
     * actually present on the installed Elementor.
     *
     * @since 1.0.0
     */
    public function available(): bool
    {
        return $this->capabilities->atomic_styles_renderer() && $this->capabilities->plugin_loaded();
    }

    /**
     * Renders $styles (Atomic style definitions) as CSS text scoped under
     * $selector_prefix. Empty (never a fatal) when $styles is empty or the
     * Atomic styles-renderer capability is absent.
     *
     * @since 1.0.0
     *
     * @param array  $styles
     * @param string $selector_prefix
     * @return string
     */
    public function render(array $styles, string $selector_prefix): string
    {
        if (empty($styles) || !$this->available()) {
            return '';
        }

        $breakpoints = \Elementor\Plugin::$instance->breakpoints->get_breakpoints_config();

        return \Elementor\Modules\AtomicWidgets\Styles\Styles_Renderer::make($breakpoints, $selector_prefix)
            ->render($styles);
    }
}
