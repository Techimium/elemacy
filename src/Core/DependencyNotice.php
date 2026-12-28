<?php

namespace Elemacy\Core;

defined('ABSPATH') || exit;

use Elemacy\Support\Utils;

/**
 * Renders a clean, actionable admin notice for a missing/inactive plugin
 * dependency: a persistent card with an Install or Activate call to action
 * instead of a self-deactivating one-shot error, so the user can resolve the
 * dependency without leaving the page.
 *
 * @since 1.0.0
 */
class DependencyNotice
{
    /**
     * Stores the WordPress.org slug of the required plugin.
     *
     * @since 1.0.0
     *
     * @var string
     */
    private string $slug;
    /**
     * Stores the main file path of the required plugin.
     *
     * @since 1.0.0
     *
     * @var string
     */
    private string $basename;
    /**
     * Stores the name of the required plugin shown in the notice.
     *
     * @since 1.0.0
     *
     * @var string
     */
    private string $plugin_label;

    /**
     * Sets up the notice for one required plugin.
     *
     * @since 1.0.0
     */
    public function __construct(string $slug, string $basename, string $plugin_label)
    {
        $this->slug         = $slug;
        $this->basename     = $basename;
        $this->plugin_label = $plugin_label;
    }

    /**
     * Hooks the notice and its stylesheet into the admin screens.
     *
     * @since 1.0.0
     */
    public function register(): void
    {
        add_action('admin_enqueue_scripts', [$this, 'enqueue_styles']);
        add_action('admin_notices', [$this, 'render']);
    }

    /**
     * Enqueues the stylesheet of the dependency notice.
     *
     * @since 1.0.0
     */
    public function enqueue_styles(): void
    {
        wp_enqueue_style(
            'elemacy-dependency-notice',
            Utils::get_plugin_url('assets/admin/css/dependency-notice.css'),
            [],
            ELEMACY_VERSION
        );
    }

    /**
     * Prints the notice with an install or activate button.
     *
     * @since 1.0.0
     */
    public function render(): void
    {
        if (!current_user_can('activate_plugins')) {
            return;
        }

        $is_installed = $this->is_installed();
        $can_act      = $is_installed
            ? current_user_can('activate_plugin', $this->basename)
            : current_user_can('install_plugins');

        $this->view([
            'title' => sprintf(
                /* translators: %s: dependency plugin name. */
                __('Elemacy requires %s', 'elemacy'),
                $this->plugin_label
            ),
            'message' => $is_installed
                ? sprintf(
                    /* translators: %s: dependency plugin name. */
                    __('Elemacy needs %s to run. It is installed but not active — activate it to get started.', 'elemacy'),
                    $this->plugin_label
                )
                : sprintf(
                    /* translators: %s: dependency plugin name. */
                    __('Elemacy needs %s to run. Install it to get started.', 'elemacy'),
                    $this->plugin_label
                ),
            'action_url' => $can_act
                ? ($is_installed ? $this->activate_url() : $this->install_url())
                : null,
            'button_label' => $is_installed
                ? sprintf(
                    /* translators: %s: dependency plugin name. */
                    __('Activate %s', 'elemacy'),
                    $this->plugin_label
                )
                : sprintf(
                    /* translators: %s: dependency plugin name. */
                    __('Install %s', 'elemacy'),
                    $this->plugin_label
                ),
        ]);
    }

    /**
     * Loads the notice template with the given data.
     *
     * @since 1.0.0
     */
    private function view(array $data): void // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- Read by the required view.
    {
        require ELEMACY_PATH . 'src/Core/Views/dependency-notice.php';
    }

    /**
     * Checks whether the required plugin is installed.
     *
     * @since 1.0.0
     */
    private function is_installed(): bool
    {
        if (!function_exists('get_plugins')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        return array_key_exists($this->basename, get_plugins());
    }

    /**
     * Returns the nonce-protected URL that installs the required plugin.
     *
     * @since 1.0.0
     */
    private function install_url(): string
    {
        return wp_nonce_url(
            self_admin_url('update.php?action=install-plugin&plugin=' . $this->slug),
            'install-plugin_' . $this->slug
        );
    }

    /**
     * Returns the nonce-protected URL that activates the required plugin.
     *
     * @since 1.0.0
     */
    private function activate_url(): string
    {
        return wp_nonce_url(
            self_admin_url('plugins.php?action=activate&plugin=' . $this->basename),
            'activate-plugin_' . $this->basename
        );
    }
}
