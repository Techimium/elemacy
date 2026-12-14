<?php
namespace Elemacy\Modules\DynamicTags\Tags\User;

use Elemacy\Modules\DynamicTags\Services\User;
use Elementor\Core\DynamicTags\Tag;
use Elementor\Modules\DynamicTags\Module;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Dynamic tag that shows the biography of the loop or archive user.
 *
 * @since 1.0.0
 */
class UserDescription extends Tag
{
    /**
     * Returns the User Description tag's unique name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy-user-description';
    }

    /**
     * Returns the User Description tag's title.
     *
     * @since 1.0.0
     */
    public function get_title()
    {
        return esc_html__('User Description', 'elemacy');
    }

    /**
     * Returns the group the User Description tag is listed under.
     *
     * @since 1.0.0
     */
    public function get_group()
    {
        return 'elemacy';
    }

    /**
     * Returns the control categories the User Description tag can feed.
     *
     * @since 1.0.0
     */
    public function get_categories()
    {
        return [Module::TEXT_CATEGORY];
    }

    /**
     * Prints the biography of the loop or archive user as safe HTML.
     *
     * @since 1.0.0
     */
    public function render()
    {
        $user = User::get_current_user();

        if (!$user) {
            return;
        }

        $description = get_user_meta($user->ID, 'description', true);

        if (empty($description)) {
            return;
        }

        echo wp_kses_post($description);
    }
}
