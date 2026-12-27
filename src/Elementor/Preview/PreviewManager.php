<?php

namespace Elemacy\Elementor\Preview;

defined('ABSPATH') || exit;

use Elemacy\Elementor\Contracts\PreviewContextProviderInterface;
use Elemacy\Elementor\Documents\PreviewablePageBase;
use Elementor\Plugin;
use WP_Query;

/**
 * Makes previewable documents render against real content in the Elementor
 * editor.
 *
 * @since 1.0.0
 */
class PreviewManager
{
    /**
     * Preview context entered while dynamic tags render.
     *
     * @since 1.0.0
     *
     * @var array{kind: string, context?: mixed}
     */
    protected array $tags_context = ['kind' => ''];

    /**
     * Preview context entered while the editor config is built.
     *
     * @since 1.0.0
     *
     * @var array{kind: string, context?: mixed}
     */
    protected array $config_context = ['kind' => ''];

    /**
     * Stores whether the preview hooks have already been attached.
     *
     * @since 1.0.0
     *
     * @var bool
     */
    protected bool $registered = false;

    /**
     * Provider that enters and leaves a previewed loop item.
     *
     * @since 1.0.0
     *
     * @var PreviewContextProviderInterface
     */
    protected PreviewContextProviderInterface $loop_provider;

    /**
     * Sets up the manager with the loop item context provider.
     *
     * @since 1.0.0
     *
     * @param PreviewContextProviderInterface $loop_provider Bound to the
     *        Loop-owned implementation by CoreServiceProvider — this class
     *        depends only on the contract, never on a concrete Loop class.
     */
    public function __construct(PreviewContextProviderInterface $loop_provider)
    {
        $this->loop_provider = $loop_provider;
    }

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

        add_action('elementor/editor/before_enqueue_scripts', [$this, 'before_editor_config']);
        add_action('elementor/editor/after_enqueue_scripts', [$this, 'after_editor_config']);
        add_action('elementor/dynamic_tags/before_render', [$this, 'before_tags_render']);
        add_action('elementor/dynamic_tags/after_render', [$this, 'after_tags_render']);
        add_action('pre_get_posts', [$this, 'override_render_widget_query']);
        // After Elementor's own registrations (priority 10), so the
        // render_widget wrapper replaces Elementor's handler.
        add_action('elementor/ajax/register_actions', [$this, 'register_ajax_actions'], 20);
    }

    /**
     * Editor ajax action that stores a document's Preview Settings only.
     *
     * @since 1.0.0
     */
    public const SAVE_SETTINGS_ACTION = 'elemacy_save_preview_settings';

    /**
     * Registers the action that stores a document's Preview Settings, and
     * wraps Elementor's widget render action in the edited document's
     * preview context.
     *
     * @since 1.0.0
     *
     * @param object $ajax Elementor's ajax manager.
     */
    public function register_ajax_actions($ajax): void
    {
        $ajax->register_ajax_action(self::SAVE_SETTINGS_ACTION, [$this, 'save_preview_settings']);

        if (method_exists(Plugin::instance()->widgets_manager, 'ajax_render_widget')) {
            $ajax->register_ajax_action('render_widget', [$this, 'render_widget']);
        }
    }

    /**
     * Stores only the document's Preview Settings in its page settings (and
     * in the current user's autosave, when there is one), never its status
     * or content, so Apply & Preview cannot publish a draft or push unsaved
     * edits live.
     *
     * @since 1.0.0
     *
     * @param array<string, mixed> $data {post_id, settings}.
     * @return array{saved: string[]}
     *
     * @throws \Exception When the post is not a previewable document the user can edit.
     */
    public function save_preview_settings(array $data): array
    {
        $post_id = isset($data['post_id']) ? absint($data['post_id']) : 0;

        if ($post_id <= 0 || !current_user_can('edit_post', $post_id)) {
            throw new \Exception('Access denied.');
        }

        $document = $this->previewable_document($post_id);

        if (!$document) {
            throw new \Exception('Not a previewable document.');
        }

        $incoming = isset($data['settings']) && is_array($data['settings']) ? $data['settings'] : [];
        $values = [];

        foreach ($document->get_preview_setting_keys() as $key) {
            if (array_key_exists($key, $incoming)) {
                $values[$key] = $this->sanitize_preview_value($incoming[$key]);
            }
        }

        $targets = [$post_id];
        $autosave = wp_get_post_autosave($post_id, get_current_user_id());

        if ($autosave instanceof \WP_Post) {
            $targets[] = (int) $autosave->ID;
        }

        foreach ($targets as $target) {
            $stored = get_metadata('post', $target, '_elementor_page_settings', true);
            $stored = is_array($stored) ? $stored : [];

            // update_metadata, not update_post_meta, which writes a revision's
            // meta to its parent; wp_slash because both unslash.
            update_metadata('post', $target, '_elementor_page_settings', wp_slash(array_merge($stored, $values)));
        }

        return ['saved' => array_keys($values)];
    }

    /**
     * Elementor's widget render, run inside the edited document's preview
     * context, so tags that read the global post (Post Title, Post Terms)
     * see the preview post on every re-render, as render_tags already does.
     *
     * @since 1.0.0
     *
     * @param array<string, mixed> $request Elementor's render_widget request.
     * @return mixed Elementor's render result.
     */
    public function render_widget(array $request)
    {
        $context = $this->loop_provider->is_inside_item()
            ? ['kind' => '']
            : $this->enter_preview(isset($request['editor_post_id']) ? (int) $request['editor_post_id'] : 0);

        try {
            return Plugin::instance()->widgets_manager->ajax_render_widget($request);
        } finally {
            $this->leave_preview($context);
        }
    }

    /**
     * A preview setting value: a scalar, or a flat list of scalars, as text.
     *
     * @since 1.0.0
     *
     * @param mixed $value
     * @return string|string[]
     */
    protected function sanitize_preview_value($value)
    {
        if (is_array($value)) {
            return array_values(array_map(
                static fn ($item): string => is_scalar($item) ? sanitize_text_field((string) $item) : '',
                array_filter($value, 'is_scalar')
            ));
        }

        return is_scalar($value) ? sanitize_text_field((string) $value) : '';
    }

    /**
     * Enters the preview context before the editor config is built.
     *
     * @since 1.0.0
     */
    public function before_editor_config(): void
    {
        $this->config_context = $this->enter_preview((int) Plugin::instance()->editor->get_post_id());
    }

    /**
     * Leaves the preview context entered for the editor config.
     *
     * @since 1.0.0
     */
    public function after_editor_config(): void
    {
        $this->leave_preview($this->config_context);
        $this->config_context = ['kind' => ''];
    }

    /**
     * Enters the preview context for dynamic tags outside a loop item.
     *
     * @since 1.0.0
     */
    public function before_tags_render(): void
    {
        // Inside a loop item the tag reads that item; the document's own
        // preview only stands in where no item is rendering.
        $this->tags_context = $this->loop_provider->is_inside_item()
            ? ['kind' => '']
            : $this->enter_preview((int) get_the_ID());
    }

    /**
     * Runs $render inside the edited document's preview item, so a loop widget
     * placed in a Loop Item template (or re-rendered alone after a setting
     * change) renders as it would nested inside that item on the page.
     * Outside a previewable document, or inside a real item, $render runs as is.
     *
     * @since 1.0.0
     *
     * @param int      $document_post_id The document being edited.
     * @param callable $render
     */
    public function within_preview_item(int $document_post_id, callable $render): void
    {
        $document = $this->loop_provider->is_inside_item() ? null : $this->previewable_document($document_post_id);
        $item = $document ? $document->get_preview_item() : null;

        if (!$item) {
            $render();

            return;
        }

        $context = $this->loop_provider->enter($item);

        try {
            $render();
        } finally {
            $this->loop_provider->leave($context);
        }
    }

    /**
     * Leaves the preview context entered for dynamic tags.
     *
     * @since 1.0.0
     */
    public function after_tags_render(): void
    {
        $this->leave_preview($this->tags_context);
        $this->tags_context = ['kind' => ''];
    }

    /**
     * Points the editor's widget render query at the preview content.
     *
     * @since 1.0.0
     */
    public function override_render_widget_query(WP_Query $query): void
    {
        // Only the editor's ajax_render_widget queries a single post by id; gating
        // on a previewable document (below) keeps this off every other query.
        if (!wp_doing_ajax()) {
            return;
        }

        $template_post_id = (int) $query->get('p');
        $document = $this->previewable_document($template_post_id);

        if (!$document) {
            return;
        }

        $query_args = $document->get_preview_query_args();

        if (!empty($query_args)) {
            // Query-context doc (archive/search): turn the single-post render query
            // into the previewed query so "Current Query" widgets show real posts.
            $query->set('p', 0);

            foreach ($query_args as $key => $value) {
                $query->set($key, $value);
            }

            return;
        }

        $preview_id = $document->get_preview_post_id();

        if ($preview_id > 0 && $preview_id !== $template_post_id) {
            $query->set('p', $preview_id);
        }
    }

    /**
     * Swap the global post/query/loop-item for the document's preview context.
     *
     * @since 1.0.0
     *
     * @return array{kind: string, context?: mixed}
     */
    protected function enter_preview(int $document_post_id): array
    {
        $document = $this->previewable_document($document_post_id);

        if (!$document) {
            return ['kind' => ''];
        }

        $query_args = $document->get_preview_query_args();

        if (!empty($query_args)) {
            // Force the global post, as a real archive or search request has it set to
            // the first result: a date archive's title is read from that post, and is
            // empty without it. Elementor Pro previews its archives the same way.
            Plugin::instance()->db->switch_to_query($query_args, true);

            return ['kind' => 'query'];
        }

        $preview_id = $document->get_preview_post_id();

        if ($preview_id > 0 && $preview_id !== $document_post_id) {
            Plugin::instance()->db->switch_to_post($preview_id);

            return ['kind' => 'post'];
        }

        $item = $document->get_preview_item();

        if ($item) {
            return [
                'kind' => 'item',
                'context' => $this->loop_provider->enter($item),
            ];
        }

        return ['kind' => ''];
    }

    /**
     * Restores the query, post or loop item that the preview replaced.
     *
     * @since 1.0.0
     *
     * @param array{kind: string, context?: mixed} $context
     */
    protected function leave_preview(array $context): void
    {
        if ('query' === $context['kind']) {
            Plugin::instance()->db->restore_current_query();
        } elseif ('post' === $context['kind']) {
            Plugin::instance()->db->restore_current_post();
        } elseif ('item' === $context['kind']) {
            $this->loop_provider->leave($context['context']);
        }
    }

    /**
     * The previewable document for a post id, or null when the post is not a
     * previewable document (a normal page, the frontend, …).
     *
     * @since 1.0.0
     */
    protected function previewable_document(int $document_post_id): ?PreviewablePageBase
    {
        if ($document_post_id <= 0) {
            return null;
        }

        $document = Plugin::instance()->documents->get($document_post_id);

        return $document instanceof PreviewablePageBase ? $document : null;
    }
}
