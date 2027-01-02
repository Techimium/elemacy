<?php

namespace Elemacy\TemplateLibrary\DTO;

defined('ABSPATH') || exit;

use Elemacy\Http\DTO\DTO;

/**
 * Data needed to create a block template.
 *
 * @since 1.0.0
 */
class CreateBlockTemplateDTO extends DTO
{
    /**
     * Title of the new block template.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public $title;

    /**
     * Library type of the new block template.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public $type;

    /**
     * Post status of the new block template, published when not set.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public $status;
}
