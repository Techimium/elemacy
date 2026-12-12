<?php

namespace Elemacy\TemplateLibrary\DTO;

defined('ABSPATH') || exit;

use Elemacy\Http\DTO\DTO;

/**
 * A block template as returned by the block template service.
 *
 * @since 1.0.0
 */
class BlockTemplateDTO extends DTO
{
    /**
     * Post ID of the block template.
     *
     * @since 1.0.0
     *
     * @var mixed
     */
    public $id;
    /**
     * Title of the block template.
     *
     * @since 1.0.0
     *
     * @var mixed
     */
    public $title;
    /**
     * Library type of the block template.
     *
     * @since 1.0.0
     *
     * @var mixed
     */
    public $type;
    /**
     * Post status of the block template.
     *
     * @since 1.0.0
     *
     * @var mixed
     */
    public $status;
    /**
     * User ID of the block template's author.
     *
     * @since 1.0.0
     *
     * @var mixed
     */
    public $author;
    /**
     * Creation date of the block template in GMT.
     *
     * @since 1.0.0
     *
     * @var mixed
     */
    public $date;
}
