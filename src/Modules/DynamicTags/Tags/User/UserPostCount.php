<?php
namespace Elemacy\Modules\DynamicTags\Tags\User;

use Elemacy\Modules\DynamicTags\Services\User;
use Elementor\Core\DynamicTags\Tag;
use Elementor\Modules\DynamicTags\Module;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Dynamic tag that shows how many posts the loop or archive user wrote.
 *
 * @since 1.0.0
 */
class UserPostCount extends Tag
{
    /**
     * Returns the User Post Count tag's unique name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy-user-post-count';
    }

    /**
     * Returns the User Post Count tag's title.
     *
     * @since 1.0.0
     */
    public function get_title()
    {
        return esc_html__('User Post Count', 'elemacy');
    }

    /**
     * Returns the group the User Post Count tag is listed under.
     *
     * @since 1.0.0
     */
    public function get_group()
    {
        return 'elemacy';
    }

    /**
     * Returns the control categories the User Post Count tag can feed.
     *
     * @since 1.0.0
     */
    public function get_categories()
    {
        return [Module::NUMBER_CATEGORY, Module::TEXT_CATEGORY];
    }

    /**
     * Prints the number of posts written by the loop or archive user.
     *
     * @since 1.0.0
     */
    public function render()
    {
        $user = User::get_current_user();

        if (!$user) {
            return;
        }

        echo esc_html((string) count_user_posts($user->ID));
    }
}
