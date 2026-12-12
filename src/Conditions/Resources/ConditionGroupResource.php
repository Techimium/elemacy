<?php

namespace Elemacy\Conditions\Resources;

defined('ABSPATH') || exit;

use Elemacy\Http\Resource;
use Elemacy\Conditions\Support\ConditionGroups;

/**
 * Serializes a condition group (type + its applicable conditions) for the admin app.
 *
 * @since 1.0.0
 */
class ConditionGroupResource extends Resource
{
    /**
     * Returns the condition group with its type, label and conditions.
     *
     * @since 1.0.0
     */
    public function to_array()
    {
        return [
            'type'       => $this->type,
            'label'      => ConditionGroups::label($this->type),
            'conditions' => ConditionTypeResource::collection($this->conditions),
        ];
    }
}
