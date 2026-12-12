<?php

namespace Elemacy\TemplateLibrary;

use Elemacy\Core\Capabilities\FeatureAvailability;
use Elemacy\Core\Capabilities\RegistryIdentifierGuard;
use Elemacy\TemplateLibrary\Contracts\LibraryTypeRegistrarInterface;

defined('ABSPATH') || exit;

/**
 * In-memory registry of the library item types modules have declared. Populated
 * during module init and via Hooks::LIBRARY_TYPES_REGISTER_ACTION; never
 * persisted.
 *
 * @since 1.0.0
 */
class TypeRegistry implements LibraryTypeRegistrarInterface
{
    /**
     * Shared instance of the registry.
     *
     * @since 1.0.0
     *
     * @var self|null
     */
    protected static ?self $instance = null;

    /**
     * Registered type definitions, keyed by name.
     *
     * @since 1.0.0
     *
     * @var array<string, TypeDefinition>
     */
    protected array $types = [];

    /**
     * Returns the shared type registry.
     *
     * @since 1.0.0
     */
    public static function instance(): self
    {
        if (static::$instance === null) {
            static::$instance = new static();
        }

        return static::$instance;
    }

    /**
     * Adds a type definition unless the registry guard refuses its name.
     *
     * @since 1.0.0
     */
    public function register(TypeDefinition $definition): self
    {
        $name = $definition->name;

        if (RegistryIdentifierGuard::accepts('Library type', $name, $this->types[$name] ?? null, $definition)) {
            $this->types[$name] = $definition;
        }

        return $this;
    }

    /**
     * Returns the type definition with this name, or null.
     *
     * @since 1.0.0
     */
    public function get(string $name): ?TypeDefinition
    {
        return $this->types[$name] ?? null;
    }

    /**
     * Whether a stored library type identifier is still registered by any
     * module. No Pro-placeholder concept exists for this registry today, so
     * this only distinguishes a live registration from an unregistered one.
     *
     * @since 1.0.0
     */
    public function get_availability(string $name): FeatureAvailability
    {
        return $this->get($name) !== null
            ? FeatureAvailability::available()
            : FeatureAvailability::unknown_identifier($name);
    }

    /**
     * Returns every registered type definition.
     *
     * @since 1.0.0
     *
     * @return TypeDefinition[]
     */
    public function all(): array
    {
        return array_values($this->types);
    }

    /**
     * Returns the type definitions that belong to a group.
     *
     * @since 1.0.0
     *
     * @return TypeDefinition[]
     */
    public function by_group(string $group): array
    {
        return array_values(array_filter(
            $this->types,
            static fn (TypeDefinition $type): bool => $type->group === $group
        ));
    }

    /**
     * Returns the type names that belong to a group.
     *
     * @since 1.0.0
     *
     * @return string[]
     */
    public function names_in_group(string $group): array
    {
        return array_map(
            static fn (TypeDefinition $type): string => $type->name,
            $this->by_group($group)
        );
    }
}
