<?php

namespace Elemacy\Core\Capabilities;

defined('ABSPATH') || exit;

/**
 * Whether a registered capability (condition, rule, trigger, popup type, loop
 * source, ...) can execute at all, kept separate from what it decides. See
 * docs/features/conditions.md.
 *
 * @since 1.0.0
 */
final class FeatureAvailability
{
    /**
     * Reason code for an identifier that nothing registers any more.
     *
     * @since 1.0.0
     */
    public const UNKNOWN_IDENTIFIER = 'unknown_identifier';
    /**
     * Reason code for a feature whose providing extension is not active.
     *
     * @since 1.0.0
     */
    public const EXTENSION_INACTIVE = 'extension_inactive';
    /**
     * Reason code for a feature with no handler in the browser runtime.
     *
     * @since 1.0.0
     */
    public const CLIENT_HANDLER_MISSING = 'client_handler_missing';

    /**
     * Stores whether the capability can run.
     *
     * @since 1.0.0
     *
     * @var bool
     */
    private bool $available;
    /**
     * Stores why the capability cannot run, empty when it can.
     *
     * @since 1.0.0
     *
     * @var string
     */
    private string $reason_code;
    /**
     * Stores the readable explanation shown when the capability cannot run.
     *
     * @since 1.0.0
     *
     * @var string
     */
    private string $message;

    /**
     * Sets up the availability state with its reason code and message.
     *
     * @since 1.0.0
     */
    private function __construct(bool $available, string $reason_code, string $message)
    {
        $this->available   = $available;
        $this->reason_code = $reason_code;
        $this->message     = $message;
    }

    /**
     * Creates a result saying the capability can run.
     *
     * @since 1.0.0
     */
    public static function available(): self
    {
        return new self(true, '', '');
    }

    /**
     * The stored identifier is no longer registered by anything: no real
     * implementation and no Pro placeholder (e.g. after an extension that
     * used to provide it is removed entirely).
     *
     * @since 1.0.0
     */
    public static function unknown_identifier(string $identifier): self
    {
        return new self(
            false,
            self::UNKNOWN_IDENTIFIER,
            sprintf(
                /* translators: %s: the unrecognized identifier saved in the configuration. */
                __('"%s" is no longer available. Its saved settings are preserved but it will not run.', 'elemacy'),
                $identifier
            )
        );
    }

    /**
     * The identifier resolves to a registered non-functional stand-in
     * (a Placeholder condition/rule/trigger) because the extension that provides
     * the real implementation is not currently active.
     *
     * @since 1.0.0
     */
    public static function inactive_extension(string $identifier): self
    {
        return new self(
            false,
            self::EXTENSION_INACTIVE,
            sprintf(
                /* translators: %s: the identifier that requires an inactive extension. */
                __('"%s" requires an extension that is not currently active. Its saved settings are preserved but it will not run.', 'elemacy'),
                $identifier
            )
        );
    }

    /**
     * The server-side definition is available, but the loaded browser
     * runtime has no handler for it, so it cannot be evaluated client-side.
     *
     * @since 1.0.0
     */
    public static function client_handler_missing(string $identifier): self
    {
        return new self(
            false,
            self::CLIENT_HANDLER_MISSING,
            sprintf(
                /* translators: %s: the identifier missing a client-side handler. */
                __('"%s" cannot run in the current browser runtime and will not display automatically.', 'elemacy'),
                $identifier
            )
        );
    }

    /**
     * Checks whether the capability can run.
     *
     * @since 1.0.0
     */
    public function is_available(): bool
    {
        return $this->available;
    }

    /**
     * Checks whether the capability cannot run.
     *
     * @since 1.0.0
     */
    public function is_unavailable(): bool
    {
        return !$this->available;
    }

    /**
     * Returns the reason code, or an empty string when available.
     *
     * @since 1.0.0
     */
    public function get_reason_code(): string
    {
        return $this->reason_code;
    }

    /**
     * Returns the readable explanation, or an empty string when available.
     *
     * @since 1.0.0
     */
    public function get_message(): string
    {
        return $this->message;
    }

    /**
     * Returns the availability state as an array.
     *
     * @since 1.0.0
     *
     * @return array{available: bool, reason_code: string, message: string}
     */
    public function to_array(): array
    {
        return [
            'available'   => $this->available,
            'reason_code' => $this->reason_code,
            'message'     => $this->message,
        ];
    }
}
