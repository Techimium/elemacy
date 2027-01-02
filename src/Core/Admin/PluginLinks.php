<?php

namespace Elemacy\Core\Admin;

defined('ABSPATH') || exit;

use Elemacy\Support\Utils;

/**
 * Adds Elemacy's own links to its row on the Plugins screen.
 *
 * @since 1.0.0
 */
class PluginLinks
{
    /**
     * Stores whether the plugin link filter has already been attached.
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

        add_filter('plugin_action_links_' . ELEMACY_PLUGIN_BASE, [$this, 'add_action_links']);
    }

    /**
     * Adds a Get Elemacy Pro link to the plugin row when Pro is not active.
     *
     * @since 1.0.0
     */
    public function add_action_links(array $links): array
    {
        if (Utils::is_pro_active()) {
            return $links;
        }

        $links['elemacy_pro'] = sprintf(
            '<a href="%s" target="_blank" rel="noopener" class="elemacy-plugin-gopro">%s</a>',
            esc_url('https://elemacy.com'),
            esc_html__('Get Elemacy Pro', 'elemacy')
        );

        return $links;
    }
}
