<?php

namespace Elemacy\Modules\LoopBuilder\Services;

defined('ABSPATH') || exit;

use Elemacy\Widgets\Support\WidgetAssets;

/**
 * Registers the front-end styles and scripts of the loop and post widgets.
 *
 * @since 1.0.0
 */
class FrontendAssets
{
    /**
     * Hooks asset registration into front-end script loading.
     *
     * @since 1.0.0
     */
    public function __construct()
    {
        add_action('wp_enqueue_scripts', [$this, 'register_assets']);
    }

    /**
     * Registers (does not enqueue) the loop widgets' frontend assets. Widgets
     * declare them by handle, so a page loads only what it uses.
     *
     * @since 1.0.0
     */
    public function register_assets(): void
    {
        WidgetAssets::register_style('src/Modules/LoopBuilder/Widgets/LoopGrid', 'loop-grid');
        // AJAX-loaded pagination content re-initializes Elementor widgets
        // through the shared lifecycle adapter instead of duplicating that
        // logic inline.
        WidgetAssets::register_script('src/Modules/LoopBuilder/Widgets/LoopGrid', 'loop-grid', ['elemacy-elementor-lifecycle']);
        // Load More / Infinite Scroll append pages through the same adapter.
        WidgetAssets::register_script('src/Modules/LoopBuilder/Widgets/LoopGrid', 'loop-incremental', ['elemacy-elementor-lifecycle', 'elemacy-loop-grid']);

        // Where the two scripts above request later pages. Nothing per visitor
        // or time-bound goes here: the endpoint checks no nonce, so a page
        // cached for days keeps paginating.
        $config = ['ajaxUrl' => esc_url_raw(admin_url('admin-ajax.php'))];
        wp_localize_script('elemacy-loop-grid', 'elemacyLoopConfig', $config);
        wp_localize_script('elemacy-loop-incremental', 'elemacyLoopConfig', $config);

        WidgetAssets::register_style('src/Modules/LoopBuilder/Widgets/LoopCarousel', 'loop-carousel');
        WidgetAssets::register_script('src/Modules/LoopBuilder/Widgets/LoopCarousel', 'loop-carousel');

        WidgetAssets::register_style('src/Modules/LoopBuilder', 'post-card');
        WidgetAssets::register_script('src/Modules/LoopBuilder/Widgets/PostGrid', 'post-grid', ['elemacy-loop-grid', 'elemacy-loop-incremental']);
    }
}
