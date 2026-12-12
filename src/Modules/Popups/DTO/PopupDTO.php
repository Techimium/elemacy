<?php

namespace Elemacy\Modules\Popups\DTO;

defined('ABSPATH') || exit;

use Elemacy\Http\DTO\DTO;

/**
 * A stored popup with its settings, conditions, triggers and rules.
 *
 * @since 1.0.0
 */
class PopupDTO extends DTO
{
    /**
     * Post ID of the popup.
     *
     * @since 1.0.0
     *
     * @var mixed
     */
    public $id;
    /**
     * Title of the popup.
     *
     * @since 1.0.0
     *
     * @var mixed
     */
    public $title;
    /**
     * Popup type, such as popup or topbar.
     *
     * @since 1.0.0
     *
     * @var mixed
     */
    public $type;
    /**
     * Post status of the popup.
     *
     * @since 1.0.0
     *
     * @var mixed
     */
    public $status;
    /**
     * User ID of the popup's author.
     *
     * @since 1.0.0
     *
     * @var mixed
     */
    public $author;
    /**
     * Creation date of the popup in GMT.
     *
     * @since 1.0.0
     *
     * @var mixed
     */
    public $date;

    /**
     * Display conditions of the popup.
     *
     * @since 1.0.0
     *
     * @var \Elemacy\Conditions\DTO\ConditionRuleDTO[]
     */
    public $conditions = [];

    /**
     * Triggers that open the popup.
     *
     * @since 1.0.0
     *
     * @var TriggerDTO[]
     */
    public $triggers = [];

    /**
     * Display rules that limit when the popup shows.
     *
     * @since 1.0.0
     *
     * @var RuleDTO[]
     */
    public $rules = [];
}
