<?php

namespace Elemacy\Modules\FormBuilder\Contracts;

use Elemacy\Modules\FormBuilder\Settings\Setting;
use Elemacy\Modules\FormBuilder\Submission\ActionResult;
use Elemacy\Modules\FormBuilder\Submission\Submission;

defined('ABSPATH') || exit;

/**
 * Something a valid submission does (send an email, call a webhook, ...).
 * Register one on Hooks::FORM_ACTIONS_REGISTER_ACTION.
 *
 * @since 1.0.0
 */
interface FormActionInterface
{
    /**
     * The saved action identifier, e.g. 'email'. Never change it once released.
     *
     * @since 1.0.0
     */
    public function key(): string;

    /**
     * Returns the action's name as shown in the editor.
     *
     * @since 1.0.0
     */
    public function label(): string;

    /**
     * Returns the settings the action offers in the editor.
     *
     * @since 1.0.0
     *
     * @return Setting[] Shown in the action's own settings section. Every key
     *                   starts with "{key()}_", so actions never collide.
     */
    public function settings(): array;

    /**
     * Read values through the submission and settings through
     * $submission->form()->setting(), never from the request.
     *
     * @since 1.0.0
     */
    public function run(Submission $submission): ActionResult;
}
