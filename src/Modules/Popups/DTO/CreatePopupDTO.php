<?php

namespace Elemacy\Modules\Popups\DTO;

defined('ABSPATH') || exit;

use Elemacy\Http\DTO\DTO;

/**
 * Data submitted to create a popup.
 *
 * @since 1.0.0
 */
class CreatePopupDTO extends DTO
{
    /**
     * Title of the new popup.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public $title;

    /**
     * Popup type of the new popup.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public $type;

    /**
     * Post status of the new popup.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public $status;

    /**
     * Display conditions of the new popup.
     *
     * @since 1.0.0
     *
     * @var array
     */
    public $conditions;

    /**
     * Triggers of the new popup.
     *
     * @since 1.0.0
     *
     * @var array
     */
    public $triggers;

    /**
     * Display rules of the new popup.
     *
     * @since 1.0.0
     *
     * @var array
     */
    public $rules;
}
