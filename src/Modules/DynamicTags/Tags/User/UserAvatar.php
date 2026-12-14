<?php
namespace Elemacy\Modules\DynamicTags\Tags\User;

use Elemacy\Modules\DynamicTags\Services\User;
use Elementor\Core\DynamicTags\Data_Tag;
use Elementor\Modules\DynamicTags\Module;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Dynamic tag that supplies the avatar of the loop or archive user.
 *
 * @since 1.0.0
 */
class UserAvatar extends Data_Tag
{
    /**
     * Returns the User Avatar tag's unique name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy-user-avatar';
    }

    /**
     * Returns the User Avatar tag's title.
     *
     * @since 1.0.0
     */
    public function get_title()
    {
        return esc_html__('User Avatar', 'elemacy');
    }

    /**
     * Returns the group the User Avatar tag is listed under.
     *
     * @since 1.0.0
     */
    public function get_group()
    {
        return 'elemacy';
    }

    /**
     * Returns the control categories the User Avatar tag can feed.
     *
     * @since 1.0.0
     */
    public function get_categories()
    {
        return [
            Module::IMAGE_CATEGORY,
            Module::MEDIA_CATEGORY,
        ];
    }

    /**
     * Returns the 512px avatar URL of the loop or archive user as image data.
     *
     * @since 1.0.0
     */
    public function get_value(array $options = [])
    {
        $user = User::get_current_user();

        if (!$user) {
            return [];
        }

        return [
            'id' => 0,
            'url' => get_avatar_url($user->ID, ['size' => 512]),
        ];
    }
}
