<?php

namespace Elemacy\Modules\Popups\Services\Placement;

defined('ABSPATH') || exit;

use Elemacy\Modules\Popups\Services\PopupManager;
use Elemacy\Loop\Contracts\PlacementResolverInterface;

/**
 * Proves a popup document is one the server actually matched for this request.
 *
 * @since 1.0.0
 */
final class PopupPlacementResolver implements PlacementResolverInterface
{
    /**
     * Returns the popup placement resolver's key.
     *
     * @since 1.0.0
     */
    public function get_key(): string
    {
        return 'popup';
    }

    /**
     * Returns the popup ID facts if the popup matches this request, else null.
     *
     * @since 1.0.0
     */
    public function resolve(int $owner_id): ?array
    {
        if (!in_array($owner_id, PopupManager::instance()->get_matched_ids(), true)) {
            return null;
        }

        return ['popup_id' => $owner_id];
    }
}
