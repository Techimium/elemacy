<?php

namespace Elemacy\Elementor\Contracts;

defined('ABSPATH') || exit;

/**
 * Enters/leaves the native context a previewed item needs while it renders in
 * the Elementor editor — the piece of Core\Preview\PreviewManager's own
 * orchestration that used to call directly into a concrete Loop service.
 *
 * @since 1.0.0
 */
interface PreviewContextProviderInterface
{
    /**
     * Sets up the context of a preview item and returns a token to undo it.
     *
     * @since 1.0.0
     *
     * @param mixed $item Whatever PreviewablePageBase::get_preview_item
     * returned — opaque to Core, meaningful only to this
     * provider's own implementation.
     * @return mixed An opaque token passed back to leave unchanged.
     */
    public function enter($item);

    /**
     * Restores the context that was active before the matching enter call.
     *
     * @since 1.0.0
     *
     * @param mixed $context The token enter returned.
     * @return void
     */
    public function leave($context): void;

    /**
     * Whether a real item (or an item this provider entered) is rendering
     * right now, so the document's own preview must not replace its context.
     *
     * @since 1.0.0
     */
    public function is_inside_item(): bool;
}
