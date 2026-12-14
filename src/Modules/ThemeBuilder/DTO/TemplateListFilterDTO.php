<?php

namespace Elemacy\Modules\ThemeBuilder\DTO;

defined('ABSPATH') || exit;

use Elemacy\Http\DTO\DTO;

/**
 * Filters and paging for the theme template list.
 *
 * @since 1.0.0
 */
class TemplateListFilterDTO extends DTO
{
    /**
     * Search text to match templates against.
     *
     * @since 1.0.0
     *
     * @var string|null
     */
    public $search;
    /**
     * Template type to list, or all theme types when empty.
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
     * Number of templates per page.
     *
     * @since 1.0.0
     *
     * @var int|string|null
     */
    public $per_page;
}
