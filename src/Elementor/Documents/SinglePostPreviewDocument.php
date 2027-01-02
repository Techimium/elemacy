<?php

namespace Elemacy\Elementor\Documents;

defined('ABSPATH') || exit;

use Elemacy\Support\PostTypes;
use Elemacy\Core\Constants\PostStatus;
use Elemacy\Elementor\Preview\PreviewPostPicker;
use Elemacy\Elementor\Controls\Query\QueryControl;
use Elemacy\Elementor\Controls\Query\QueryService;

/**
 * Base for previewable documents that render in the context of a single real post
 * (Loop Item, Single template). Provides the shared "Preview Content" post picker
 * and resolves the chosen post; subclasses only declare their type/title/template.
 *
 * @since 1.0.0
 */
abstract class SinglePostPreviewDocument extends PreviewablePageBase
{
    /**
     * Setting ID of the post chosen for the preview.
     *
     * @since 1.0.0
     */
    public const PREVIEW_POST = 'elemacy_preview_post';

    /**
     * Adds the search control for picking the post to preview.
     *
     * @since 1.0.0
     */
    protected function register_preview_controls(): void
    {
        $this->add_control(
            self::PREVIEW_POST,
            [
                'label'        => esc_html__('Preview Content', 'elemacy'),
                'type'         => QueryControl::TYPE,
                'label_block'  => true,
                'placeholder'  => esc_html__('Auto (most recent of the targeted type)', 'elemacy'),
                'autocomplete' => [
                    'object' => QueryService::OBJECT_POST,
                    'query'  => ['post_type' => PostTypes::public_names()],
                ],
                'default'      => '',
                'description'  => esc_html__('Search for a real post to preview this template with. Defaults to the most recent post of the type the display conditions target.', 'elemacy'),
            ]
        );
    }

    /**
     * Returns the chosen published post ID, or the most recent post's.
     *
     * @since 1.0.0
     */
    public function get_preview_post_id(): int
    {
        $selected = (int) $this->get_settings(self::PREVIEW_POST);

        if ($selected > 0 && PostStatus::PUBLISH === get_post_status($selected)) {
            return $selected;
        }

        return $this->most_recent_post_id();
    }

    /**
     * Returns the newest published post of the types this template targets,
     * falling back to the newest Post and then to any public post type.
     *
     * @since 1.0.0
     */
    protected function most_recent_post_id(): int
    {
        return PreviewPostPicker::newest($this->preview_post_types());
    }

    /**
     * The post types this template shows, for choosing its Auto preview post.
     * Empty when it targets no particular type.
     *
     * @since 1.0.0
     *
     * @return string[]
     */
    protected function preview_post_types(): array
    {
        return [];
    }
}
