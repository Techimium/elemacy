<?php

namespace Elemacy\Modules\Popups\Contracts;

defined('ABSPATH') || exit;

use Elemacy\Modules\Popups\DTO\PopupDTO;

/**
 * Whether a popup can be shown to anyone at all: published, not
 * password-protected, with content, and with every trigger, rule and condition
 * it uses available. Which pages it targets, and which visitors its rules
 * allow, are not part of this check.
 *
 * @since 1.0.0
 */
interface PopupEligibilityInterface
{
    /**
     * Checks whether a popup can be shown, leaving pages and visitors aside.
     *
     * @since 1.0.0
     */
    public function is_runtime_eligible(PopupDTO $popup): bool;
}
