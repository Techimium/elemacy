<?php

namespace Elemacy\Modules\LoopBuilder\PostCard\Parts;

defined('ABSPATH') || exit;

use Elemacy\Modules\LoopBuilder\PostCard\PostCardContext;
use Elemacy\Widgets\BaseWidget;
use Elementor\Controls_Manager;
use Elementor\Repeater;
use WP_Post;
use Elementor\Core\Kits\Documents\Tabs\Global_Colors;
use Elementor\Core\Kits\Documents\Tabs\Global_Typography;

/**
 * The post's title.
 *
 * @since 1.0.0
 */
final class TitlePart extends AbstractPostCardPart
{
    /**
     * HTML tags allowed for the card title.
     *
     * @since 1.0.0
     */
    private const TAGS = ['h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'p', 'span'];

    /**
     * Returns the Title part's key.
     *
     * @since 1.0.0
     */
    public function key(): string
    {
        return 'title';
    }

    /**
     * Returns the Title part's label.
     *
     * @since 1.0.0
     */
    public function label(): string
    {
        return esc_html__('Title', 'elemacy');
    }

    /**
     * Returns the Title part's default row settings.
     *
     * @since 1.0.0
     */
    public function defaults(): array
    {
        return [
            'title_tag' => 'h3',
            'title_link' => 'yes',
        ];
    }

    /**
     * Adds the Title part's content controls to the card rows.
     *
     * @since 1.0.0
     */
    public function register_row_controls(Repeater $rows, array $condition): void
    {
        $defaults = $this->defaults();

        $rows->add_control(
            'title_tag',
            [
                'label' => esc_html__('HTML Tag', 'elemacy'),
                'type' => Controls_Manager::SELECT,
                'options' => array_combine(self::TAGS, self::TAGS),
                'default' => $defaults['title_tag'],
                'condition' => $condition,
            ]
        );

        $rows->add_control(
            'title_link',
            [
                'label' => esc_html__('Link to Post', 'elemacy'),
                'type' => Controls_Manager::SWITCHER,
                'return_value' => 'yes',
                'default' => $defaults['title_link'],
                'condition' => $condition,
            ]
        );
    }

    /**
     * Titles start with the site's Primary colour.
     *
     * @since 1.0.0
     */
    protected function global_color(): string
    {
        return Global_Colors::COLOR_PRIMARY;
    }

    /**
     * Titles start with the site's Primary typography.
     *
     * @since 1.0.0
     */
    protected function global_typography(): string
    {
        return Global_Typography::TYPOGRAPHY_PRIMARY;
    }

    /**
     * Adds the title's style section, including a line limit control.
     *
     * @since 1.0.0
     */
    public function register_style_section(BaseWidget $widget): void
    {
        $this->open_style_section($widget);
        $this->add_text_style_controls($widget, '.elemacy-post-card__part--title');
        $this->add_line_limit_control($widget, '.elemacy-post-card__title');
        $widget->end_controls_section();
    }

    /**
     * Returns the post title in the chosen tag, linked to the post if the row asks.
     *
     * @since 1.0.0
     */
    public function render(WP_Post $post, array $row, PostCardContext $card): string
    {
        $title = get_the_title($post);

        if ('' === $title) {
            return '';
        }

        $tag = in_array($row['title_tag'], self::TAGS, true) ? $row['title_tag'] : 'h3';
        $text = esc_html($title);

        if ('yes' === $row['title_link']) {
            $text = '<a class="elemacy-post-card__link" href="' . esc_url(get_permalink($post)) . '"' . $card->link_attributes() . '>' . $text . '</a>';
        }

        return '<' . $tag . ' class="elemacy-post-card__title">' . $text . '</' . $tag . '>';
    }
}
