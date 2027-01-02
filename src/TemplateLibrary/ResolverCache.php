<?php

namespace Elemacy\TemplateLibrary;

defined('ABSPATH') || exit;

use Elemacy\Conditions\ConditionRepository;
use Elemacy\Core\Constants\PostStatus;
use Elemacy\TemplateLibrary\Constants\MetaKeys;
use WP_Query;

/**
 * Caches the per-type candidate index used to resolve which library items
 * apply to a request. The index holds published items' ids + raw conditions.
 *
 * @since 1.0.0
 */
class ResolverCache
{
    /**
     * Option key of the stored candidate index.
     *
     * @since 1.0.0
     */
    public const OPTION = 'elemacy_library_index';

    /**
     * The stored entry structure this code reads and writes, persisted next
     * to the index. A stored index carrying any other value — or none — was
     * written by another release (older or newer), so it is never
     * interpreted: it is a miss and gets rebuilt. Bump this whenever an
     * index entry's structure changes; a cache is rebuilt, never migrated.
     *
     * @since 1.0.0
     */
    public const SHAPE = 1;

    /**
     * Small autoloaded counter, separate from the (non-autoloaded) index
     * option itself — bumped on every invalidate() so a rebuild started
     * under an older generation can detect a newer one landed while it was
     * still running and discard its own result instead of overwriting
     * fresher data.
     *
     * @since 1.0.0
     */
    public const GENERATION_OPTION = 'elemacy_library_index_generation';

    /**
     * Bounded expiring mutex (a WordPress transient, so it recovers on its
     * own if a rebuild never reaches release_lock(), e.g. a fatal error)
     * that only reduces redundant concurrent rebuild queries — correctness
     * against a stale overwrite is the generation check above, not this
     * lock, so losing the race to acquire it is always safe to skip.
     *
     * @since 1.0.0
     */
    public const LOCK_KEY = 'elemacy_library_index_rebuild_lock';
    /**
     * Seconds after which the rebuild lock expires.
     *
     * @since 1.0.0
     */
    public const LOCK_TTL = 30;

    /**
     * Cached candidate index for this request.
     *
     * @since 1.0.0
     *
     * @var array<string, array<int, array{id:int, conditions:array}>>|null
     */
    protected static ?array $memo = null;

    /**
     * Whether an index rebuild is already scheduled for shutdown.
     *
     * @since 1.0.0
     *
     * @var bool
     */
    protected static bool $rebuild_scheduled = false;

    /**
     * Returns the candidate index by type, building it when the cache is missing.
     *
     * @since 1.0.0
     *
     * @return array<string, array<int, array{id:int, conditions:array}>>
     */
    public function get_index(): array
    {
        if (static::$memo !== null) {
            return static::$memo;
        }

        $stored = get_option(self::OPTION, null);

        if (
            is_array($stored)
            && self::SHAPE === ($stored['shape'] ?? null)
            && is_array($stored['index'] ?? null)
        ) {
            static::$memo = $stored['index'];

            return $stored['index'];
        }

        // Cache miss: every caller still gets a correct, freshly-built index
        // for its own request immediately — never blocked on a lock
        // ("do not block a public request indefinitely"). Persisting it is a
        // best-effort optimization for the *next* request, applied only if
        // no concurrent write landed while this build ran (the same
        // generation guard as invalidate()'s own scheduled rebuild below).
        $generation = static::current_generation();
        $index = $this->build_index();

        if ($this->acquire_lock()) {
            try {
                if (!$this->generation_changed($generation)) {
                    update_option(self::OPTION, $this->envelope($index), false);
                }
            } finally {
                $this->release_lock();
            }
        }

        static::$memo = $index;

        return $index;
    }

    /**
     * Deletes the cached index and schedules a rebuild at shutdown.
     *
     * @since 1.0.0
     */
    public function invalidate(): void
    {
        static::$memo = null;
        delete_option(self::OPTION);
        update_option(self::GENERATION_OPTION, static::current_generation() + 1, true);

        if (!static::$rebuild_scheduled) {
            static::$rebuild_scheduled = true;
            add_action('shutdown', static function (): void {
                static::$memo = null;
                static::$rebuild_scheduled = false;
                (new static())->rebuild_if_still_current(static::current_generation());
            });
        }
    }

    /**
     * Rebuilds and persists the index only if no later invalidate() has
     * bumped the generation since this rebuild started — checked both
     * before and after the (potentially slow) candidate query, since a
     * concurrent request's write can land at any point during it.
     *
     * @since 1.0.0
     */
    protected function rebuild_if_still_current(int $expected_generation): void
    {
        if (!$this->acquire_lock()) {
            return;
        }

        try {
            if ($this->generation_changed($expected_generation)) {
                return;
            }

            $index = $this->build_index();

            if ($this->generation_changed($expected_generation)) {
                return;
            }

            update_option(self::OPTION, $this->envelope($index), false);
            static::$memo = $index;
        } finally {
            $this->release_lock();
        }
    }

    /**
     * Checks whether the index was invalidated after the given generation.
     *
     * @since 1.0.0
     */
    protected function generation_changed(int $expected_generation): bool
    {
        return static::current_generation() !== $expected_generation;
    }

    /**
     * The stored generation, read from the database: get_option() would return
     * what this request loaded at its start, hiding another request's change.
     *
     * @since 1.0.0
     */
    protected static function current_generation(): int
    {
        global $wpdb;

        return (int) $wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", self::GENERATION_OPTION));
    }

    /**
     * Takes the rebuild lock, returning false when it is already held.
     *
     * @since 1.0.0
     */
    protected function acquire_lock(): bool
    {
        if (false !== get_transient(self::LOCK_KEY)) {
            return false;
        }

        set_transient(self::LOCK_KEY, 1, self::LOCK_TTL);

        return true;
    }

    /**
     * Frees the rebuild lock.
     *
     * @since 1.0.0
     */
    protected function release_lock(): void
    {
        delete_transient(self::LOCK_KEY);
    }

    /**
     * Wraps the index with its structure version for storage.
     *
     * @since 1.0.0
     *
     * @param array<string, array<int, array{id:int, conditions:array}>> $index
     * @return array{shape:int, index:array<string, array<int, array{id:int, conditions:array}>>}
     */
    protected function envelope(array $index): array
    {
        return [
            'shape' => self::SHAPE,
            'index' => $index,
        ];
    }

    /**
     * Drops only the in-request memo, leaving the persistent option (this
     * site's own candidate data) untouched — used when the acting site
     * changes mid-request (switch_to_blog()/restore_current_blog()) so the
     * next get_index() call re-reads get_option() under the now-current
     * site's own table prefix instead of returning another site's cached
     * array. (A full invalidate() here would wrongly delete and schedule a
     * rebuild of the *current* site's index for a change that happened on a
     * *different* site.)
     *
     * @since 1.0.0
     */
    public static function forget_memo(): void
    {
        static::$memo = null;
    }

    /**
     * Builds the index of published items and their conditions, newest first.
     *
     * @since 1.0.0
     *
     * @return array<string, array<int, array{id:int, conditions:array}>>
     */
    protected function build_index(): array
    {
        $query = new WP_Query([
            'post_type'      => LibraryPostType::POST_TYPE,
            'post_status'    => PostStatus::PUBLISH,
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'no_found_rows'  => true,
            // ID DESC breaks ties between candidates sharing the same date
            // (e.g. bulk-imported together) deterministically — SQL's ORDER
            // BY date alone does not guarantee stable ordering for ties. This
            // newest-first order is the public tie-break between equally
            // specific templates (docs/CONTRACTS.md § Theme template targeting).
            'orderby'        => [
                'date' => 'DESC',
                'ID'   => 'DESC',
            ],
        ]);

        $post_ids = array_map('intval', $query->posts);

        if (empty($post_ids)) {
            return [];
        }

        // A candidate is selected on exactly two fields; loading every
        // Elementor document's entire meta cache (update_meta_cache()) to
        // read them would also pull in _elementor_data/_elementor_css and
        // similar large, unrelated values for every candidate.
        // One targeted query for only those two keys avoids that.
        $fields = $this->load_selection_fields($post_ids);
        $index  = [];

        foreach ($post_ids as $post_id) {
            $type = (string) ($fields[$post_id][MetaKeys::TEMPLATE_TYPE] ?? '');

            if ($type === '') {
                continue;
            }

            $conditions = $fields[$post_id][ConditionRepository::META_KEY] ?? [];

            $index[$type][] = [
                'id'         => $post_id,
                'conditions' => is_array($conditions) ? $conditions : [],
            ];
        }

        return $index;
    }

    /**
     * Returns the type and conditions meta of the given posts in one query.
     *
     * @since 1.0.0
     *
     * @param int[] $post_ids
     * @return array<int, array<string, mixed>> post_id => [meta_key => unserialized value]
     */
    protected function load_selection_fields(array $post_ids): array
    {
        global $wpdb;

        // {$wpdb->postmeta} is the table name, which $wpdb->prepare() cannot
        // itself parameterize; {$id_placeholders} interpolates only the "%d"
        // *tokens* (one per post id, counted below), never a value — every
        // actual id/key value is still bound through prepare()'s own args.
        // The sniffs below can't statically count a placeholder list built at
        // runtime, hence the disable rather than a same-line ignore (which
        // cannot reach a violation reported on a different physical line of
        // one multi-line statement).
        // phpcs:disable WordPress.DB.PreparedSQLPlaceholders, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $id_placeholders = implode(',', array_fill(0, count($post_ids), '%d'));
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT post_id, meta_key, meta_value FROM {$wpdb->postmeta}"
            . " WHERE post_id IN ({$id_placeholders}) AND meta_key IN (%s, %s)",
            array_merge($post_ids, [MetaKeys::TEMPLATE_TYPE, ConditionRepository::META_KEY])
        ));
        // phpcs:enable WordPress.DB.PreparedSQLPlaceholders, WordPress.DB.PreparedSQL.InterpolatedNotPrepared

        $fields = [];

        foreach ($rows as $row) {
            $fields[(int) $row->post_id][$row->meta_key] = maybe_unserialize($row->meta_value);
        }

        return $fields;
    }
}
