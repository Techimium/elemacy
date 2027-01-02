<?php

namespace Elemacy\Core\Admin;

defined('ABSPATH') || exit;

use Elemacy\Core\Elemacy;
use Elemacy\Core\Hooks;
use Elemacy\Support\Utils;

/**
 * Loads the scripts and styles of the Elemacy admin screens.
 *
 * @since 1.0.0
 */
class AdminScripts
{
    /**
     * Stores whether the WordPress hooks have already been attached.
     *
     * @since 1.0.0
     *
     * @var bool
     */
    protected bool $registered = false;

    /**
     * The admin extension bridge's own version — independent of
     * ELEMACY_VERSION (the plugin release), since the bridge's shape
     * (window.ElemacyShared's fields, the readiness event) can stay stable
     * across many releases, or need to change within one.
     *
     * @since 1.0.0
     */
    public const CONTRACT_VERSION = '1.0.0';

    /**
     * Attaches this class's WordPress hooks. Idempotent: a second call does
     * nothing.
     *
     * @since 1.0.0
     */
    public function register_hooks(): void
    {
        if ($this->registered) {
            return;
        }

        $this->registered = true;

        add_action('admin_enqueue_scripts', [$this, 'enqueue_global_assets']);

        if (!Utils::is_plugin_page()) {
            return;
        }

        add_action('admin_enqueue_scripts', [$this, 'enqueue']);
        add_filter('script_loader_tag', [$this, 'update_script_type'], 10, 2);
    }

    /**
     * Enqueues the small script and stylesheet used on every admin page.
     *
     * @since 1.0.0
     */
    public function enqueue_global_assets()
    {
        wp_enqueue_style(
            'elemacy-admin-global',
            Utils::get_plugin_url('assets/admin/css/admin-global.css'),
            [],
            ELEMACY_VERSION
        );
        wp_enqueue_script(
            'elemacy-admin-global',
            Utils::get_plugin_url('assets/admin/js/admin-global.js'),
            [],
            ELEMACY_VERSION,
            true
        );
    }

    /**
     * Enqueues the admin app and its data on an Elemacy admin page.
     *
     * @since 1.0.0
     */
    public function enqueue()
    {
        $handle = 'elemacy-admin-app';

        if (ELEMACY_ENV === 'dev') {
            $this->enqueue_dev_scripts();
        } else {
            $this->enqueue_production_scripts();
        }

        /**
         * Filters the data passed to the Elemacy admin app.
         *
         * @since 1.0.0
         */
        $script_data = apply_filters(Hooks::ADMIN_SCRIPT_DATA_FILTER, [
            'api_base' => esc_url_raw(rest_url('elemacy/v1/')),
            'nonce' => wp_create_nonce('wp_rest'),
            'adminUrl' => admin_url(),
            'modules' => Elemacy::get_instance()->get_module_manager()->to_array(),
            'contract_version' => self::CONTRACT_VERSION,
        ]);

        wp_localize_script($handle, 'elemacy', $script_data);

        $this->enqueue_sidebar_sync_script();

        /**
         * Fires after the admin app assets are enqueued on an Elemacy admin page.
         *
         * @since 1.0.0
         */
        do_action(Hooks::ENQUEUE_ADMIN_SCRIPTS_ACTION);
    }

    /**
     * Enqueues the script that keeps the admin sidebar menu in sync.
     *
     * @since 1.0.0
     */
    protected function enqueue_sidebar_sync_script()
    {
        wp_register_script(
            'elemacy-admin-sidebar-sync',
            Utils::get_plugin_url('assets/admin/js/sidebar-sync.js'),
            [],
            ELEMACY_VERSION,
            true
        );
        wp_enqueue_script('elemacy-admin-sidebar-sync');
    }

    /**
     * Enqueues the built admin app script and stylesheet.
     *
     * @since 1.0.0
     */
    public function enqueue_production_scripts()
    {
        wp_register_style('elemacy-admin-app', Utils::get_plugin_url('assets/admin/css/admin.css'), [], ELEMACY_VERSION);
        wp_enqueue_style('elemacy-admin-app');

        // The build reads React from WordPress's own handles (window.React,
        // window.ReactDOM, window.ReactJSXRuntime) instead of bundling a copy,
        // so there is one React on the page; Pro reaches it through
        // window.ElemacyShared. See src-react/vite.config.ts.
        wp_register_script(
            'elemacy-admin-app',
            Utils::get_plugin_url('assets/admin/js/admin.js'),
            ['react', 'react-dom', 'react-jsx-runtime', 'wp-i18n'],
            ELEMACY_VERSION,
            true
        );
        wp_enqueue_script('elemacy-admin-app');
        wp_set_script_translations('elemacy-admin-app', 'elemacy', ELEMACY_PATH . 'languages');
    }

    /**
     * Enqueues the admin app from the Vite development server.
     *
     * @since 1.0.0
     */
    public function enqueue_dev_scripts()
    {
        $dev_server = defined('ELEMACY_VITE_DEV_SERVER')
            ? untrailingslashit(ELEMACY_VITE_DEV_SERVER)
            : 'http://localhost:5173';

        // Vite injects the app CSS through JS, so there is no stylesheet file
        // here. Register an empty handle anyway: extensions (Pro) declare it as
        // a style dependency, and WordPress silently skips any style whose
        // dependency is unregistered.
        wp_register_style('elemacy-admin-app', false, [], ELEMACY_VERSION);
        wp_enqueue_style('elemacy-admin-app');

        // Vite client (HMR websocket).
        wp_enqueue_script(
            'elemacy-vite-client',
            $dev_server . '/@vite/client',
            [],
            null, // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- dev-server URL, version meaningless.
            true
        );

        // App entry (e.g. main.jsx).
        wp_enqueue_script(
            'elemacy-admin-app',
            $dev_server . '/src/main.tsx',
            ['elemacy-vite-client', 'wp-i18n'],
            null, // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- dev-server URL, version meaningless.
            true
        );
        wp_set_script_translations('elemacy-admin-app', 'elemacy', ELEMACY_PATH . 'languages');

        // React Refresh preamble as inline module.
        $preamble = sprintf(
            '
            import RefreshRuntime from "%s/@react-refresh";
            RefreshRuntime.injectIntoGlobalHook(window);
            window.$RefreshReg$ = () => {};
            window.$RefreshSig$ = () => (type) => type;
            window.__vite_plugin_react_preamble_installed__ = true;
        ',
            esc_url_raw($dev_server)
        );

        wp_add_inline_script('elemacy-admin-app', $preamble, 'before');
    }

    /**
     * Marks the admin app and Vite client script tags as ES modules.
     *
     * @since 1.0.0
     */
    public function update_script_type($tag, $handle)
    {
        if (in_array($handle, ['elemacy-vite-client', 'elemacy-admin-app'], true)) {
            // Only the tag that loads the file: the inline data scripts printed
            // with it must stay classic scripts so they run first.
            $id  = preg_quote(' id="' . $handle . '-js"', '/');
            $tag = (string) preg_replace('/<script(?=[^>]*' . $id . ')/', '<script type="module"', $tag, 1);
        }

        return $tag;
    }
}
