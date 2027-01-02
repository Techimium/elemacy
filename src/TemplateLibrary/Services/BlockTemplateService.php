<?php

namespace Elemacy\TemplateLibrary\Services;

defined('ABSPATH') || exit;

use Elemacy\Core\Constants\PostStatus;
use Elemacy\Http\DTO\PaginatedResultDTO;
use Elemacy\Http\Exceptions\NotFoundException;
use Elemacy\Core\Hooks;
use Elemacy\TemplateLibrary\Constants\MetaKeys;
use Elemacy\TemplateLibrary\DocumentDuplicator;
use Elemacy\TemplateLibrary\DocumentWriter;
use Elemacy\TemplateLibrary\DTO\BlockTemplateDTO;
use Elemacy\TemplateLibrary\DTO\BlockTemplateListFilterDTO;
use Elemacy\TemplateLibrary\DTO\CreateBlockTemplateDTO;
use Elemacy\TemplateLibrary\DTO\UpdateBlockTemplateDTO;
use Elemacy\TemplateLibrary\LibraryChanged;
use Elemacy\TemplateLibrary\LibraryPostType;
use Elemacy\TemplateLibrary\LibraryRepository;
use Elemacy\TemplateLibrary\TypeRegistry;
use Elemacy\Support\PostDates;
use WP_Post;
use WP_Query;

/**
 * CRUD for "block" library items — referenced-by-ID building blocks (Loop
 * today). Lives in Core because these items sit on the always-registered
 * library CPT and are not owned by any toggleable module.
 *
 * @since 1.0.0
 */
class BlockTemplateService
{
    /**
     * Library group of block templates.
     *
     * @since 1.0.0
     */
    public const GROUP = 'block';

    /**
     * Default page size when the request omits (or under/over-shoots) per_page.
     *
     * @since 1.0.0
     *
     * @var int
     */
    public const DEFAULT_PER_PAGE = 20;

    /**
     * Repository for library posts and their meta.
     *
     * @since 1.0.0
     *
     * @var LibraryRepository
     */
    protected LibraryRepository $repository;
    /**
     * Writes library documents and keeps their type in step.
     *
     * @since 1.0.0
     *
     * @var DocumentWriter
     */
    protected DocumentWriter $writer;
    /**
     * Copies library documents.
     *
     * @since 1.0.0
     *
     * @var DocumentDuplicator
     */
    protected DocumentDuplicator $duplicator;
    /**
     * Registry of library item types.
     *
     * @since 1.0.0
     *
     * @var TypeRegistry
     */
    protected TypeRegistry $types;

    /**
     * Sets up the repository and services used for block templates.
     *
     * @since 1.0.0
     */
    public function __construct(
        LibraryRepository $repository,
        DocumentWriter $writer,
        DocumentDuplicator $duplicator,
        TypeRegistry $types
    ) {
        $this->repository = $repository;
        $this->writer = $writer;
        $this->duplicator = $duplicator;
        $this->types = $types;
    }

    /**
     * A page of block templates (BlockTemplateDTO items) matching the filter, plus pagination totals.
     *
     * @since 1.0.0
     */
    public function get_all(BlockTemplateListFilterDTO $filter_dto): PaginatedResultDTO
    {
        $page = max(1, (int) $filter_dto->page);
        $per_page = (int) $filter_dto->per_page;
        $per_page = $per_page > 0 ? min(100, $per_page) : self::DEFAULT_PER_PAGE;

        $query = $this->query($filter_dto, $per_page, $page);
        $templates = $this->hydrate($query);

        return new PaginatedResultDTO($templates, (int) $query->found_posts, (int) $query->max_num_pages, $page, $per_page);
    }

    /**
     * Every block template matching the filter, unbounded — for internal
     * callers (e.g. an Elementor control's option list) that need the full set
     * rather than one REST page.
     *
     * @since 1.0.0
     *
     * @return BlockTemplateDTO[]
     */
    public function get_all_unbounded(BlockTemplateListFilterDTO $filter_dto): array
    {
        return $this->hydrate($this->query($filter_dto, -1, 1));
    }

    /**
     * Runs the post query for block templates that match the filter.
     *
     * @since 1.0.0
     */
    private function query(BlockTemplateListFilterDTO $filter_dto, int $per_page, int $page): WP_Query
    {
        $query_args = [
            'post_type' => LibraryPostType::POST_TYPE,
            'post_status' => PostStatus::ANY,
            'posts_per_page' => $per_page,
            'paged' => $page,
            'orderby' => 'date',
            'order' => 'DESC',
        ];

        if (is_string($filter_dto->search) && $filter_dto->search !== '') {
            $query_args['s'] = $filter_dto->search;
        }

        // The CPT is shared with theme templates and popups, so always scope to
        // block-group types: either the requested type (when it really is a
        // block type — a foreign type must not leak other groups' items through
        // this endpoint) or every block type.
        if (!empty($filter_dto->type) && in_array($filter_dto->type, $this->block_types(), true)) {
            $query_args['meta_query'] = [
                [
                    'key' => MetaKeys::TEMPLATE_TYPE,
                    'value' => $filter_dto->type,
                ],
            ];
        } else {
            $query_args['meta_query'] = [
                [
                    'key' => MetaKeys::TEMPLATE_TYPE,
                    'value' => $this->block_types(),
                    'compare' => 'IN',
                ],
            ];
        }

        if (!empty($filter_dto->status)) {
            $query_args['post_status'] = $filter_dto->status;
        }

        return new WP_Query($query_args);
    }

    /**
     * Turns the posts of a query into block template data objects.
     *
     * @since 1.0.0
     *
     * @return BlockTemplateDTO[]
     */
    private function hydrate(WP_Query $query): array
    {
        $templates = [];

        // Walk the result directly. the_post() would leave the last template as the
        // global post, and wp_reset_postdata() cannot undo that when the main query
        // has no current post (an Elementor editor render): a Loop widget listing its
        // item templates would then find itself "inside" one of them.
        foreach ($query->posts as $post) {
            $templates[] = $this->create_dto($post);
        }

        return $templates;
    }

    /**
     * Returns the block template with this ID, or null.
     *
     * @since 1.0.0
     */
    public function get(int $id): ?BlockTemplateDTO
    {
        $post = $this->repository->find($id);

        if (!$this->repository->owns($post, self::GROUP)) {
            return null;
        }

        return $this->create_dto($post);
    }

    /**
     * Returns the block template with this ID, or throws when it is not found.
     *
     * @since 1.0.0
     */
    public function get_or_fail(int $id): BlockTemplateDTO
    {
        $template = $this->get($id);

        if (!$template) {
            throw new NotFoundException(esc_html__('Template not found.', 'elemacy'));
        }

        return $template;
    }

    /**
     * Creates a block template with its editor defaults.
     *
     * @since 1.0.0
     */
    public function create(CreateBlockTemplateDTO $dto): BlockTemplateDTO
    {
        $post_id = $this->writer->create(self::GROUP, [
            'post_title' => $dto->title ?? '',
            'post_status' => $dto->status ?? PostStatus::PUBLISH,
        ], isset($dto->type) ? (string) $dto->type : '');

        $this->apply_editor_defaults($post_id);
        $this->notify($post_id, LibraryChanged::CREATED);

        return $this->create_dto(get_post($post_id));
    }

    /**
     * Updates a block template's title, status and type.
     *
     * @since 1.0.0
     */
    public function update(int $id, UpdateBlockTemplateDTO $dto): BlockTemplateDTO
    {
        $post_fields = [];

        if (isset($dto->title)) {
            $post_fields['post_title'] = $dto->title;
        }

        if (isset($dto->status)) {
            $post_fields['post_status'] = $dto->status;
        }

        $this->writer->update($id, self::GROUP, $post_fields, isset($dto->type) ? (string) $dto->type : null);
        $this->notify($id, LibraryChanged::UPDATED);

        return $this->create_dto(get_post($id));
    }

    /**
     * Copies a block template as a draft and returns the copy.
     *
     * @since 1.0.0
     */
    public function duplicate(int $id): BlockTemplateDTO
    {
        $new_id = $this->duplicator->duplicate($id, self::GROUP);

        $this->apply_editor_defaults($new_id);
        $this->notify($new_id, LibraryChanged::DUPLICATED);

        return $this->create_dto(get_post($new_id));
    }

    /**
     * Permanently deletes a block template.
     *
     * @since 1.0.0
     */
    public function delete(int $id): bool
    {
        $this->writer->owned_or_fail($id, self::GROUP);
        $this->repository->delete($id);
        $this->notify($id, LibraryChanged::DELETED);

        return true;
    }

    /**
     * Editor defaults every block item needs regardless of type — a bare
     * Canvas (no theme header/footer) and builder edit mode — reasserted
     * unconditionally so a duplicate whose source predates these defaults
     * still gets them.
     *
     * @since 1.0.0
     */
    protected function apply_editor_defaults(int $id): void
    {
        $this->repository->set_meta($id, '_wp_page_template', 'elementor_canvas');
        $this->repository->set_meta($id, '_elementor_edit_mode', 'builder');
    }

    /**
     * Announces that a block template has changed.
     *
     * @since 1.0.0
     *
     * @param int                                                                                                $id
     * @param LibraryChanged::CREATED|LibraryChanged::UPDATED|LibraryChanged::DUPLICATED|LibraryChanged::DELETED $action
     */
    protected function notify(int $id, string $action): void
    {
        $type = (string) $this->repository->get_meta($id, MetaKeys::TEMPLATE_TYPE);

        /** This action is documented in elemacy/src/Modules/Popups/Services/PopupService.php */
        do_action(Hooks::LIBRARY_CHANGED_ACTION, new LibraryChanged($id, self::GROUP, $type, $action));
    }

    /**
     * The library item types this service is responsible for.
     *
     * @since 1.0.0
     *
     * @return string[]
     */
    protected function block_types(): array
    {
        return $this->types->names_in_group(self::GROUP);
    }

    /**
     * Builds the block template data object from a post.
     *
     * @since 1.0.0
     */
    protected function create_dto(WP_Post $post): BlockTemplateDTO
    {
        $dto = new BlockTemplateDTO();
        $dto->id = $post->ID;
        $dto->title = $post->post_title;
        $dto->status = $post->post_status;
        $dto->type = get_post_meta($post->ID, MetaKeys::TEMPLATE_TYPE, true);
        $dto->author = (int) $post->post_author;
        $dto->date = PostDates::gmt_datetime($post);

        return $dto;
    }
}
