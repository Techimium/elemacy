<?php

namespace Elemacy\Modules\LoopBuilder\PostCard\Parts;

defined('ABSPATH') || exit;

use Elemacy\Modules\LoopBuilder\PostCard\PostCardContext;
use Elemacy\Modules\LoopBuilder\PostCard\PostCardText;
use Elemacy\Widgets\BaseWidget;
use Elementor\Controls_Manager;
use Elementor\Repeater;
use WP_Post;

/**
 * A manual excerpt, or a trimmed version of the post's own text.
 *
 * @since 1.0.0
 */
final class ExcerptPart extends AbstractPostCardPart
{
    /**
     * Returns the Excerpt part's key.
     *
     * @since 1.0.0
     */
    public function key(): string
    {
        return 'excerpt';
    }

    /**
     * Returns the Excerpt part's label.
     *
     * @since 1.0.0
     */
    public function label(): string
    {
        return esc_html__('Excerpt', 'elemacy');
    }

    /**
     * Returns the Excerpt part's default row settings.
     *
     * @since 1.0.0
     */
    public function defaults(): array
    {
        return [
            'excerpt_length' => 25,
            'excerpt_unit' => 'words',
            'excerpt_trim_manual' => '',
        ];
    }

    /**
     * Adds the Excerpt part's content controls to the card rows.
     *
     * @since 1.0.0
     */
    public function register_row_controls(Repeater $rows, array $condition): void
    {
        $defaults = $this->defaults();

        $rows->add_control(
            'excerpt_length',
            [
                'label' => esc_html__('Length', 'elemacy'),
                'type' => Controls_Manager::NUMBER,
                'min' => 1,
                'default' => $defaults['excerpt_length'],
                'condition' => $condition,
            ]
        );

        $rows->add_control(
            'excerpt_unit',
            [
                'label' => esc_html__('Count', 'elemacy'),
                'type' => Controls_Manager::SELECT,
                'options' => [
                    'words' => esc_html__('Words', 'elemacy'),
                    'characters' => esc_html__('Characters', 'elemacy'),
                ],
                'default' => $defaults['excerpt_unit'],
                'condition' => $condition,
            ]
        );

        $rows->add_control(
            'excerpt_trim_manual',
            [
                'label' => esc_html__('Apply to Manual Excerpts', 'elemacy'),
                'type' => Controls_Manager::SWITCHER,
                'return_value' => 'yes',
                'default' => $defaults['excerpt_trim_manual'],
                'condition' => $condition,
            ]
        );
    }

    /**
     * Adds the excerpt's style section, including a line limit control.
     *
     * @since 1.0.0
     */
    public function register_style_section(BaseWidget $widget): void
    {
        $this->open_style_section($widget);
        $this->add_text_style_controls($widget, '.elemacy-post-card__part--excerpt');
        $this->add_line_limit_control($widget, '.elemacy-post-card__part--excerpt');
        $widget->end_controls_section();
    }

    /**
     * Returns the manual excerpt or trimmed post content, escaped.
     *
     * @since 1.0.0
     */
    public function render(WP_Post $post, array $row, PostCardContext $card): string
    {
        if (post_password_required($post)) {
            return '';
        }

        $manual = trim(wp_strip_all_tags($post->post_excerpt));
        $text = '' !== $manual ? $manual : PostCardText::plain_content($post);

        if ('' === $text) {
            return '';
        }

        if ('' === $manual || 'yes' === $row['excerpt_trim_manual']) {
            $text = PostCardText::trim($text, (int) $row['excerpt_length'], (string) $row['excerpt_unit']);
        }

        return esc_html($text);
    }
}
