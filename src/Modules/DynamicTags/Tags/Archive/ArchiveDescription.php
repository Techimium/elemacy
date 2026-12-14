<?php
namespace Elemacy\Modules\DynamicTags\Tags\Archive;

use Elementor\Core\DynamicTags\Tag;
use Elementor\Modules\DynamicTags\Module;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Dynamic tag that outputs the archive description.
 *
 * @since 1.0.0
 */
class ArchiveDescription extends Tag
{
    /**
     * Returns the Archive Description tag's name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy-archive-description';
    }

    /**
     * Returns the Archive Description tag's title.
     *
     * @since 1.0.0
     */
    public function get_title()
    {
        return esc_html__('Archive Description', 'elemacy');
    }

    /**
     * Returns the panel group of the Archive Description tag.
     *
     * @since 1.0.0
     */
    public function get_group()
    {
        return 'elemacy';
    }

    /**
     * Returns the value categories of the Archive Description tag.
     *
     * @since 1.0.0
     */
    public function get_categories()
    {
        return [Module::TEXT_CATEGORY];
    }

    /**
     * Prints the description of the current archive.
     *
     * @since 1.0.0
     */
    public function render()
    {
        echo wp_kses_post(get_the_archive_description());
    }
}
