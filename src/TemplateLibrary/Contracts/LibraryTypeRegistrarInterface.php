<?php

namespace Elemacy\TemplateLibrary\Contracts;

defined('ABSPATH') || exit;

use Elemacy\TemplateLibrary\TypeDefinition;

/**
 * Handed to {@see \Elemacy\Core\Hooks::LIBRARY_TYPES_REGISTER_ACTION}
 * listeners. Adds a library item type. A name already taken is refused with a
 * developer notice, never an exception: the type already registered stays.
 *
 * @since 1.0.0
 */
interface LibraryTypeRegistrarInterface
{
    /**
     * Adds a library item type, ignoring a name that is already taken.
     *
     * @since 1.0.0
     */
    public function register(TypeDefinition $definition): self;
}
