<?php

namespace Elemacy\Http;

defined('ABSPATH') || exit;

use Elemacy\Core\Hooks;

/**
 * The address a public request is counted against by every rate limit.
 *
 * @since 1.0.0
 */
final class ClientAddress
{
    /**
     * Where the IPv4 address starts in a packed ::ffff:a.b.c.d address.
     *
     * @since 1.0.0
     */
    private const MAPPED_IPV4_OFFSET = 12;

    /**
     * Length in bytes of an IPv6 /64 network prefix.
     *
     * @since 1.0.0
     */
    private const IPV6_NETWORK_BYTES = 8;

    /**
     * The address of the current request, grouped as in group(). Forwarding
     * headers are never trusted: a site behind a proxy or CDN returns the real
     * address through the filter, once for every limit.
     *
     * @since 1.0.0
     */
    public static function current(): string
    {
        $connecting = sanitize_text_field(wp_unslash((string) ($_SERVER['REMOTE_ADDR'] ?? '')));
        /**
         * Filters the client IP address that rate limits count against.
         *
         * @since 1.0.0
         */
        $address = apply_filters(Hooks::CLIENT_IP_FILTER, $connecting);

        // An answer that is not an address must not open a new allowance.
        if (!is_string($address) || false === filter_var($address, FILTER_VALIDATE_IP)) {
            $address = $connecting;
        }

        return self::group($address);
    }

    /**
     * An IPv4 address as is, an IPv6 address as its /64 network. One subscriber
     * commonly owns a whole /64, so counting single addresses would let it
     * rotate past a limit.
     *
     * @since 1.0.0
     */
    public static function group(string $address): string
    {
        if (false === filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            return $address;
        }

        $packed = (string) inet_pton($address);

        if (str_repeat("\0", 10) . "\xff\xff" === substr($packed, 0, self::MAPPED_IPV4_OFFSET)) {
            return (string) inet_ntop(substr($packed, self::MAPPED_IPV4_OFFSET));
        }

        return 'v6:' . bin2hex(substr($packed, 0, self::IPV6_NETWORK_BYTES));
    }
}
