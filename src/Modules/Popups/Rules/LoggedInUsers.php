<?php

namespace Elemacy\Modules\Popups\Rules;

defined('ABSPATH') || exit;

use Elemacy\Modules\Popups\DTO\RuleDTO;

/**
 * Hide the popup for logged-in users. Enforced server-side: when a logged-in
 * user is detected the popup is dropped before it ever reaches the client, so
 * this rule is excluded from the frontend config.
 *
 * @since 1.0.0
 */
class LoggedInUsers extends BaseRule
{
    /**
     * Returns the logged-in users rule's name.
     *
     * @since 1.0.0
     */
    public function get_name(): string
    {
        return 'logged_in';
    }

    /**
     * Returns the logged-in users rule's label.
     *
     * @since 1.0.0
     */
    public function get_label(): string
    {
        return __('Hide for logged-in users', 'elemacy');
    }

    /**
     * Returns an empty schema as the logged-in users rule has no settings.
     *
     * @since 1.0.0
     */
    public function get_config_schema(): array
    {
        return [];
    }

    /**
     * Returns true as the logged-in users rule is checked on the server.
     *
     * @since 1.0.0
     */
    public function is_server_evaluable(): bool
    {
        return true;
    }

    /**
     * Passes only for visitors who are not logged in.
     *
     * @since 1.0.0
     */
    public function check(RuleDTO $dto): bool
    {
        return ! is_user_logged_in();
    }

    /**
     * Returns the logged-in users rule's browser config.
     *
     * @since 1.0.0
     */
    public function to_js_config(RuleDTO $dto): array
    {
        return ['type' => 'logged_in'];
    }
}
