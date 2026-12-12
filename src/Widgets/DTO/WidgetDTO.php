<?php

namespace Elemacy\Widgets\DTO;

defined('ABSPATH') || exit;

use Elemacy\Http\DTO\DTO;

/**
 * A widget's details and switch state.
 *
 * @since 1.0.0
 */
class WidgetDTO extends DTO
{
    /**
     * Elementor name of the widget.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public $name;

    /**
     * Title of the widget.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public $title;

    /**
     * Icon of the widget.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public $icon;

    /**
     * Short description of the widget.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public $description;

    /**
     * Whether the widget is switched on.
     *
     * @since 1.0.0
     *
     * @var bool
     */
    public $is_enabled;

    /**
     * PHP class name of the widget.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public $class;
}
