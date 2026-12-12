<?php

namespace Elemacy\Modules\DynamicTags\Services;

defined('ABSPATH') || exit;

use Elemacy\Core\Hooks;
use Elemacy\Support\ConfigList;
use Elemacy\Support\Utils;
use Elementor\Core\DynamicTags\Base_Tag;

/**
 * Registers the dynamic tag groups and tags free ships, listed in
 * src/Modules/DynamicTags/Config/tags.php, then fires
 * Hooks::DYNAMIC_TAGS_REGISTER_ACTION so add-ons can register their own.
 *
 * @since 1.0.0
 */
class TagManager
{
    /**
     * Attaches this class's WordPress hooks.
     *
     * @since 1.0.0
     */
    public function register_hooks(): void
    {
        add_action('elementor/dynamic_tags/register', [$this, 'register_tags']);
    }

    /**
     * Registers the tag groups and tags, skipping groups whose requirement is missing.
     *
     * @since 1.0.0
     *
     * @param \Elementor\Core\DynamicTags\Manager $tags_manager
     */
    public function register_tags($tags_manager): void
    {
        foreach (require Utils::get_plugin_path('src/Modules/DynamicTags/Config/tags.php') as $name => $group) {
            if (isset($group['requires']) && !class_exists($group['requires'])) {
                continue;
            }

            $tags_manager->register_group($name, ['title' => $group['title']]);

            foreach (ConfigList::build($group['tags'], Base_Tag::class) as $tag) {
                $tags_manager->register($tag);
            }
        }

        /**
         * Fires after the built-in dynamic tags are registered, so add-ons can add theirs.
         *
         * @since 1.0.0
         */
        do_action(Hooks::DYNAMIC_TAGS_REGISTER_ACTION, $tags_manager);
    }
}
