<?php

namespace Elemacy\Widgets;

defined('ABSPATH') || exit;

use Elementor\Plugin;
use Elementor\Widget_Base;

/**
 * @api
 */
abstract class BaseWidget extends Widget_Base
{
    /**
     * Every Elemacy widget follows the site's Elementor "Optimized Markup"
     * setting, exactly as Elementor's own widgets do, so one page never mixes
     * the two markups. A widget's styles must therefore work with and without
     * the `.elementor-widget-container` wrapper; do not override this.
     */
    public function has_widget_inner_wrapper(): bool
    {
        $experiments = Plugin::$instance->experiments ?? null;

        return !(is_object($experiments) && $experiments->is_feature_active('e_optimized_markup'));
    }

    public function get_categories()
    {
        return ['elemacy'];
    }

    public function get_icon()
    {
        return 'eicon-code';
    }
}
