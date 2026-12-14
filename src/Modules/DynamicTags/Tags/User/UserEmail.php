<?php
namespace Elemacy\Modules\DynamicTags\Tags\User;

use Elemacy\Modules\DynamicTags\Services\User;
use Elementor\Core\DynamicTags\Tag;
use Elementor\Modules\DynamicTags\Module;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Renders the currently-rendering user's email address, unrestricted: whether
 * to bind this into a visible template is the page author's decision, not
 * this tag's to police.
 *
 * @since 1.0.0
 */
class UserEmail extends Tag
{
    /**
     * Returns the User Email tag's unique name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy-user-email';
    }

    /**
     * Returns the User Email tag's title.
     *
     * @since 1.0.0
     */
    public function get_title()
    {
        return esc_html__('User Email', 'elemacy');
    }

    /**
     * Returns the group the User Email tag is listed under.
     *
     * @since 1.0.0
     */
    public function get_group()
    {
        return 'elemacy';
    }

    /**
     * Returns the control categories the User Email tag can feed.
     *
     * @since 1.0.0
     */
    public function get_categories()
    {
        return [Module::TEXT_CATEGORY];
    }

    /**
     * Prints the email address of the loop or archive user.
     *
     * @since 1.0.0
     */
    public function render()
    {
        $user = User::get_current_user();

        if (!$user) {
            return;
        }

        echo esc_html($user->user_email);
    }
}
