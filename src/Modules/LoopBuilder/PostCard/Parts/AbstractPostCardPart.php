<?php

namespace Elemacy\Modules\LoopBuilder\PostCard\Parts;

defined('ABSPATH') || exit;

use Elemacy\Modules\LoopBuilder\Contracts\PostCardPartInterface;
use Elemacy\Widgets\BaseWidget;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Core\Kits\Documents\Tabs\Global_Colors;
use Elementor\Core\Kits\Documents\Tabs\Global_Typography;

/**
 * What most parts share: a plain text style section and no row grouping.
 *
 * @since 1.0.0
 */
abstract class AbstractPostCardPart implements PostCardPartInterface
{
    /**
     * Returns false so adjacent rows of a part are not grouped by default.
     *
     * @since 1.0.0
     */
    public function groups_adjacent_rows(): bool
    {
        return false;
    }

    /**
     * Returns the markup placed between grouped rows, which is empty by default.
     *
     * @since 1.0.0
     */
    public function join(array $row): string
    {
        return '';
    }

    /**
     * Adds a style section with the part's text styling controls.
     *
     * @since 1.0.0
     */
    public function register_style_section(BaseWidget $widget): void
    {
        $this->open_style_section($widget);
        $this->add_text_style_controls($widget, '.elemacy-post-card__part--' . $this->key());
        $widget->end_controls_section();
    }

    /**
     * Starts the part's section on the widget's Style tab.
     *
     * @since 1.0.0
     */
    protected function open_style_section(BaseWidget $widget): void
    {
        $widget->start_controls_section(
            'section_card_' . $this->key() . '_style',
            [
                'label' => $this->label(),
                'tab' => Controls_Manager::TAB_STYLE,
            ]
        );
    }

    /**
     * Adds colour, typography, alignment and spacing controls for the selector.
     *
     * @since 1.0.0
     *
     * @param BaseWidget $widget
     * @param string     $selector The part's CSS selector.
     * @return void
     */
    protected function add_text_style_controls(BaseWidget $widget, string $selector): void
    {
        $prefix = 'card_' . $this->key() . '_';
        $target = '{{WRAPPER}} ' . $selector;

        $widget->add_control(
            $prefix . 'color',
            [
                'label' => esc_html__('Color', 'elemacy'),
                'type' => Controls_Manager::COLOR,
                'global' => ['default' => $this->global_color()],
                'selectors' => [$target . ', ' . $target . ' a' => 'color: {{VALUE}};'],
            ]
        );

        $widget->add_control(
            $prefix . 'hover_color',
            [
                'label' => esc_html__('Link Hover Color', 'elemacy'),
                'type' => Controls_Manager::COLOR,
                'selectors' => [$target . ' a:hover' => 'color: {{VALUE}};'],
            ]
        );

        $widget->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name' => $prefix . 'typography',
                'global' => ['default' => $this->global_typography()],
                'selector' => $target . ', ' . $target . ' a',
            ]
        );

        $widget->add_responsive_control(
            $prefix . 'align',
            [
                'label' => esc_html__('Alignment', 'elemacy'),
                'type' => Controls_Manager::CHOOSE,
                'options' => [
                    'left' => [
                        'title' => esc_html__('Left', 'elemacy'),
                        'icon' => 'eicon-text-align-left',
                    ],
                    'center' => [
                        'title' => esc_html__('Center', 'elemacy'),
                        'icon' => 'eicon-text-align-center',
                    ],
                    'right' => [
                        'title' => esc_html__('Right', 'elemacy'),
                        'icon' => 'eicon-text-align-right',
                    ],
                ],
                'selectors' => [$target => 'text-align: {{VALUE}};'],
            ]
        );

        $widget->add_responsive_control(
            $prefix . 'spacing',
            [
                'label' => esc_html__('Spacing', 'elemacy'),
                'type' => Controls_Manager::SLIDER,
                'size_units' => ['px', 'em', 'rem'],
                'range' => [
                    'px' => [
                        'min' => 0,
                        'max' => 100,
                    ],
                ],
                'selectors' => [$target => 'margin-bottom: {{SIZE}}{{UNIT}};'],
            ]
        );
    }

    /**
     * The global colour this part's text starts with: the site's Text colour.
     *
     * @since 1.0.0
     */
    protected function global_color(): string
    {
        return Global_Colors::COLOR_TEXT;
    }

    /**
     * The global typography this part's text starts with: the site's Text style.
     *
     * @since 1.0.0
     */
    protected function global_typography(): string
    {
        return Global_Typography::TYPOGRAPHY_TEXT;
    }

    /**
     * A control limiting a selector to a number of lines per device.
     *
     * @since 1.0.0
     */
    protected function add_line_limit_control(BaseWidget $widget, string $selector): void
    {
        $widget->add_responsive_control(
            'card_' . $this->key() . '_lines',
            [
                'label' => esc_html__('Maximum Lines', 'elemacy'),
                'type' => Controls_Manager::NUMBER,
                'min' => 1,
                'selectors' => ['{{WRAPPER}} ' . $selector => 'display: -webkit-box; -webkit-box-orient: vertical; overflow: hidden; -webkit-line-clamp: {{VALUE}};'],
            ]
        );
    }
}
