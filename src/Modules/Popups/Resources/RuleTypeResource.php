<?php

namespace Elemacy\Modules\Popups\Resources;

defined('ABSPATH') || exit;

use Elemacy\Core\Capabilities\FeatureAvailability;
use Elemacy\Http\Resource;

/**
 * Serializes a single advanced rule (RuleInterface) for the admin app.
 *
 * @since 1.0.0
 */
class RuleTypeResource extends Resource
{
    /**
     * Returns the rule type's name, label, settings schema and availability.
     *
     * @since 1.0.0
     */
    public function to_array()
    {
        return [
            'value'               => $this->get_name(),
            'label'               => $this->get_label(),
            'is_placeholder'             => $this->is_placeholder(),
            'is_server_evaluable' => $this->is_server_evaluable(),
            'params_schema'       => $this->get_config_schema(),
            // Every entry here came from RuleManager::get_all(), so it is by
            // definition registered — "unknown" cannot occur; only whether
            // it is a real implementation or a non-functional Pro placeholder.
            // Type-list resources expose availability too, not just the
            // per-saved-instance resources.
            'availability'        => ($this->is_placeholder()
                ? FeatureAvailability::inactive_extension($this->get_name())
                : FeatureAvailability::available())->to_array(),
        ];
    }
}
