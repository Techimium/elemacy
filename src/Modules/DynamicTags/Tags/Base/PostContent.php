<?php

namespace Elemacy\Modules\DynamicTags\Tags\Base;

use Elemacy\Elementor\Compatibility\Capabilities;
use Elemacy\Elementor\Compatibility\SameDocumentContentRenderer;
use Elemacy\Elementor\Rendering\AtomicStylesRenderer;
use Elementor\Core\DynamicTags\Tag;
use Elementor\Modules\DynamicTags\Module;

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

/**
 * Dynamic tag that outputs the full content of the current post.
 *
 * @since 1.0.0
 */
class PostContent extends Tag
{
    /**
     * IDs of the posts this tag is rendering, used to stop recursion.
     *
     * @since 1.0.0
     *
     * @var array<int, true> Post IDs currently being rendered by this tag,
     *                        keyed by ID. Guards against recursion: Elementor's
     *                        own document-switching (switch_to_document() /
     *                        restore_document(), used internally by
     *                        get_builder_content()) has no cycle protection of
     *                        its own, so rendering a post's own content from
     *                        inside that same post's render (its own page, or a
     *                        Theme Builder template applied to it) would
     *                        otherwise recurse until the request crashes.
     */
    protected static $rendering = [];

    /**
     * Current nesting depth of this tag's renders.
     *
     * @since 1.0.0
     *
     * @var int Nesting depth of the current render() call chain. $rendering is
     *          only cleared once this returns to 0, so a cycle is blocked while
     *          two separate, unrelated top-level uses of this tag targeting the
     *          same post on one page still both render - matching Elementor
     *          Pro's Skin_Content_Base::render_post_content() exactly.
     */
    protected static $level = 0;

    /**
     * Returns the Post Content tag's name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy-post-content';
    }

    /**
     * Returns the Post Content tag's title.
     *
     * @since 1.0.0
     */
    public function get_title()
    {
        return __('Post Content', 'elemacy');
    }

    /**
     * Returns the panel group of the Post Content tag.
     *
     * @since 1.0.0
     */
    public function get_group()
    {
        return 'elemacy';
    }

    /**
     * Returns the value categories of the Post Content tag.
     *
     * @since 1.0.0
     */
    public function get_categories()
    {
        return [Module::TEXT_CATEGORY];
    }

    /**
     * Prints the post's content or password form, guarding against recursion.
     *
     * @since 1.0.0
     */
    public function render()
    {
        $post_id = get_the_ID();

        // Checked first, before the recursion guard or either render path,
        // matching Elementor Pro's Skin_Content_Base::render_post_content():
        // a password-protected post's real content (Elementor-built or
        // classic) must never reach the output when the password hasn't been
        // supplied - get_builder_content()'s return value is echoed directly
        // here, never passed through the `the_content` filter, so it has no
        // chance to be gated by anything else.
        if (post_password_required($post_id)) {
            echo get_the_password_form($post_id); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WP core template output, already safe.

            return;
        }

        if (isset(self::$rendering[$post_id])) {
            return;
        }

        ++self::$level;
        self::$rendering[$post_id] = true;

        try {
            $this->render_content($post_id);
        } finally {
            // A thrown render must still release this post id and unwind the
            // nesting depth - otherwise a single failed render would leave
            // $rendering permanently stuck for the rest of the request,
            // silently blocking every later legitimate use of this tag for
            // the same post.
            --self::$level;

            if (0 === self::$level) {
                self::$rendering = [];
            }
        }
    }

    /**
     * Prints the Elementor or classic content of a post, using the fallback if empty.
     *
     * @since 1.0.0
     *
     * @param int $post_id
     * @return void
     */
    protected function render_content($post_id)
    {
        if ($this->capabilities()->plugin_loaded() && !$this->is_own_document_already_rendering($post_id)) {
            // SameDocumentContentRenderer owns get_builder_content($id, true)
            // (the lower-level call with no same-post recursion guard of its
            // own, matching what Elementor Pro's own equivalent widget uses
            // for this exact case - get_builder_content_for_display() would
            // refuse to render a post the same as get_the_ID(), which is
            // always true for this tag) plus finally-based editor-mode and
            // document-switch-stack restoration around it.
            $content = $this->same_document_renderer()->render($post_id);

            if (!empty($content)) {
                // get_builder_content(..., true) already inlines classic CSS
                // natively; it has no equivalent for atomic-widgets CSS, so
                // that half is bridged the same way Loop widgets already do.
                $atomic_css = $this->atomic_styles_renderer()->render_base($post_id);

                if ('' !== $atomic_css) {
                    echo '<style id="' . esc_attr('elemacy-post-content-' . $post_id) . '">' . $atomic_css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS generated by Elementor's own renderer, not user input.
                }

                echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor's get_builder_content() returns fully-rendered and escaped HTML.

                return;
            }
        }

        $content = get_the_content();

        if (empty($content)) {
            $content = $this->get_settings('fallback');
        }

        $content = apply_filters('the_content', $content);

        if (empty($content)) {
            return;
        }

        echo wp_kses_post($content);
    }

    /**
     * Returns the renderer for atomic widget CSS.
     *
     * @since 1.0.0
     *
     * @return AtomicStylesRenderer
     */
    protected function atomic_styles_renderer()
    {
        return new AtomicStylesRenderer();
    }

    /**
     * Returns the renderer for Elementor-built post content.
     *
     * @since 1.0.0
     *
     * @return SameDocumentContentRenderer
     */
    protected function same_document_renderer()
    {
        return new SameDocumentContentRenderer();
    }

    /**
     * Returns the Elementor capability checker.
     *
     * @since 1.0.0
     *
     * @return Capabilities
     */
    protected function capabilities()
    {
        return new Capabilities();
    }

    /**
     * Whether $post_id's own document is the one Elementor is actively rendering
     * right now - i.e. this tag is embedded directly in a post's own design and
     * targets that same post (its natural, un-embedded render is already in
     * progress).
     *
     * @since 1.0.0
     *
     * @param int $post_id
     * @return bool
     */
    protected function is_own_document_already_rendering($post_id)
    {
        $current_document = \Elementor\Plugin::instance()->documents->get_current();

        return $current_document && $post_id === (int) $current_document->get_main_id();
    }
}
