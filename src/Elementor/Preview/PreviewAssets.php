<?php

namespace Elemacy\Elementor\Preview;

defined('ABSPATH') || exit;

use Elemacy\Elementor\Documents\PreviewablePageBase;
use Elemacy\Support\Utils;
use Elementor\Plugin;

/**
 * Enqueues the editor preview bridge for any previewable document, so the
 * "Apply & Preview" button works the same across Loop Item, Single, Archive and
 * Search templates.
 *
 * @since 1.0.0
 */
class PreviewAssets
{
    /**
     * Plugin path of the editor preview bridge script.
     *
     * @since 1.0.0
     */
    public const RELATIVE_PATH = 'assets/editor/js/preview-bridge.js';

    /**
     * Stores whether the enqueue hook has already been attached.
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

        add_action('elementor/editor/after_enqueue_scripts', [$this, 'enqueue']);
    }

    /**
     * Enqueues the preview bridge script when editing a previewable document.
     *
     * @since 1.0.0
     */
    public function enqueue(): void
    {
        if (!$this->is_previewable_document()) {
            return;
        }

        $file = Utils::get_plugin_path(self::RELATIVE_PATH);
        $version = is_readable($file) && filemtime($file) ? (string) filemtime($file) : ELEMACY_VERSION;

        wp_enqueue_script(
            'elemacy-preview-bridge',
            Utils::get_plugin_url(self::RELATIVE_PATH),
            ['jquery', 'wp-i18n'],
            $version,
            true
        );
        wp_set_script_translations('elemacy-preview-bridge', 'elemacy', ELEMACY_PATH . 'languages');
    }

    /**
     * Checks whether the document being edited supports previews.
     *
     * @since 1.0.0
     */
    protected function is_previewable_document(): bool
    {
        $post_id = (int) Plugin::instance()->editor->get_post_id();

        if ($post_id <= 0) {
            return false;
        }

        return Plugin::instance()->documents->get($post_id) instanceof PreviewablePageBase;
    }
}
