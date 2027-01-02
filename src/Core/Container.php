<?php

namespace Elemacy\Core;

defined('ABSPATH') || exit;

use Elemacy\Core\Contracts\ContainerInterface;
use Exception;
use ReflectionClass;
use ReflectionNamedType;

/**
 * Reflection container with explicit interface-to-factory bindings. Lifetime
 * is chosen explicitly: See docs/ARCHITECTURE.md § Composition and injection.
 *
 * @since 1.0.0
 */
class Container implements ContainerInterface
{
    /**
     * Stores the single shared container.
     *
     * @since 1.0.0
     *
     * @var static
     */
    protected static $instance = null;

    /**
     * Cached shared instances, keyed by class or contract name.
     *
     * @since 1.0.0
     *
     * @var array<class-string,object>
     */
    protected array $shared = [];

    /**
     * Registered factories and their lifetimes, keyed by contract name.
     *
     * @since 1.0.0
     *
     * @var array<class-string,array{factory: callable, lifetime: self::SHARED|self::FRESH}>
     */
    protected array $bindings = [];

    /**
     * Contracts currently being built, for cycle detection — instance state
     * rather than a call-stack parameter, so a cycle reached through a
     * bound factory calling back into make()/singleton() is caught exactly
     * like one reached through plain constructor auto-wiring.
     *
     * @since 1.0.0
     *
     * @var string[]
     */
    protected array $resolving = [];

    /**
     * Use instance(). Binds ContainerInterface to this container, so a
     * service that needs the container can type-hint the contract.
     *
     * @since 1.0.0
     */
    protected function __construct() {
        $this->bind(ContainerInterface::class, static fn (self $container) => $container);
    }

    /**
     * Returns the shared Container instance.
     *
     * @since 1.0.0
     *
     * @return self
     */
    public static function instance(): self
    {
        if (static::$instance === null) {
            static::$instance = new static();
        }

        return static::$instance;
    }

    /**
     * Whether a shared instance of the class is already cached.
     *
     * @since 1.0.0
     *
     * @param string $class_name Fully-qualified class name.
     * @return bool
     */
    public function has(string $class_name): bool
    {
        return isset($this->shared[$class_name]);
    }

    /**
     * Registers an explicit factory for a contract — an interface name, or a
     * concrete class name whose construction a factory (rather than plain
     * reflection) should own.
     *
     * @since 1.0.0
     *
     * @param class-string             $contract
     * @param callable(self): object   $factory
     * @param self::SHARED|self::FRESH $lifetime
     * @throws Exception If $lifetime is neither SHARED nor FRESH.
     */
    public function bind(string $contract, callable $factory, string $lifetime = self::SHARED): void
    {
        if (!in_array($lifetime, [self::SHARED, self::FRESH], true)) {
            /* translators: %s: lifetime value */
            throw new Exception(sprintf(esc_html__('Unknown lifetime %s: use Container::SHARED or Container::FRESH.', 'elemacy'), esc_html($lifetime)));
        }

        $this->bindings[$contract] = [
            'factory' => $factory,
            'lifetime' => $lifetime,
        ];
        unset($this->shared[$contract]);
    }

    /**
     * Whether a contract has an explicit factory registered.
     *
     * @since 1.0.0
     */
    public function bound(string $contract): bool
    {
        return isset($this->bindings[$contract]);
    }

    /**
     * Builds a fresh instance every call — unless $class_name has an
     * explicit 'shared' binding, in which case that binding's lifetime
     * governs instead (make() requesting freshness does not override an
     * explicit shared registration).
     *
     * @since 1.0.0
     *
     * @param string $class_name Fully-qualified class/interface name to resolve.
     * @return object The resolved instance.
     * @throws Exception If the class/contract can't be resolved (see build()).
     */
    public function make(string $class_name): object
    {
        return $this->resolve($class_name, self::FRESH);
    }

    /**
     * Returns the one shared instance, building and caching it on first
     * request — unless $class_name has an explicit 'fresh' binding, in
     * which case that binding's lifetime governs instead.
     *
     * @since 1.0.0
     *
     * @param string $class_name Fully-qualified class/interface name to resolve.
     * @return object The shared instance.
     * @throws Exception If the class/contract can't be resolved (see build()).
     */
    public function singleton(string $class_name): object
    {
        return $this->resolve($class_name, self::SHARED);
    }

    /**
     * Returns an instance of the class, using its binding or auto-wiring it.
     *
     * @since 1.0.0
     *
     * @param string                   $class_name The class to build.
     * @param self::SHARED|self::FRESH $default_lifetime Lifetime to use when
     *   $class_name has no explicit binding: FRESH for make()'s own
     *   top-level call, SHARED for singleton()'s and for every auto-wired
     *   nested dependency — an explicit binding's own registered lifetime
     *   always takes priority over this default.
     * @throws Exception When $class_name depends on itself, directly or through its dependencies.
     */
    protected function resolve(string $class_name, string $default_lifetime): object
    {
        if (in_array($class_name, $this->resolving, true)) {
            /* translators: %s: Class name */
            throw new Exception(sprintf(esc_html__('Circular dependency detected for class %s.', 'elemacy'), esc_html($class_name)));
        }

        if (isset($this->bindings[$class_name])) {
            return $this->resolve_binding($class_name);
        }

        if ($default_lifetime === self::FRESH) {
            return $this->tracked($class_name, fn () => $this->build($class_name));
        }

        if (!isset($this->shared[$class_name])) {
            $this->shared[$class_name] = $this->tracked($class_name, fn () => $this->build($class_name));
        }

        return $this->shared[$class_name];
    }

    /**
     * Returns the instance from a bound factory, caching it if shared.
     *
     * @since 1.0.0
     */
    protected function resolve_binding(string $class_name): object
    {
        $binding = $this->bindings[$class_name];

        if ($binding['lifetime'] === self::SHARED && isset($this->shared[$class_name])) {
            return $this->shared[$class_name];
        }

        $instance = $this->tracked($class_name, fn () => ($binding['factory'])($this));

        if ($binding['lifetime'] === self::SHARED) {
            $this->shared[$class_name] = $instance;
        }

        return $instance;
    }

    /**
     * Runs $build with $class_name pushed onto the cycle-detection stack for
     * its duration, guaranteeing it is popped again even if $build throws.
     *
     * @since 1.0.0
     */
    protected function tracked(string $class_name, callable $build): object
    {
        $this->resolving[] = $class_name;

        try {
            return $build();
        } finally {
            array_pop($this->resolving);
        }
    }

    /**
     * Instantiates a class via reflection, recursively resolving its
     * constructor's class-typed parameters (each through resolve(), so a
     * parameter type with its own binding is honored even here) and, for a
     * builtin-typed parameter, using its default value.
     *
     * @since 1.0.0
     *
     * @param string $class_name Fully-qualified class name to instantiate.
     * @return object The new instance.
     * @throws Exception If the class/interface doesn't exist, is an unbound
     *                    interface or abstract class, has a non-public
     *                    constructor, or a required parameter cannot be
     *                    resolved.
     */
    protected function build(string $class_name): object
    {
        if (!class_exists($class_name) && !interface_exists($class_name)) {
            /* translators: %s: Class name */
            throw new Exception(sprintf(esc_html__('Class %s does not exist.', 'elemacy'), esc_html($class_name)));
        }

        $reflector = new ReflectionClass($class_name);

        if ($reflector->isInterface()) {
            /* translators: %s: Interface name */
            throw new Exception(sprintf(esc_html__('No binding is registered for contract %s. Register one with Container::bind() before resolving it.', 'elemacy'), esc_html($class_name)));
        }

        if ($reflector->isAbstract()) {
            /* translators: %s: Class name */
            throw new Exception(sprintf(esc_html__('Class %s is abstract and cannot be instantiated.', 'elemacy'), esc_html($class_name)));
        }

        $constructor = $reflector->getConstructor();

        if (!$constructor) {
            return new $class_name();
        }

        if (!$constructor->isPublic()) {
            /* translators: %s: Class name */
            throw new Exception(sprintf(esc_html__('Class %s has a non-public constructor and cannot be instantiated.', 'elemacy'), esc_html($class_name)));
        }

        $dependencies = [];

        foreach ($constructor->getParameters() as $parameter) {
            $type = $parameter->getType();

            if ($type instanceof ReflectionNamedType && !$type->isBuiltin()) {
                $dependencies[] = $this->resolve($type->getName(), self::SHARED);

                continue;
            }

            if ($parameter->isDefaultValueAvailable()) {
                $dependencies[] = $parameter->getDefaultValue();

                continue;
            }

            if (!$type instanceof ReflectionNamedType) {
                /* translators: %s: Parameter name */
                throw new Exception(sprintf(esc_html__('Parameter %s must have a single class type hint. Union or intersection types are not supported.', 'elemacy'), esc_html($parameter->getName())));
            }

            /* translators: %s: Parameter name */
            throw new Exception(sprintf(esc_html__('Parameter %s has no default value and is not a class type the container can auto-wire. Register a Container::bind() factory for this class instead — factories, not this reflection path, are responsible for scalar configuration.', 'elemacy'), esc_html($parameter->getName())));
        }

        return $reflector->newInstanceArgs($dependencies);
    }
}
