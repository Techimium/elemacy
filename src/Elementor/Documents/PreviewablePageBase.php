<?php

namespace Elemacy\Elementor\Documents;

defined('ABSPATH') || exit;

use Elemacy\Core\Hooks;
use Elemacy\Loop\Contracts\LoopItemInterface;
use Elementor\Controls_Manager;
use Elementor\Core\DocumentTypes\PageBase;

/**
 * Base for library documents that render against real content in the editor
 * preview.
 *
 * @since 1.0.0
 */
abstract class PreviewablePageBase extends PageBase
{
    /**
     * Control ID of the Preview Settings section.
     *
     * @since 1.0.0
     */
    public const PREVIEW_SECTION = 'elemacy_preview_section';
    /**
     * Control ID of the Apply and Preview button.
     *
     * @since 1.0.0
     */
    public const PREVIEW_APPLY   = 'elemacy_preview_apply';

    /**
     * Editor event sent when the Apply and Preview button is clicked.
     *
     * @since 1.0.0
     */
    // The Apply button dispatches this on Elementor's editor channel; preview-bridge.js listens.
    public const APPLY_EVENT = 'elemacy:preview:apply';

    /**
     * Subclasses add their content pickers here (post selector, search term, …).
     *
     * @since 1.0.0
     */
    abstract protected function register_preview_controls(): void;

    /**
     * Registers the page controls and adds the preview settings section.
     *
     * @since 1.0.0
     */
    protected function register_controls()
    {
        parent::register_controls();

        $this->register_preview_section();
    }

    /**
     * The single post whose context the preview renders in (loop item, single).
     * Return 0 when the type previews a query rather than one post.
     *
     * @since 1.0.0
     */
    public function get_preview_post_id(): int
    {
        return 0;
    }

    /**
     * WP_Query args for query-context previews (archive, search, …), passed
     * through the shared filter. Empty for single-post previews, which use
     * get_preview_post_id() instead.
     *
     * @since 1.0.0
     *
     * @return array<string, mixed>
     */
    public function get_preview_query_args(): array
    {
        /**
         * Filters the query arguments a document preview renders against.
         *
         * @since 1.0.0
         */
        return (array) apply_filters(Hooks::PREVIEW_QUERY_ARGS_FILTER, $this->preview_query_args(), $this);
    }

    /**
     * Subclasses that preview a query (archive, search) return their base
     * WP_Query args here; single-post types leave it empty.
     *
     * @since 1.0.0
     *
     * @return array<string, mixed>
     */
    protected function preview_query_args(): array
    {
        return [];
    }

    /**
     * The loop item whose context the preview renders in, for a data-source
     * aware preview (Loop Item). Returns null for every other previewable
     * document — a single-post or query-context preview never has one.
     *
     * @since 1.0.0
     */
    public function get_preview_item(): ?LoopItemInterface
    {
        return null;
    }

    /**
     * IDs of the settings in this document's Preview Settings section: the
     * only settings Apply & Preview may store. The Apply button is excluded.
     *
     * @since 1.0.0
     *
     * @return string[]
     */
    public function get_preview_setting_keys(): array
    {
        $keys = [];

        foreach ((array) $this->get_controls() as $id => $control) {
            if (
                self::PREVIEW_SECTION === ($control['section'] ?? '')
                && self::PREVIEW_APPLY !== $id
                && Controls_Manager::BUTTON !== ($control['type'] ?? '')
                && Controls_Manager::SECTION !== ($control['type'] ?? '')
            ) {
                $keys[] = (string) $id;
            }
        }

        return $keys;
    }

    /**
     * Render the shared "Preview Settings" section. Subclasses call this from
     * register_controls() after their own controls so it sits in the Settings tab.
     *
     * @since 1.0.0
     */
    protected function register_preview_section(): void
    {
        $this->start_controls_section(
            self::PREVIEW_SECTION,
            [
                'label' => esc_html__('Preview Settings', 'elemacy'),
                'tab'   => Controls_Manager::TAB_SETTINGS,
            ]
        );

        $this->register_preview_controls();

        $this->add_control(
            self::PREVIEW_APPLY,
            [
                'type'        => Controls_Manager::BUTTON,
                'text'        => esc_html__('Apply & Preview', 'elemacy'),
                'event'       => self::APPLY_EVENT,
                'button_type' => 'success',
                'separator'   => 'before',
                'description' => esc_html__('Preview this template with the selected content.', 'elemacy'),
            ]
        );

        $this->end_controls_section();
    }
}
