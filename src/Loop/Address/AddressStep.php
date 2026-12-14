<?php

namespace Elemacy\Loop\Address;

defined('ABSPATH') || exit;

use InvalidArgumentException;

/**
 * One step of an item address: what kind of thing the item points to (a post,
 * a term, an ACF row, ...) and where it is within its parent. The locator's
 * meaning belongs to the resolver registered for the kind; core never reads it.
 *
 * @since 1.0.0
 */
final class AddressStep
{
    /**
     * The step of an item no resolver can rebuild; it still counts toward depth.
     *
     * @since 1.0.0
     */
    public const OPAQUE = 'opaque';

    /**
     * Kind of thing the step points to.
     *
     * @since 1.0.0
     *
     * @var string
     */
    private string $kind;
    /**
     * Position of the item within its parent, read by its resolver.
     *
     * @since 1.0.0
     *
     * @var string
     */
    private string $locator;

    /**
     * Sets up a step, rejecting a bad kind or an empty locator.
     *
     * @since 1.0.0
     *
     * @throws InvalidArgumentException On a malformed kind or an empty locator.
     */
    public function __construct(string $kind, string $locator)
    {
        if (!preg_match('/\A[a-z0-9_]{1,32}\z/', $kind) || '' === $locator) {
            throw new InvalidArgumentException('An address step needs a lowercase kind and a locator.');
        }

        $this->kind = $kind;
        $this->locator = $locator;
    }

    /**
     * Creates a step for an item that no resolver can rebuild.
     *
     * @since 1.0.0
     */
    public static function opaque(string $identity): self
    {
        return new self(self::OPAQUE, '' !== $identity ? $identity : '-');
    }

    /**
     * Returns the step's kind.
     *
     * @since 1.0.0
     */
    public function kind(): string
    {
        return $this->kind;
    }

    /**
     * Returns the step's locator.
     *
     * @since 1.0.0
     */
    public function locator(): string
    {
        return $this->locator;
    }

    /**
     * Checks whether the step cannot be rebuilt.
     *
     * @since 1.0.0
     */
    public function is_opaque(): bool
    {
        return self::OPAQUE === $this->kind;
    }

    /**
     * Returns the step as a kind and encoded locator string.
     *
     * @since 1.0.0
     */
    public function canonical(): string
    {
        return $this->kind . ':' . rawurlencode($this->locator);
    }

    /**
     * Parses a step from its string form, or returns null if malformed.
     *
     * @since 1.0.0
     */
    public static function from_canonical(string $part): ?self
    {
        $parts = explode(':', $part, 2);

        if (2 !== count($parts)) {
            return null;
        }

        try {
            return new self($parts[0], rawurldecode($parts[1]));
        } catch (InvalidArgumentException $error) {
            return null;
        }
    }
}
