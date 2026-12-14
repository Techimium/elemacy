<?php
namespace Elemacy\Modules\DynamicTags\Tags\User;

use Elemacy\Modules\DynamicTags\Services\User;
use Elementor\Core\DynamicTags\Data_Tag;
use Elementor\Modules\DynamicTags\Module;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Dynamic tag that supplies the author page URL of the loop or archive user.
 *
 * @since 1.0.0
 */
class UserUrl extends Data_Tag
{
    /**
     * Returns the User URL tag's unique name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy-user-url';
    }

    /**
     * Returns the User URL tag's title.
     *
     * @since 1.0.0
     */
    public function get_title()
    {
        return esc_html__('User URL', 'elemacy');
    }

    /**
     * Returns the group the User URL tag is listed under.
     *
     * @since 1.0.0
     */
    public function get_group()
    {
        return 'elemacy';
    }

    /**
     * Returns the control categories the User URL tag can feed.
     *
     * @since 1.0.0
     */
    public function get_categories()
    {
        return [Module::URL_CATEGORY];
    }

    /**
     * Returns the author archive URL of the loop or archive user, or an empty string.
     *
     * @since 1.0.0
     */
    public function get_value(array $options = [])
    {
        $user = User::get_current_user();

        if (!$user) {
            return '';
        }

        return get_author_posts_url($user->ID);
    }
}
