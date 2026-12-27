<?php
namespace Elemacy\Modules\DynamicTags\Tags\Archive;

use Elemacy\Modules\DynamicTags\Support\VisitorText;
use Elementor\Controls_Manager;
use Elementor\Core\DynamicTags\Tag;
use Elementor\Modules\DynamicTags\Module;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Dynamic tag that outputs the archive or search results title.
 *
 * @since 1.0.0
 */
class ArchiveTitle extends Tag
{
    /**
     * Returns the Archive Title tag's name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy-archive-title';
    }

    /**
     * Returns the Archive Title tag's title.
     *
     * @since 1.0.0
     */
    public function get_title()
    {
        return esc_html__('Archive Title', 'elemacy');
    }

    /**
     * Returns the panel group of the Archive Title tag.
     *
     * @since 1.0.0
     */
    public function get_group()
    {
        return 'elemacy';
    }

    /**
     * Returns the value categories of the Archive Title tag.
     *
     * @since 1.0.0
     */
    public function get_categories()
    {
        return [Module::TEXT_CATEGORY];
    }

    /**
     * Registers the Archive Title tag's Remove Prefix switch.
     *
     * @since 1.0.0
     */
    protected function register_controls()
    {
        $this->add_control(
            'remove_prefix',
            [
                'label' => esc_html__('Remove Prefix', 'elemacy'),
                'description' => esc_html__('Remove the "Category:", "Tag:", "Author:" prefix.', 'elemacy'),
                'type' => Controls_Manager::SWITCHER,
                'default' => 'yes',
            ]
        );
    }

    /**
     * Prints the archive title, or a search results heading on search pages.
     *
     * @since 1.0.0
     */
    public function render()
    {
        // WordPress's archive title has no search case and would say "Archives".
        // The heading names the search, so Remove Prefix (which strips an archive
        // kind's prefix) does not apply. get_search_query() is already escaped.
        if (is_search()) {
            /* translators: %s: the visitor's search term. */
            echo VisitorText::without_shortcodes(wp_kses_post(sprintf(esc_html__('Search Results for: %s', 'elemacy'), get_search_query()))); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped here; the helper only encodes square brackets.

            return;
        }

        // WordPress has no blog-home case either and would say "Archives":
        // the posts page is titled by its page, a front-page blog by the site.
        if (is_home()) {
            $posts_page = (int) get_option('page_for_posts');
            echo VisitorText::without_shortcodes(esc_html($posts_page > 0 ? get_the_title($posts_page) : get_bloginfo('name'))); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped here; the helper only encodes square brackets.

            return;
        }

        $title = get_the_archive_title();

        if ('yes' === $this->get_settings('remove_prefix')) {
            $title = preg_replace('/^[^:]+:\s*/', '', $title);
        }

        echo wp_kses_post($title);
    }
}
