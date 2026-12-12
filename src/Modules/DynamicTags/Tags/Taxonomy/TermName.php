<?php
namespace Elemacy\Modules\DynamicTags\Tags\Taxonomy;

use Elemacy\Modules\DynamicTags\Services\Taxonomy;
use Elementor\Core\DynamicTags\Tag;
use Elementor\Modules\DynamicTags\Module;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Dynamic tag that shows the name of the current term.
 *
 * @since 1.0.0
 */
class TermName extends Tag
{
    /**
     * Returns the Term Name tag's unique name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy-term-name';
    }

    /**
     * Returns the Term Name tag's title.
     *
     * @since 1.0.0
     */
    public function get_title()
    {
        return esc_html__('Term Name', 'elemacy');
    }

    /**
     * Returns the group the Term Name tag is listed under.
     *
     * @since 1.0.0
     */
    public function get_group()
    {
        return 'elemacy';
    }

    /**
     * Returns the control categories the Term Name tag can feed.
     *
     * @since 1.0.0
     */
    public function get_categories()
    {
        return [Module::TEXT_CATEGORY];
    }

    /**
     * Prints the current term's name.
     *
     * @since 1.0.0
     */
    public function render()
    {
        $term = Taxonomy::get_current_term();

        if (!$term) {
            return;
        }

        echo esc_html($term->name);
    }
}
