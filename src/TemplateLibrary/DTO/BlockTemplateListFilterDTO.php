<?php

namespace Elemacy\TemplateLibrary\DTO;

defined('ABSPATH') || exit;

use Elemacy\Http\DTO\DTO;

/**
 * Filters and paging for the block template list.
 *
 * @since 1.0.0
 */
class BlockTemplateListFilterDTO extends DTO
{
    /**
     * Search text to match block templates against.
     *
     * @since 1.0.0
     *
     * @var string|null
     */
    public $search;

    /**
     * Block type to list, or all block types when empty.
     *
     * @since 1.0.0
     *
     * @var string|null
     */
    public $type;

    /**
     * Post status to list, or any status when empty.
     *
     * @since 1.0.0
     *
     * @var string|null
     */
    public $status;

    /**
     * Page number of the list, starting at 1.
     *
     * @since 1.0.0
     *
     * @var int|string|null
     */
    public $page;

    /**
     * Number of block templates per page.
     *
     * @since 1.0.0
     *
     * @var int|string|null
     */
    public $per_page;
}
