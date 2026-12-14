<?php
namespace Elemacy\Modules\DynamicTags\Tags\User;

use Elemacy\Modules\DynamicTags\Services\User;
use Elementor\Core\DynamicTags\Tag;
use Elementor\Modules\DynamicTags\Module;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Dynamic tag that shows the display name of the loop or archive user.
 *
 * @since 1.0.0
 */
class UserName extends Tag
{
    /**
     * Returns the User Name tag's unique name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy-user-name';
    }

    /**
     * Returns the User Name tag's title.
     *
     * @since 1.0.0
     */
    public function get_title()
    {
        return esc_html__('User Name', 'elemacy');
    }

    /**
     * Returns the group the User Name tag is listed under.
     *
     * @since 1.0.0
     */
    public function get_group()
    {
        return 'elemacy';
    }

    /**
     * Returns the control categories the User Name tag can feed.
     *
     * @since 1.0.0
     */
    public function get_categories()
    {
        return [Module::TEXT_CATEGORY];
    }

    /**
     * Prints the display name of the loop or archive user.
     *
     * @since 1.0.0
     */
    public function render()
    {
        $user = User::get_current_user();

        if (!$user) {
            return;
        }

        echo esc_html($user->display_name);
    }
}
