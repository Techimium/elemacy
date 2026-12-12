<?php

namespace Elemacy\Modules\ThemeBuilder\DTO;

defined('ABSPATH') || exit;

use Elemacy\Http\DTO\DTO;

/**
 * Data needed to create a theme template.
 *
 * @since 1.0.0
 */
class CreateTemplateDTO extends DTO
{
    /**
     * Title of the new template.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public $title;
    /**
     * Template type, such as header or single.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public $type;
    /**
     * Post status of the new template, draft when not set.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public $status;
    /**
     * Display condition rules to save with the template.
     *
     * @since 1.0.0
     *
     * @var array
     */
    public $conditions;
}
