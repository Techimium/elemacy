<?php

namespace Elemacy\Elementor\Rendering\Support;

defined('ABSPATH') || exit;

use Elementor\Core\DynamicTags\Dynamic_CSS;
use Elementor\Core\Files\CSS\Post as Post_CSS;

/**
 * Renders a template's classic Elementor CSS as it should resolve for a
 * different "current" post — the escape hatch Elementor's classic CSS pipeline
 * already uses to bypass its cached file whenever a control uses a dynamic
 * tag, borrowed here so each rendered loop item gets its own pass.
 *
 * @since 1.0.0
 */
class LoopDynamicCss extends Dynamic_CSS
{
    /**
     * ID of the template whose data and CSS are used.
     *
     * @since 1.0.0
     *
     * @var int
     */
    protected int $template_id;

    /**
     * Sets up dynamic CSS for one loop item of the template.
     *
     * @since 1.0.0
     */
    public function __construct(string $item_identity, int $template_id)
    {
        $this->template_id = $template_id;

        parent::__construct($item_identity, Post_CSS::create($template_id));
    }

    /**
     * Returns the template ID as the post to read element data from.
     *
     * @since 1.0.0
     */
    protected function get_post_id_for_data()
    {
        return $this->template_id;
    }
}
