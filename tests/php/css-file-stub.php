<?php

/**
 * Elementor's post CSS file stand-in. Kept out of elementor-stubs.php on
 * purpose: several earlier checks assert that \Elementor\Core\Files\CSS\Post is
 * absent, so run.php requires this only after them (just before the
 * TemplateRenderer inline-CSS checks, which are the last block it runs).
 */

namespace Elementor\Core\Files\CSS;

/**
 * Faithful to the real class's get_post_id()/get_meta() shape, the two
 * members TemplateRenderer::print_dropped_inline_css reads. Tests set
 * $meta and $post_id directly.
 */
class Post
{
    /** @var int */
    public $post_id = 0;

    /** @var array<string, mixed> */
    public $meta = ['status' => '', 'css' => ''];

    public function get_post_id()
    {
        return $this->post_id;
    }

    public function get_meta($property = null)
    {
        return $this->meta;
    }
}
