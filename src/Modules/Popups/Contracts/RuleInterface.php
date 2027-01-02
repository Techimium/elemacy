<?php

namespace Elemacy\Modules\Popups\Contracts;

defined('ABSPATH') || exit;

use Elemacy\Modules\Popups\DTO\RuleDTO;

/**
 * Contract for a popup display rule, its settings and how it is checked.
 *
 * @since 1.0.0
 */
interface RuleInterface
{
    /**
     * Unique machine name (matches the stored RuleDTO::$type).
     *
     * @since 1.0.0
     */
    public function get_name(): string;

    /**
     * Human-readable label shown in the admin UI.
     *
     * @since 1.0.0
     */
    public function get_label(): string;

    /**
     * UI parameter descriptors used to render this rule's controls.
     *
     * @since 1.0.0
     *
     * @return array<int, array<string, mixed>>
     */
    public function get_config_schema(): array;

    /**
     * Normalize the stored rule into the `{type, ...params}` shape the
     * frontend engine consumes.
     *
     * @since 1.0.0
     *
     * @return array<string, mixed>
     */
    public function to_js_config(RuleDTO $dto): array;

    /**
     * Server-side gate: return false to drop the popup before it reaches the
     * client. Only consulted when {@see is_server_evaluable()} is true.
     *
     * @since 1.0.0
     */
    public function check(RuleDTO $dto): bool;

    /**
     * Whether this rule is enforced server-side (and therefore excluded from
     * the client config).
     *
     * @since 1.0.0
     */
    public function is_server_evaluable(): bool;

    /**
     * Whether this is a non-functional placeholder overridden by an extension
     * (i.e. a pro feature not available in this build). Drives the locked "Pro"
     * state in the admin UI.
     *
     * @since 1.0.0
     */
    public function is_placeholder(): bool;
}
