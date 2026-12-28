<?php

namespace Elemacy\Core;

defined('ABSPATH') || exit;

use Elemacy\Support\Utils;

/**
 * Registers (never enqueues) the shared frontend handles. Widgets and the
 * popup engine declare them as dependencies, so they load only on pages that
 * actually render something of ours. A script's server data belongs to the
 * script that reads it and is attached by its owner, never here.
 *
 * @since 1.0.0
 */
class FrontendScripts
{
    /**
     * Stores whether the asset hook has already been attached.
     *
     * @since 1.0.0
     *
     * @var bool
     */
    protected bool $registered = false;

    /**
     * Attaches this class's WordPress hooks. Idempotent: a second call does
     * nothing.
     *
     * @since 1.0.0
     */
    public function register_hooks(): void
    {
        if ($this->registered) {
            return;
        }

        $this->registered = true;

        add_action('wp_enqueue_scripts', [$this, 'register']);
    }

    /**
     * Registers the shared frontend scripts and styles.
     *
     * @since 1.0.0
     */
    public function register()
    {
        $this->register_scripts();
        $this->register_styles();
    }

    /**
     * Registers the shared Elementor lifecycle script.
     *
     * @since 1.0.0
     */
    protected function register_scripts()
    {
        wp_register_script(
            'elemacy-elementor-lifecycle',
            Utils::get_plugin_url('assets/frontend/js/elementor-lifecycle.js'),
            ['jquery'],
            ELEMACY_VERSION,
            true
        );
    }

    /**
     * Registers the shared frontend stylesheet.
     *
     * @since 1.0.0
     */
    protected function register_styles()
    {
        wp_register_style('elemacy-core', Utils::get_plugin_url('assets/frontend/css/core.css'), [], ELEMACY_VERSION);
    }
}
