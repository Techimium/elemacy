<?php

namespace Elemacy\Modules\FormBuilder\Contracts;

defined('ABSPATH') || exit;

/**
 * Handed to {@see \Elemacy\Core\Hooks::FORM_SOURCES_REGISTER_ACTION}
 * listeners. Adds a form source.
 *
 * @since 1.0.0
 */
interface FormSourceRegistrarInterface
{
    /**
     * Adds a form source under its key.
     *
     * @since 1.0.0
     *
     * @return bool False when refused: the key is already taken.
     */
    public function register(FormSourceInterface $source): bool;
}
