<?php

namespace Elemacy\Widgets\Resources;

defined('ABSPATH') || exit;

use Elemacy\Http\Resource;

/**
 * REST representation of a widget in the Widgets screen.
 *
 * @since 1.0.0
 */
class WidgetListResource extends Resource
{
    /**
     * Returns the widget's name, title, icon, description and switch state.
     *
     * @since 1.0.0
     */
    public function to_array()
    {
        return [
            'name' => $this->name,
            'title' => $this->title,
            'icon' => $this->icon,
            'description' => $this->description,
            'is_enabled' => $this->is_enabled,
        ];
    }
}
