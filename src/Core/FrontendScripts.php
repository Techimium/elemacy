<?php

namespace Elemacy\Core;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Registers (never enqueues) the shared frontend handles. Widgets and the
 * popup engine declare them as dependencies, so they load only on pages that
 * actually render something of ours. A script's server data belongs to the
 * script that reads it and is attached by its owner, never here.
 *
 * @internal
 */
class FrontendScripts
{
    protected bool $registered = false;

    /**
     * Attaches this class's WordPress hooks. Idempotent: a second call does
     * nothing.
     */
    public function register_hooks(): void
    {
        if ($this->registered) {
            return;
        }

        $this->registered = true;

        add_action('wp_enqueue_scripts', [$this, 'register']);
    }

    public function register()
    {
        $this->register_scripts();
        $this->register_styles();
    }

    protected function register_scripts()
    {
        wp_register_script(
            'elemacy-elementor-lifecycle',
            ELEMACY_URL . 'assets/frontend/js/elementor-lifecycle.js',
            ['jquery'],
            ELEMACY_VERSION,
            true
        );
    }

    protected function register_styles()
    {
        wp_register_style('elemacy-core', ELEMACY_URL . 'assets/frontend/css/core.css', [], ELEMACY_VERSION);
    }
}
