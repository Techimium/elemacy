<?php

namespace Elemacy\Conditions\Support;

defined('ABSPATH') || exit;

/**
 * Localized labels for condition groups (keyed by ConditionInterface::get_type()).
 *
 * @since 1.0.0
 */
class ConditionGroups
{
    /**
     * Returns the translated label of a condition type.
     *
     * @since 1.0.0
     */
    public static function label(string $type): string
    {
        switch ($type) {
            case 'general':
                return __('General', 'elemacy');
            case 'singular':
                return __('Singular', 'elemacy');
            case 'archive':
                return __('Archive', 'elemacy');
            case 'search':
                return __('Search', 'elemacy');
            default:
                return ucfirst($type);
        }
    }
}
