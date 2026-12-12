<?php

namespace Elemacy\Core;

defined('ABSPATH') || exit;

/**
 * Holds the names of the actions and filters the plugin exposes.
 *
 * @since 1.0.0
 */
final class Hooks
{
    /**
     * Name of the action fired after the plugin has loaded.
     *
     * @since 1.0.0
     */
    // Core lifecycle.
    public const LOADED_ACTION           = 'elemacy/action/loaded';

    /**
     * Name of the action that lets add-ons register modules.
     *
     * @since 1.0.0
     */
    // Fired after the built-in modules register, so add-ons can add their own
    // (passes a Contracts\ModuleRegistrarInterface).
    public const REGISTER_MODULES_ACTION = 'elemacy/action/modules/register';

    /**
     * Name of the action that lets add-ons register service providers.
     *
     * @since 1.0.0
     */
    // Fired early — after dependency/compatibility checks, before any
    // provider's boot runs — so a service provider can
    // register itself (passes a Contracts\ProviderRegistrarInterface; call
    // register_provider() on it). Pro subscribes from its own plugin
    // bootstrap, so its own provider registration does not depend on the
    // later LOADED_ACTION below.
    public const REGISTER_PROVIDERS_ACTION = 'elemacy/action/providers/register';

    /**
     * Name of the action fired when the stored plugin version changes.
     *
     * @since 1.0.0
     */
    // Fired after the stored DB version changes (passes old, new version strings).
    public const VERSION_UPDATED_ACTION = 'elemacy/action/version_updated';

    /**
     * Name of the filter for the client address used by rate limits.
     *
     * @since 1.0.0
     */
    // The client address every rate limit counts against (passes the
    // connecting address, REMOTE_ADDR). A site behind a reverse proxy or CDN
    // returns the visitor's real address here, once, for forms and for any
    // add-on's limits. Forwarding headers are never read unless a callback on
    // this filter does so for a proxy the site trusts.
    public const CLIENT_IP_FILTER = 'elemacy/filter/client_ip';

    /**
     * Name of the filter for meta keys skipped when duplicating library items.
     *
     * @since 1.0.0
     */
    // Lets extensions declare additional meta keys DocumentDuplicator must
    // exclude from a duplicate — their own generated caches/analytics beyond
    // the base exclusions it already applies (passes the excluded-keys array,
    // the library group, and the source WP_Post). Popups additionally still
    // honor the pre-existing POPUP_DUPLICATE_EXCLUDED_META_FILTER below.
    public const LIBRARY_DUPLICATE_EXCLUDED_META_FILTER = 'elemacy/filter/library/duplicate_excluded_meta';

    /**
     * Name of the action fired after a library item is created, changed or deleted.
     *
     * @since 1.0.0
     */
    // Fired once after a library item's create/update/duplicate/delete is
    // fully complete — authoritative metadata included — passing a single
    // LibraryChanged payload. Cache invalidation and similar listeners
    // subscribe here instead of each of the three builder services.
    public const LIBRARY_CHANGED_ACTION = 'elemacy/action/library/changed';

    /**
     * Name of the action that registers library item types.
     *
     * @since 1.0.0
     */
    // Template library
    // Fired so modules/add-ons can register library item types (passes a
    // TemplateLibrary\Contracts\LibraryTypeRegistrarInterface).
    public const LIBRARY_TYPES_REGISTER_ACTION = 'elemacy/action/library/types/register';

    /**
     * Name of the action that collects templates needing their CSS loaded.
     *
     * @since 1.0.0
     */
    // Fired early (before Elementor's own style pass) so modules can register
    // post IDs whose Elementor content renders outside their own page — a
    // popup, a theme template, etc. (passes an
    // Elemacy\Elementor\Contracts\TemplateAssetsRegistrarInterface).
    public const TEMPLATE_ASSETS_COLLECT_ACTION = 'elemacy/action/template_assets/collect';

    /**
     * Name of the filter for the data passed to the admin script.
     *
     * @since 1.0.0
     */
    // Admin scripts.
    public const ADMIN_SCRIPT_DATA_FILTER     = 'elemacy/filter/admin_script_data';
    /**
     * Name of the action fired after the admin scripts are enqueued.
     *
     * @since 1.0.0
     */
    public const ENQUEUE_ADMIN_SCRIPTS_ACTION = 'elemacy/action/enqueue_admin_scripts';

    /**
     * Name of the filter for the widget catalog.
     *
     * @since 1.0.0
     */
    // Widgets
    // Filters the widget catalog (the Config/widgets.php array) so add-ons can
    // register widgets into Elementor, the admin toggle list, and the REST API
    // in one place. Added widgets must register their own frontend asset handles.
    public const WIDGETS_REGISTER_FILTER = 'elemacy/filter/widgets/register';

    // Theme Builder.

    /**
     * Name of the filter that decides if the theme header or footer is replaced.
     *
     * @since 1.0.0
     */
    // Whether the active theme's own header or footer is replaced this request,
    // by whichever adapter serves the theme (passes true and the side,
    // 'header' or 'footer'; not asked for a side with no template).
    // Returning false leaves that side to the theme, as though no template
    // were configured for it.
    public const THEME_BUILDER_SUPPRESS_NATIVE_CHROME_FILTER = 'elemacy/filter/theme_builder/suppress_native_chrome';

    /**
     * Name of the action that registers theme locations.
     *
     * @since 1.0.0
     */
    // Fired so add-ons can register theme locations (passes a
    // Modules\ThemeBuilder\Contracts\ThemeLocationRegistrarInterface).
    public const THEME_BUILDER_LOCATIONS_REGISTER_ACTION = 'elemacy/action/theme_builder/locations/register';

    /**
     * Name of the action that registers theme compatibility adapters.
     *
     * @since 1.0.0
     */
    // Fired after the Theme Builder module registers its built-in theme
    // compatibility adapters, so add-ons can register their own for an
    // unrecognized theme slug (passes a
    // Modules\ThemeBuilder\Contracts\ThemeCompatibilityRegistrarInterface).
    public const THEME_BUILDER_COMPATIBILITY_REGISTER_ACTION = 'elemacy/action/theme_builder/compatibility/register';

    /**
     * Name of the action that registers loop data sources.
     *
     * @since 1.0.0
     */
    // Fired after the Widgets module registers its built-in loop data sources,
    // so add-ons can register their own (passes a
    // Loop\Contracts\LoopDataSourceRegistrarInterface).
    public const LOOP_DATA_SOURCES_REGISTER_ACTION = 'elemacy/action/loop/data_sources/register';

    /**
     * Name of the filter for the Current Query loop's query arguments.
     *
     * @since 1.0.0
     */
    // Lets add-ons adjust the WP_Query args the Current Query loop data source
    // runs (passes the main query's query_vars array). Returning the args
    // unchanged keeps the already-run main query; returning different args
    // runs a new WP_Query with them.
    public const LOOP_CURRENT_QUERY_ARGS_FILTER = 'elemacy/filter/loop/current_query_args';

    /**
     * Name of the filter for a Posts loop's query arguments.
     *
     * @since 1.0.0
     */
    // Lets a site adjust the WP_Query args of a Posts loop: passes the args,
    // the widget's Query ID (empty when unset) and its settings, for the
    // editor, the first page and every later page. A public query stays
    // limited to published, non-password-protected posts and its page size.
    public const LOOP_POSTS_QUERY_ARGS_FILTER = 'elemacy/filter/loop/posts_query_args';

    /**
     * Name of the action that registers loop placement resolvers.
     *
     * @since 1.0.0
     */
    // Fired after the Widgets module registers its built-in public pagination
    // placement resolvers (page, nested loop), so other modules/add-ons can
    // register their own (passes a
    // Loop\Contracts\PlacementResolverRegistrarInterface).
    public const LOOP_PLACEMENT_RESOLVERS_REGISTER_ACTION = 'elemacy/action/loop/placement_resolvers/register';

    /**
     * Name of the action that registers loop item address resolvers.
     *
     * @since 1.0.0
     */
    // Fired after the Widgets module registers its built-in loop item address
    // step resolvers (post, term, user), so add-ons that produce another kind
    // of loop item can make it rebuildable for nested later pages (passes a
    // Loop\Contracts\AddressStepResolverRegistrarInterface).
    public const LOOP_ADDRESS_STEP_RESOLVERS_REGISTER_ACTION = 'elemacy/action/loop/address_step_resolvers/register';

    /**
     * Name of the action that registers live search resolvers.
     *
     * @since 1.0.0
     */
    // Fired after free registers its elemacy_query picker resolvers, so add-ons
    // can register their own kind of live-search picker (passes an
    // Elemacy\Elementor\Contracts\QueryResolverRegistrarInterface). Runs on the first
    // picker search, never earlier.
    public const QUERY_RESOLVERS_REGISTER_ACTION = 'elemacy/action/query_control/resolvers/register';

    /**
     * Name of the filter for the query arguments of an editor preview.
     *
     * @since 1.0.0
     */
    // Preview (editor real-data preview)
    // Lets add-ons adjust the WP_Query args a previewable document renders against
    // (passes the args array and the document instance).
    public const PREVIEW_QUERY_ARGS_FILTER = 'elemacy/filter/preview/query_args';

    /**
     * Name of the filter for post types left out of conditions and pickers.
     *
     * @since 1.0.0
     */
    // Theme Builder — display conditions.
    public const CONDITIONS_EXCLUDED_POST_TYPES_FILTER = 'elemacy/filter/conditions/excluded_post_types';
    /**
     * Name of the filter for taxonomies left out of conditions and pickers.
     *
     * @since 1.0.0
     */
    public const CONDITIONS_EXCLUDED_TAXONOMIES_FILTER = 'elemacy/filter/conditions/excluded_taxonomies';

    /**
     * Name of the action that registers display conditions.
     *
     * @since 1.0.0
     */
    // Fired after free registers its conditions (passes a
    // Conditions\Contracts\ConditionRegistrarInterface).
    public const CONDITIONS_REGISTER_ACTION = 'elemacy/action/conditions/register';

    /**
     * Name of the filter for the default display settings of a popup type.
     *
     * @since 1.0.0
     */
    // Popups.
    public const POPUP_DISPLAY_SETTINGS_FILTER     = 'elemacy/filter/popups/display_settings';
    /**
     * Name of the filter for a popup's frontend configuration.
     *
     * @since 1.0.0
     */
    public const POPUP_FRONTEND_CONFIG_FILTER      = 'elemacy/filter/popups/frontend_config';
    /**
     * Name of the filter for the popups matched to the current page.
     *
     * @since 1.0.0
     */
    public const POPUP_MATCHED_FILTER              = 'elemacy/filter/popups/matched';
    /**
     * Name of the filter for meta keys skipped when duplicating popups.
     *
     * @since 1.0.0
     */
    public const POPUP_DUPLICATE_EXCLUDED_META_FILTER = 'elemacy/filter/popups/duplicate_excluded_meta';

    /**
     * Name of the action that registers popup triggers.
     *
     * @since 1.0.0
     */
    // Fired so add-ons can register popup triggers / rules (passes a
    // Modules\Popups\Contracts\TriggerRegistrarInterface / RuleRegistrarInterface).
    public const POPUP_TRIGGERS_REGISTER_ACTION = 'elemacy/action/popups/triggers/register';
    /**
     * Name of the action that registers popup rules.
     *
     * @since 1.0.0
     */
    public const POPUP_RULES_REGISTER_ACTION    = 'elemacy/action/popups/rules/register';

    /**
     * Name of the action that registers form field types.
     *
     * @since 1.0.0
     */
    // Forms.
    // Fired on the first lookup of each forms registry, after free registers
    // its built-ins, so add-ons can register their own field types, submit
    // actions and form sources (passes a Forms\Contracts\FieldTypeRegistrarInterface,
    // FormActionRegistrarInterface or FormSourceRegistrarInterface). A key
    // that is already registered is refused, never replaced.
    public const FORM_FIELD_TYPES_REGISTER_ACTION = 'elemacy/action/forms/field_types/register';
    /**
     * Name of the action that registers form submit actions.
     *
     * @since 1.0.0
     */
    public const FORM_ACTIONS_REGISTER_ACTION     = 'elemacy/action/forms/actions/register';
    /**
     * Name of the action that registers form sources.
     *
     * @since 1.0.0
     */
    public const FORM_SOURCES_REGISTER_ACTION     = 'elemacy/action/forms/sources/register';

    /**
     * Name of the filter for the errors of an otherwise valid submission.
     *
     * @since 1.0.0
     */
    // Runs once every field of a submission is valid, before any action
    // (passes the errors array, keyed by field ID or 'form', and the
    // Submission). Returning errors stops the submission.
    public const FORM_VALIDATION_FILTER = 'elemacy/filter/forms/validation';

    /**
     * Name of the action fired after each form submit action runs.
     *
     * @since 1.0.0
     */
    // Fired after each submit action runs (passes the action key, its
    // ActionResult and the Submission), and once after every action succeeded
    // (passes the Submission and the results keyed by action key).
    public const FORM_ACTION_RUN_ACTION = 'elemacy/action/forms/action_run';
    /**
     * Name of the action fired after all submit actions of a form succeed.
     *
     * @since 1.0.0
     */
    public const FORM_SUBMITTED_ACTION  = 'elemacy/action/forms/submitted';

    /**
     * Name of the filter for the form submission rate limit.
     *
     * @since 1.0.0
     */
    // The submission rate limit (passes ['limit' => 5, 'window' => 60]). The
    // address it is counted against comes from CLIENT_IP_FILTER.
    public const FORM_RATE_LIMIT_FILTER = 'elemacy/filter/forms/rate_limit';

    /**
     * Name of the action that registers dynamic tags.
     *
     * @since 1.0.0
     */
    // Dynamic Tags.
    // Fired after free registers its dynamic tags and groups, so add-ons can
    // register their own (passes Elementor's dynamic tags manager). A tag
    // registered under a built-in tag's name replaces it.
    public const DYNAMIC_TAGS_REGISTER_ACTION = 'elemacy/action/dynamic_tags/register';
}
