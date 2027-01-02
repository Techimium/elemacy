<?php

namespace Elemacy\Widgets;

defined('ABSPATH') || exit;

use Elementor\Plugin;
use Elementor\Widget_Base;

/**
 * Base class of Elemacy's own Elementor widgets.
 *
 * @since 1.0.0
 */
abstract class BaseWidget extends Widget_Base
{
    /**
     * Every Elemacy widget follows the site's Elementor "Optimized Markup"
     * setting, exactly as Elementor's own widgets do, so one page never mixes
     * the two markups. A widget's styles must therefore work with and without
     * the `.elementor-widget-container` wrapper; do not override this.
     *
     * @since 1.0.0
     */
    public function has_widget_inner_wrapper(): bool
    {
        $experiments = Plugin::$instance->experiments ?? null;

        return !(is_object($experiments) && $experiments->is_feature_active('e_optimized_markup'));
    }

    /**
     * Returns the Elemacy widget category.
     *
     * @since 1.0.0
     */
    public function get_categories()
    {
        return ['elemacy'];
    }

    /**
     * Returns the default widget icon class.
     *
     * @since 1.0.0
     */
    public function get_icon()
    {
        return 'eicon-code';
    }
}
