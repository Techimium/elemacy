<?php
namespace Elemacy\Modules\DynamicTags\Tags\Taxonomy;

use Elemacy\Modules\DynamicTags\Services\Taxonomy;
use Elementor\Core\DynamicTags\Tag;
use Elementor\Modules\DynamicTags\Module;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Dynamic tag that shows how many posts the current term has.
 *
 * @since 1.0.0
 */
class TermCount extends Tag
{
    /**
     * Returns the Term Count tag's unique name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy-term-count';
    }

    /**
     * Returns the Term Count tag's title.
     *
     * @since 1.0.0
     */
    public function get_title()
    {
        return esc_html__('Term Count', 'elemacy');
    }

    /**
     * Returns the group the Term Count tag is listed under.
     *
     * @since 1.0.0
     */
    public function get_group()
    {
        return 'elemacy';
    }

    /**
     * Returns the control categories the Term Count tag can feed.
     *
     * @since 1.0.0
     */
    public function get_categories()
    {
        return [Module::NUMBER_CATEGORY, Module::TEXT_CATEGORY];
    }

    /**
     * Prints the post count of the loop or archive term.
     *
     * @since 1.0.0
     */
    public function render()
    {
        $term = Taxonomy::get_current_term();

        if (!$term) {
            return;
        }

        echo esc_html((string) $term->count);
    }
}
