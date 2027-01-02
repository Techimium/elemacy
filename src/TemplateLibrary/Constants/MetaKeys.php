<?php

namespace Elemacy\TemplateLibrary\Constants;

defined('ABSPATH') || exit;

/**
 * Post-meta keys owned by the template library. The type discriminator is shared
 * by every library item (theme templates and popups alike); module-specific keys
 * (popup triggers/rules, analytics) stay in their own modules.
 *
 * @since 1.0.0
 */
class MetaKeys
{
    /**
     * Post meta key that holds a library item's type.
     *
     * @since 1.0.0
     */
    public const TEMPLATE_TYPE = '_elemacy_template_type';
}
