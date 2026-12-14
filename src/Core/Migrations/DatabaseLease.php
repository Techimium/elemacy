<?php

namespace Elemacy\Core\Migrations;

defined('ABSPATH') || exit;

/**
 * Non-autoloaded, atomically claimed lease for bounded idempotent migration steps.
 *
 * @since 1.0.0
 */
final class DatabaseLease
{
    /**
     * Stores the option name that holds the lease.
     *
     * @since 1.0.0
     *
     * @var string
     */
    private string $key;
    /**
     * Stores the token of the held lease, empty when none is held.
     *
     * @since 1.0.0
     *
     * @var string
     */
    private string $token = '';

    /**
     * Sets up a lease stored under the given option name.
     *
     * @since 1.0.0
     */
    public function __construct(string $key)
    {
        $this->key = $key;
    }

    /**
     * Claims the lease for the given seconds if it is free or expired.
     *
     * @since 1.0.0
     */
    public function acquire(int $ttl): bool
    {
        global $wpdb;
        $token = (time() + max(1, $ttl)) . ':' . wp_generate_uuid4();
        $insert = $wpdb->query($wpdb->prepare("INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')", $this->key, $token));
        if (1 === $insert || (false !== $insert && 1 === $wpdb->query($wpdb->prepare("UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND CAST(SUBSTRING_INDEX(option_value, ':', 1) AS UNSIGNED) <= %d", $token, $this->key, time())))) {
            $this->token = $token;
            return true;
        }
        return false;
    }

    /**
     * Throws if this lease has expired or is no longer held.
     *
     * @since 1.0.0
     */
    public function assert_owned(): void
    {
        global $wpdb;
        $current = $wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $this->key));
        if ($this->token === '' || $current !== $this->token || (int) $this->token <= time()) {
            throw new \RuntimeException('Migration lease expired; the idempotent step must retry.');
        }
    }

    /**
     * Extends the held lease to the given seconds from now, and throws if
     * another request has taken it.
     *
     * @since 1.0.0
     */
    public function renew(int $ttl): void
    {
        global $wpdb;
        $token = (time() + max(1, $ttl)) . ':' . wp_generate_uuid4();
        if (1 !== $wpdb->query($wpdb->prepare("UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND option_value = %s", $token, $this->key, $this->token))) {
            throw new \RuntimeException('Migration lease lost; the idempotent step must retry.');
        }
        $this->token = $token;
    }

    /**
     * Deletes the lease if this instance still holds it.
     *
     * @since 1.0.0
     */
    public function release(): void
    {
        global $wpdb;
        if ($this->token !== '') {
            $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value = %s", $this->key, $this->token));
            $this->token = '';
        }
    }
}
