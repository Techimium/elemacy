<?php

namespace Elemacy\Core\Capabilities;

defined('ABSPATH') || exit;

/**
 * Shared identifier validation for the plugin's domain registries
 * (TemplateLibrary\TypeRegistry, Loop\LoopDataSourceRegistry,
 * Loop\Address\AddressStepResolverRegistry, Conditions\ConditionManager,
 * Popups\Services\{Rule,Trigger}Manager).
 *
 * A refused registration never throws. Registries fill on `init`, outside any
 * error boundary, so an exception there would take down every request the day
 * two plugins claim one identifier. The entry already registered keeps being
 * served and the conflict is reported to developers instead.
 *
 * @since 1.0.0
 */
final class RegistryIdentifierGuard
{
    /**
     * Identifiers that no registry entry may use.
     *
     * @since 1.0.0
     */
    private const RESERVED_IDENTIFIERS = ['', 'type', 'id', 'unknown'];

    /**
     * Whether an identifier may be registered at all. A reserved one collides
     * with a discriminator or structural key in these domains' wire formats;
     * it is reported and refused.
     *
     * @since 1.0.0
     */
    public static function accepts_identifier(string $domain, string $identifier): bool
    {
        if (!in_array(strtolower(trim($identifier)), self::RESERVED_IDENTIFIERS, true)) {
            return true;
        }

        return self::refuse(sprintf(
            '%s identifier "%s" is reserved and cannot be registered.',
            $domain,
            $identifier
        ));
    }

    /**
     * Whether the incoming entry may take the identifier. The caller stores it
     * only when this returns true; otherwise the existing entry stays.
     *
     * Replacement is directional. A real implementation may supersede a
     * placeholder stand-in: that is how an add-on takes over the identifier
     * its free counterpart holds a placeholder for. The reverse never is: a
     * placeholder displacing a working implementation only downgrades a live
     * feature. Two different real implementations are a conflict, and the
     * first one registered wins.
     *
     * @since 1.0.0
     *
     * @param string      $domain     Human-readable registry name for the notice (e.g. "Condition").
     * @param string      $identifier The identifier the incoming entry is trying to claim.
     * @param object|null $existing   The entry currently registered under $identifier, if any.
     * @param object      $incoming   The entry attempting to register.
     */
    public static function accepts(string $domain, string $identifier, ?object $existing, object $incoming): bool
    {
        if (!self::accepts_identifier($domain, $identifier)) {
            return false;
        }

        if ($existing === null || $existing === $incoming) {
            return true;
        }

        // Anything may supersede a placeholder: the real implementation it stands
        // in for, or another stand-in.
        if (self::is_placeholder($existing)) {
            return true;
        }

        // Loose object equality: same class AND equal property values. This
        // treats re-declaring an identical plain descriptor (TypeDefinition)
        // or a stateless service re-registered by an uncertain bootstrap
        // order (e.g. AcfRepeaterDataSource) as a no-op, while two
        // distinct classes — or the same class with different field values —
        // claiming one identifier is a genuine conflict.
        // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual -- deliberate: PHP's loose `==` on two objects compares class + all property values, which `===` (identity) cannot express.
        if ($existing == $incoming) {
            return true;
        }

        // Past this point $existing is a real implementation and $incoming is
        // a different entry: a placeholder trying to displace it, or a second
        // real implementation colliding with it. The notice tells them apart.
        $reason = self::is_placeholder($incoming)
            ? 'keeping it and ignoring the unavailable stand-in %s.'
            : 'keeping it and ignoring %s.';

        return self::refuse(sprintf(
            '%s identifier "%s" is already registered by %s; ' . $reason,
            $domain,
            $identifier,
            get_class($existing),
            get_class($incoming)
        ));
    }

    /**
     * Reports a refused registration to developers and returns false.
     *
     * @since 1.0.0
     */
    private static function refuse(string $message): bool
    {
        _doing_it_wrong(__CLASS__, esc_html($message), '1.0.0');

        return false;
    }

    /**
     * Whether an entry reports itself as a non-functional stand-in. An entry
     * from a domain that has no such concept is never one.
     *
     * @since 1.0.0
     */
    private static function is_placeholder(object $entry): bool
    {
        return method_exists($entry, 'is_placeholder') && $entry->is_placeholder();
    }
}
