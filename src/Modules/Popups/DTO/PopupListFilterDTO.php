<?php

namespace Elemacy\Modules\Popups\DTO;

defined('ABSPATH') || exit;

use Elemacy\Http\DTO\DTO;

/**
 * Filters and paging options for listing popups.
 *
 * @since 1.0.0
 */
class PopupListFilterDTO extends DTO
{
    /**
     * Search term to match popups against.
     *
     * @since 1.0.0
     *
     * @var string|null
     */
    public $search;

    /**
     * Popup type to limit the list to.
     *
     * @since 1.0.0
     *
     * @var string|null
     */
    public $type;

    /**
     * Post status to limit the list to.
     *
     * @since 1.0.0
     *
     * @var string|null
     */
    public $status;

    /**
     * Page number of the results.
     *
     * @since 1.0.0
     *
     * @var int|string|null
     */
    public $page;

    /**
     * Number of popups per page.
     *
     * @since 1.0.0
     *
     * @var int|string|null
     */
    public $per_page;
}
