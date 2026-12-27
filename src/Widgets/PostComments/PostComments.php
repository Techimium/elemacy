<?php

namespace Elemacy\Widgets\PostComments;

defined('ABSPATH') || exit;

use Elementor\Controls_Manager;
use Elementor\Plugin;
use Elemacy\Widgets\BaseWidget;

/**
 * Widget that shows the current post's comments and the comment form, for
 * Single templates. It uses the theme's own comments template when the theme
 * has one, and WordPress's comment list and form otherwise.
 *
 * @since 1.0.0
 */
class PostComments extends BaseWidget
{
    /**
     * Returns the Post Comments widget's name.
     *
     * @since 1.0.0
     */
    public function get_name(): string
    {
        return 'elemacy-post-comments';
    }

    /**
     * Returns the Post Comments widget's title.
     *
     * @since 1.0.0
     */
    public function get_title(): string
    {
        return esc_html__('Elemacy Post Comments', 'elemacy');
    }

    /**
     * Returns the Post Comments widget's icon class.
     *
     * @since 1.0.0
     */
    public function get_icon(): string
    {
        return 'eicon-comments';
    }

    /**
     * Returns the Post Comments widget's search keywords.
     *
     * @since 1.0.0
     */
    public function get_keywords(): array
    {
        return ['comments', 'comment form', 'discussion', 'single', 'post'];
    }

    /**
     * Adds a note on where the comments come from. Their look is the theme's
     * or WordPress's.
     *
     * @since 1.0.0
     */
    protected function register_controls(): void
    {
        $this->start_controls_section('section_comments', [
            'label' => esc_html__('Comments', 'elemacy'),
        ]);

        $this->add_control('comments_note', [
            'type'            => Controls_Manager::RAW_HTML,
            'raw'             => esc_html__('Shows the comments and comment form of the post being viewed. It uses your theme\'s comments template when it has one, and WordPress\'s otherwise. Comments are turned on per post, in its Discussion settings.', 'elemacy'),
            'content_classes' => 'elementor-descriptor',
        ]);

        $this->end_controls_section();
    }

    /**
     * Prints the comments of the post being viewed, on singular requests and
     * in the editor preview; nothing elsewhere, and nothing for a post whose
     * comments are closed and that has none.
     *
     * @since 1.0.0
     */
    protected function render(): void
    {
        $editing = $this->is_editing();
        $post = get_post();

        if (!$post instanceof \WP_Post || (!$editing && !is_singular())) {
            return;
        }

        $open = comments_open($post);

        if (!$open && 0 === (int) get_comments_number($post)) {
            if ($editing) {
                echo '<div class="elemacy-post-comments__notice">'
                    . esc_html__('Comments are closed for the preview post, so visitors see nothing here. Turn them on in the post\'s Discussion settings, or preview another post.', 'elemacy')
                    . '</div>';
            }

            return;
        }

        echo '<div class="elemacy-post-comments">';

        if ($this->theme_has_comments_template()) {
            $this->theme_template();
        } else {
            $this->core_markup($post, $open);
        }

        echo '</div>';
    }

    /**
     * The theme's comments.php. comments_template() prints only on singular
     * requests unless $withcomments is set, which the editor preview needs.
     *
     * @since 1.0.0
     */
    private function theme_template(): void
    {
        global $withcomments;

        $previous = $withcomments;
        $withcomments = true; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Read by comments_template().

        try {
            comments_template();
        } finally {
            $withcomments = $previous; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restores the value above.
        }
    }

    /**
     * WordPress's comment list and form, printed directly: a theme with no
     * comments.php (every block theme) would otherwise get WordPress's
     * deprecated fallback template.
     *
     * @since 1.0.0
     */
    private function core_markup(\WP_Post $post, bool $open): void
    {
        $comments = get_comments([
            'post_id' => $post->ID,
            'status'  => 'approve',
            'order'   => 'ASC',
        ]);

        if ($comments) {
            $count = count($comments);

            echo '<h2 class="elemacy-post-comments__title">'
                /* translators: %s: number of comments. */
                . esc_html(sprintf(_n('%s comment', '%s comments', $count, 'elemacy'), number_format_i18n($count)))
                . '</h2>';
            echo '<ol class="elemacy-post-comments__list comment-list">';
            wp_list_comments([
                'style' => 'ol',
                'short_ping' => true,
            ], $comments);
            echo '</ol>';
        }

        if ($open) {
            comment_form([], $post->ID);
        }
    }

    /**
     * Whether the active theme, or its parent, ships a comments.php.
     * locate_template() is no test: it falls back to WordPress's deprecated
     * theme-compat template.
     *
     * @since 1.0.0
     */
    private function theme_has_comments_template(): bool
    {
        return file_exists(get_stylesheet_directory() . '/comments.php')
            || file_exists(get_template_directory() . '/comments.php');
    }

    /**
     * Whether the widget is rendering in the Elementor editor or its preview.
     *
     * @since 1.0.0
     */
    private function is_editing(): bool
    {
        $plugin = Plugin::$instance;

        return (isset($plugin->editor) && $plugin->editor->is_edit_mode())
            || (isset($plugin->preview) && $plugin->preview->is_preview_mode());
    }
}
