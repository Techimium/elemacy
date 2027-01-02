<?php

namespace Elemacy\TemplateLibrary\DTO;

defined('ABSPATH') || exit;

use Elemacy\Http\DTO\DTO;

/**
 * Changes to apply to an existing block template.
 *
 * @since 1.0.0
 */
class UpdateBlockTemplateDTO extends DTO
{
    /**
     * Post ID of the block template to update.
     *
     * @since 1.0.0
     *
     * @var int
     */
    public $id;

    /**
     * New title of the block template.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public $title;

    /**
     * New library type of the block template.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public $type;

    /**
     * New post status, unchanged when not set.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public $status;
}
