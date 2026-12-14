<?php

namespace Elemacy\Modules\ThemeBuilder\Compatibility\Themes;

defined('ABSPATH') || exit;

use Elemacy\Modules\ThemeBuilder\Contracts\ThemeChromeInterface;
use Elemacy\Modules\ThemeBuilder\Contracts\ThemeCompatibilityInterface;

/**
 * Theme Builder compatibility adapter for the Beaver Builder theme.
 *
 * @since 1.0.0
 */
class BBThemeCompatibility implements ThemeCompatibilityInterface
{
    /**
     * Disables the Beaver Builder theme's header and footer and prints the templates.
     *
     * @since 1.0.0
     */
    public function register(ThemeChromeInterface $manager): void
    {
        if ($manager->replaces_native_chrome('header')) {
            $manager->keep_theme_landmark('header');
            add_filter('fl_header_enabled', '__return_false');
            add_action('fl_before_header', function () use ($manager) {
                if (class_exists('FLTheme') && method_exists('FLTheme', 'get_setting')) {
                    $layout = \FLTheme::get_setting('fl-header-layout');
                    if ('none' === $layout || is_page_template('tpl-no-header-footer.php')) {
                        return;
                    }
                }

                echo '<header id="masthead" itemscope="itemscope" itemtype="https://schema.org/WPHeader">';
                $manager->render_header();
                echo '</header>';
            }, 10);
        }

        if ($manager->replaces_native_chrome('footer')) {
            $manager->keep_theme_landmark('footer');
            add_filter('fl_footer_enabled', '__return_false');
            add_action('fl_after_content', function () use ($manager) {
                if (is_page_template('tpl-no-header-footer.php')) {
                    return;
                }

                echo '<footer itemscope="itemscope" itemtype="https://schema.org/WPFooter">';
                $manager->render_footer();
                echo '</footer>';
            }, 10);
        }
    }
}
