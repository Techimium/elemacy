<?php

namespace Elemacy\Modules\Popups\Triggers;

defined('ABSPATH') || exit;

use Elemacy\Modules\Popups\Contracts\TriggerInterface;
use Elemacy\Modules\Popups\DTO\TriggerDTO;

/**
 * Base class of popup triggers with default behaviour.
 *
 * @since 1.0.0
 */
abstract class BaseTrigger implements TriggerInterface
{
    /**
     * Returns an empty settings schema by default.
     *
     * @since 1.0.0
     */
    public function get_config_schema(): array
    {
        return [];
    }

    /**
     * Returns the saved params with the trigger's name as the type.
     *
     * @since 1.0.0
     */
    public function to_js_config(TriggerDTO $dto): array
    {
        // The registered type must win regardless of anything already stored
        // in params: put it last so array_merge()'s "later key
        // wins" behavior can never let a params['type'] value masquerade as
        // a different trigger to the client engine.
        return array_merge(
            is_array($dto->params) ? $dto->params : [],
            ['type' => $this->get_name()]
        );
    }

    /**
     * Returns false as a trigger is a working implementation by default.
     *
     * @since 1.0.0
     */
    public function is_placeholder(): bool
    {
        return false;
    }
}
