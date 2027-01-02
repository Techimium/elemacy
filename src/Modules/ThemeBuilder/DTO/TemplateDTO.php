<?php

namespace Elemacy\Modules\ThemeBuilder\DTO;

defined('ABSPATH') || exit;

use Elemacy\Http\DTO\DTO;

/**
 * A theme template as returned by the template service.
 *
 * @since 1.0.0
 */
class TemplateDTO extends DTO
{
    /**
     * Post ID of the template.
     *
     * @since 1.0.0
     *
     * @var mixed
     */
    public $id;
    /**
     * Title of the template.
     *
     * @since 1.0.0
     *
     * @var mixed
     */
    public $title;
    /**
     * Template type, such as header or single.
     *
     * @since 1.0.0
     *
     * @var mixed
     */
    public $type;
    /**
     * Post status of the template.
     *
     * @since 1.0.0
     *
     * @var mixed
     */
    public $status;
    /**
     * User ID of the template's author.
     *
     * @since 1.0.0
     *
     * @var mixed
     */
    public $author;
    /**
     * Creation date of the template in GMT.
     *
     * @since 1.0.0
     *
     * @var mixed
     */
    public $date;

    /**
     * Display condition rules of the template.
     *
     * @since 1.0.0
     *
     * @var ConditionRuleDTO[]
     */
    public $conditions = [];
}
