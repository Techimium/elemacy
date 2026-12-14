<?php

namespace Elemacy\Modules\ThemeBuilder\DTO;

defined('ABSPATH') || exit;

use Elemacy\Http\DTO\DTO;

/**
 * Changes to apply to an existing theme template.
 *
 * @since 1.0.0
 */
class UpdateTemplateDTO extends DTO
{
    /**
     * Post ID of the template to update.
     *
     * @since 1.0.0
     *
     * @var int
     */
    public $id;

    /**
     * New title of the template.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public $title;

    /**
     * New template type, unchanged when not set.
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

    /**
     * New display condition rules, unchanged when not set.
     *
     * @since 1.0.0
     *
     * @var array
     */
    public $conditions;
}
