<?php

namespace Elemacy\Modules\Popups\Rules;

defined('ABSPATH') || exit;

use Elemacy\Modules\Popups\Contracts\RuleInterface;
use Elemacy\Modules\Popups\DTO\RuleDTO;

/**
 * Base class of popup display rules with default behaviour.
 *
 * @since 1.0.0
 */
abstract class BaseRule implements RuleInterface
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
     * Returns the saved params with the rule's name as the type.
     *
     * @since 1.0.0
     */
    public function to_js_config(RuleDTO $dto): array
    {
        // The registered type must win regardless of anything already stored
        // in params: put it last so array_merge()'s "later key
        // wins" behavior can never let a params['type'] value masquerade as
        // a different rule to the client engine.
        return array_merge(
            is_array($dto->params) ? $dto->params : [],
            ['type' => $this->get_name()]
        );
    }

    /**
     * Returns true so the rule passes on the server by default.
     *
     * @since 1.0.0
     */
    public function check(RuleDTO $dto): bool
    {
        return true;
    }

    /**
     * Returns false so the rule is left to the browser by default.
     *
     * @since 1.0.0
     */
    public function is_server_evaluable(): bool
    {
        return false;
    }

    /**
     * Returns false as a rule is a working implementation by default.
     *
     * @since 1.0.0
     */
    public function is_placeholder(): bool
    {
        return false;
    }
}
