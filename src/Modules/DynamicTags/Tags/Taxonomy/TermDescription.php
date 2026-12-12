<?php
namespace Elemacy\Modules\DynamicTags\Tags\Taxonomy;

use Elemacy\Modules\DynamicTags\Services\Taxonomy;
use Elementor\Core\DynamicTags\Tag;
use Elementor\Modules\DynamicTags\Module;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Dynamic tag that shows the description of the current term.
 *
 * @since 1.0.0
 */
class TermDescription extends Tag
{
    /**
     * Returns the Term Description tag's unique name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy-term-description';
    }

    /**
     * Returns the Term Description tag's title.
     *
     * @since 1.0.0
     */
    public function get_title()
    {
        return esc_html__('Term Description', 'elemacy');
    }

    /**
     * Returns the group the Term Description tag is listed under.
     *
     * @since 1.0.0
     */
    public function get_group()
    {
        return 'elemacy';
    }

    /**
     * Returns the control categories the Term Description tag can feed.
     *
     * @since 1.0.0
     */
    public function get_categories()
    {
        return [Module::TEXT_CATEGORY];
    }

    /**
     * Prints the current term's description as safe HTML.
     *
     * @since 1.0.0
     */
    public function render()
    {
        $term = Taxonomy::get_current_term();

        if (!$term) {
            return;
        }

        $description = term_description($term->term_id);

        if (empty($description)) {
            return;
        }

        echo wp_kses_post($description);
    }
}
