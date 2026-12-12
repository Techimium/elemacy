<?php

namespace Elemacy\Modules\LoopBuilder\Widgets\PostCarousel;

use Elemacy\Loop\Contracts\LoopDataSourceInterface;
use Elemacy\Loop\DTO\LoopResultDTO;
use Elemacy\Modules\LoopBuilder\Widgets\Controls\SliderSection;
use Elemacy\Modules\LoopBuilder\Widgets\Controls\SliderStyleSection;
use Elemacy\Modules\LoopBuilder\Widgets\PostWidget;
use Elementor\Controls_Manager;

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

/**
 * Posts as a slider of cards, with no template to build.
 *
 * @since 1.0.0
 */
class PostCarousel extends PostWidget
{
    /**
     * Returns the Post Carousel widget's name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy-post-carousel';
    }

    /**
     * Returns the Post Carousel widget's title.
     *
     * @since 1.0.0
     */
    public function get_title()
    {
        return esc_html__('Post Carousel', 'elemacy');
    }

    /**
     * Returns the Post Carousel widget's icon.
     *
     * @since 1.0.0
     */
    public function get_icon()
    {
        return 'eicon-posts-carousel';
    }

    /**
     * Returns the Post Carousel widget's search keywords.
     *
     * @since 1.0.0
     */
    public function get_keywords()
    {
        return ['posts', 'carousel', 'slider', 'blog', 'custom post type', 'cpt'];
    }

    /**
     * Returns the Post Carousel widget's style handles.
     *
     * @since 1.0.0
     */
    public function get_style_depends()
    {
        return ['e-swiper', 'elemacy-loop-carousel', 'elemacy-post-card'];
    }

    /**
     * Returns the Post Carousel widget's script handles.
     *
     * @since 1.0.0
     */
    public function get_script_depends()
    {
        // loop-carousel.js handles both carousels.
        return ['swiper', 'elemacy-loop-carousel'];
    }

    /**
     * Returns the Post Carousel widget's label for the item count control.
     *
     * @since 1.0.0
     */
    public function items_count_label(): string
    {
        return esc_html__('Posts to Show', 'elemacy');
    }

    /**
     * Registers the Post Carousel widget's controls.
     *
     * @since 1.0.0
     */
    protected function register_controls()
    {
        $this->register_layout_section();
        $this->register_query_section();
        $this->register_card_content_section();
        SliderSection::register($this);
        $this->register_card_style_sections();
        SliderStyleSection::register($this);
    }

    /**
     * Adds the Post Carousel item count and slide layout controls.
     *
     * @since 1.0.0
     */
    private function register_layout_section(): void
    {
        $this->start_controls_section(
            'section_layout',
            [
                'label' => esc_html__('Layout', 'elemacy'),
                'tab' => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->register_layout_page_size();
        SliderSection::register_slide_controls($this);
        $this->update_control('equal_height', ['default' => 'yes']);

        $this->end_controls_section();
    }

    /**
     * Renders the post cards as a carousel.
     *
     * @since 1.0.0
     */
    protected function render_list(array $settings, LoopDataSourceInterface $source, LoopResultDTO $result, int $page): void
    {
        $this->render_slider($settings, $result);
    }
}
