<?php

namespace Elemacy\Modules\Popups\DTO;

defined('ABSPATH') || exit;

use Elemacy\Http\DTO\DTO;

/**
 * Data submitted to update a popup.
 *
 * @since 1.0.0
 */
class UpdatePopupDTO extends DTO
{
    /**
     * ID of the popup to update.
     *
     * @since 1.0.0
     *
     * @var int
     */
    public $id;

    /**
     * New title of the popup.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public $title;

    /**
     * New popup type.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public $type;

    /**
     * New post status of the popup.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public $status;

    /**
     * New display conditions of the popup.
     *
     * @since 1.0.0
     *
     * @var array
     */
    public $conditions;

    /**
     * New triggers of the popup.
     *
     * @since 1.0.0
     *
     * @var array
     */
    public $triggers;

    /**
     * New display rules of the popup.
     *
     * @since 1.0.0
     *
     * @var array
     */
    public $rules;
}
