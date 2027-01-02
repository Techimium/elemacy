<?php

namespace Elemacy\Elementor\Rendering;

defined('ABSPATH') || exit;

use Elemacy\Elementor\Compatibility\Capabilities;

/**
 * Renders an Elementor document's content by post ID, wherever on the page
 * it's needed. Independent of TemplateAssetsRegistrar: rendering never depends
 * on when (or whether) a document's assets were registered. See
 * docs/features/elementor-boundary.md.
 *
 * @since 1.0.0
 */
class TemplateRenderer
{
    /**
     * This request's prepared fragments, keyed by cache_key(), which names
     * the acting site: a fragment prepared for one site is never served on
     * another. Cleared per page through Core\RequestState.
     *
     * @since 1.0.0
     *
     * @var array<string, string>
     */
    protected static array $prepared = [];

    /**
     * Elementor's per-document-type hook, fired after a post CSS file is enqueued.
     *
     * @since 1.0.0
     */
    private const CSS_ENQUEUE_ACTION = 'elementor/css-file/post/enqueue';

    /**
     * Drops every prepared fragment.
     *
     * @since 1.0.0
     */
    public static function reset(): void
    {
        self::$prepared = [];
    }

    /**
     * Checks which Elementor features are available.
     *
     * @since 1.0.0
     *
     * @var Capabilities
     */
    protected Capabilities $capabilities;

    /**
     * Sets up the renderer with an Elementor capability checker.
     *
     * @since 1.0.0
     */
    public function __construct(?Capabilities $capabilities = null)
    {
        $this->capabilities = $capabilities ?? new Capabilities();
    }

    /**
     * Returns the Elementor content of the document, or an empty string. When
     * rendering fails, the state from before it is restored and the error is
     * passed on for the caller to handle and log.
     *
     * @since 1.0.0
     *
     * @param int $id The post ID to render.
     * @return string
     * @throws \Throwable Whatever the document's content threw.
     */
    public function render(int $id): string
    {
        if (!$this->capabilities->plugin_loaded()) {
            return '';
        }

        $state = $this->snapshot_state();

        try {
            return \Elementor\Plugin::instance()->frontend->get_builder_content_for_display($id);
        } catch (\Throwable $error) {
            $this->restore_state($state);

            throw $error;
        }
    }

    /**
     * Whether Elementor knows a document with this ID.
     *
     * @since 1.0.0
     */
    public function exists(int $id): bool
    {
        $documents = $this->elementor_documents();

        return $documents ? (bool) $documents->get($id) : false;
    }

    /**
     * Renders $id once for ($context, $placement) — discovering its widgets'
     * script/style dependencies as a side effect of Elementor's own render
     * pipeline, so they can be queued before this request's asset-output
     * deadlines — and caches the complete returned fragment (including any
     * non-root style/link markup Elementor prints alongside the document root)
     * for later retrieval via get_prepared.
     *
     * @since 1.0.0
     *
     * @param int    $id        The post ID to prepare.
     * @param string $context   Caller-defined namespace, e.g. 'popup' or
     *                          'theme-builder'.
     * @param string $placement Caller-defined placement within that
     *                          context, e.g. a popup ID or 'header'. Must be
     *                          distinct per current-loop-item occurrence
     *                          when $id renders item-dependent content —
     *                          this cache never derives that on its own.
     * @return string The prepared fragment.
     */
    public function prepare(int $id, string $context, string $placement): string
    {
        $key = $this->cache_key($id, $context, $placement);

        if (array_key_exists($key, self::$prepared)) {
            return self::$prepared[$key];
        }

        $state = $this->snapshot_state();

        // A foreign document runs third-party widget code on a hook (usually
        // wp_enqueue_scripts) that every page passes through, so a throwing
        // widget must cost that document its content, never the host page.
        // The failure is cached as '' so it is not retried this request.
        //
        // Anything printed outside Elementor's own buffers while rendering
        // (it prints a document's CSS inline when its frontend stylesheet is
        // not registered yet) belongs to the document: it is kept at the
        // front of the fragment and output wherever the fragment is, never at
        // the point in the request where preparation ran.
        //
        // On Elementor before 4.3.0 that inline print does not exist: with the
        // 'internal' CSS print method Elementor adds the CSS to the (not yet
        // registered) frontend stylesheet handle, which WordPress drops. The
        // listener below prints it in the same place. Only the outermost
        // prepare() adds and removes it, so a nested one never takes it away
        // from the render still in progress.
        $listener = [self::class, 'print_dropped_inline_css'];
        $listening = false === has_action(self::CSS_ENQUEUE_ACTION, $listener);

        if ($listening) {
            add_action(self::CSS_ENQUEUE_ACTION, $listener);
        }

        try {
            ob_start();
            $fragment = $this->render($id);
            $fragment = (string) ob_get_clean() . $fragment;
        } catch (\Throwable $error) {
            $fragment = '';
            $this->log_failure($id, $context, $placement, $error);
        } finally {
            if ($listening) {
                remove_action(self::CSS_ENQUEUE_ACTION, $listener);
            }

            $this->restore_state($state);
        }

        self::$prepared[$key] = $fragment;

        return $fragment;
    }

    /**
     * Prints a document's inline CSS that Elementor before 4.3.0 silently
     * dropped. Hooked on Elementor's `elementor/css-file/post/enqueue`, which
     * fires after Elementor has either printed the `<style id="elementor-post-N">`
     * tag itself (4.3.0+, so this does nothing) or handed the CSS to the
     * `elementor-frontend` handle. That handle is only registered on
     * wp_enqueue_scripts, and a block theme renders its header before it, so
     * WordPress discards the CSS and the document is left unstyled.
     *
     * Public only because WordPress calls it as a hook callback.
     *
     * @since 1.0.0
     *
     * @param mixed $file The CSS file Elementor just enqueued.
     * @return void
     */
    public static function print_dropped_inline_css($file): void
    {
        if (!($file instanceof \Elementor\Core\Files\CSS\Post) || wp_style_is('elementor-frontend', 'registered')) {
            return;
        }

        $meta = $file->get_meta();
        $css = is_array($meta) && isset($meta['css']) ? (string) $meta['css'] : '';

        if (!is_array($meta) || 'inline' !== ($meta['status'] ?? '') || '' === $css) {
            return;
        }

        $id = 'elementor-post-' . (int) $file->get_post_id();
        $buffer = ob_get_contents();

        if (false === $buffer || false !== strpos($buffer, '<style id="' . $id . '">')) {
            return;
        }

        // The same neutralising of a closing style tag Elementor 4.3 applies.
        $css = (string) preg_replace('/<\/(style)/i', '<\\\\/$1', $css);

        echo '<style id="' . esc_attr($id) . '">' . $css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor's own generated CSS, tag-closing sequences neutralised above.
    }

    /**
     * Records a render failure in the PHP error log when debug logging is on.
     *
     * @since 1.0.0
     */
    protected function log_failure(int $id, string $context, string $placement, \Throwable $error): void
    {
        if (!defined('WP_DEBUG_LOG') || !WP_DEBUG_LOG) {
            return;
        }

        error_log( // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- opt-in debug log, same idiom as ApiExceptionHandler.
            sprintf(
                'Elemacy: failed to render document %d (%s/%s): %s: %s',
                $id,
                $context,
                $placement,
                get_class($error),
                $error->getMessage()
            )
        );
    }

    /**
     * $id's fragment previously prepared for ($context, $placement) this
     * request, or null when prepare() was never called for that exact key.
     *
     * @since 1.0.0
     *
     * @param int    $id
     * @param string $context
     * @param string $placement
     * @return string|null
     */
    public function get_prepared(int $id, string $context, string $placement): ?string
    {
        return self::$prepared[$this->cache_key($id, $context, $placement)] ?? null;
    }

    /**
     * Builds the cache key from the site, post, context and placement.
     *
     * @since 1.0.0
     *
     * @param int    $id
     * @param string $context
     * @param string $placement
     * @return string
     */
    protected function cache_key(int $id, string $context, string $placement): string
    {
        return get_current_blog_id() . '|' . $id . '|' . $context . '|' . $placement;
    }

    /**
     * Captures the post, query, document, edit mode and buffer level.
     *
     * @since 1.0.0
     *
     * @return array{post: \WP_Post|null, wp_query: \WP_Query|null, document: mixed, edit_mode: bool, ob_level: int}
     */
    protected function snapshot_state(): array
    {
        global $post, $wp_query;

        $documents = $this->elementor_documents();
        $editor = $this->elementor_editor();

        return [
            'post' => $post,
            'wp_query' => $wp_query,
            'document' => $documents ? $documents->get_current() : null,
            'edit_mode' => $editor ? $editor->is_edit_mode() : false,
            'ob_level' => ob_get_level(),
        ];
    }

    /**
     * Restores the state captured before a template was rendered.
     *
     * @since 1.0.0
     *
     * @param array{post: \WP_Post|null, wp_query: \WP_Query|null, document: mixed, edit_mode: bool, ob_level: int} $state
     * @return void
     */
    protected function restore_state(array $state): void
    {
        global $post, $wp_query;

        // Elementor's own render pipeline nests several ob_start() calls
        // (Document::print_elements(), Element_Base::print_element(),
        // Frontend::get_builder_content()) with no try/finally of their
        // own: a widget that throws mid-render leaves every one of those
        // buffers open, silently swallowing whatever the rest of the
        // request prints next until something eventually closes them.
        // Discard back down to the level seen before this render started.
        while (ob_get_level() > $state['ob_level']) {
            ob_end_clean();
        }

        $post = $state['post']; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- restoring a snapshot taken by this same class, same idiom as PostLoopItem::enter.
        $wp_query = $state['wp_query']; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- see above.

        if ($post instanceof \WP_Post) {
            setup_postdata($post);
        }

        $editor = $this->elementor_editor();
        if ($editor) {
            $editor->set_edit_mode($state['edit_mode']);
        }

        $documents = $this->elementor_documents();
        if (!$documents) {
            return;
        }

        $guard = 0;

        // restore_document() only pops Documents_Manager's own switch stack;
        // a render that throws mid-way (e.g. inside print_elements_with_
        // wrapper()) can leave it deeper than when this snapshot was taken,
        // since that pipeline has no finally of its own. Pop until the
        // current document matches what was snapshotted, bounded so a
        // genuinely corrupted stack can never hang the request.
        while ($documents->get_current() !== $state['document'] && $guard < 64) {
            $documents->restore_document();
            ++$guard;
        }
    }

    /**
     * Returns Elementor's documents manager, or null if unavailable.
     *
     * @since 1.0.0
     *
     * @return object|null Elementor's Documents_Manager instance, or null
     *                      when Elementor isn't loaded or a test stub omits it.
     */
    protected function elementor_documents()
    {
        if (!$this->capabilities->plugin_loaded()) {
            return null;
        }

        $documents = \Elementor\Plugin::instance()->documents;

        return is_object($documents) ? $documents : null;
    }

    /**
     * Returns Elementor's editor, or null if unavailable.
     *
     * @since 1.0.0
     *
     * @return object|null Elementor's Editor instance, or null when
     *                      Elementor isn't loaded or a test stub omits it.
     */
    protected function elementor_editor()
    {
        if (!$this->capabilities->plugin_loaded()) {
            return null;
        }

        $editor = \Elementor\Plugin::instance()->editor;

        return is_object($editor) ? $editor : null;
    }
}
