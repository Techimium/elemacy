<?php

namespace Elemacy\Modules\Popups\Constants;

defined('ABSPATH') || exit;

/**
 * Popup-owned post-meta keys. The type discriminator is not here — it lives in
 * the shared TemplateLibrary\Constants\MetaKeys::TEMPLATE_TYPE.
 *
 * @since 1.0.0
 */
class MetaKeys
{
    /**
     * Post meta key that stores a popup's triggers.
     *
     * @since 1.0.0
     */
    public const TRIGGERS = '_elemacy_popup_triggers';
    /**
     * Post meta key that stores a popup's display rules.
     *
     * @since 1.0.0
     */
    public const RULES    = '_elemacy_popup_rules';
}
