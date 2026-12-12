<?php

namespace Elemacy\Modules\LoopBuilder\DataSources;

defined('ABSPATH') || exit;

use Elemacy\Elementor\Documents\PreviewablePageBase;
use Elemacy\Widgets\BaseWidget;
use Elemacy\Loop\Contracts\LoopDataSourceInterface;
use Elemacy\Loop\Contracts\LoopItemInterface;
use Elemacy\Loop\Contracts\PageUrlPaginatedSourceInterface;
use Elemacy\Loop\Contracts\PublicLoopSourcePolicyInterface;
use Elemacy\Loop\DTO\LoopResultDTO;
use Elemacy\Loop\Sources\CurrentQuery\CurrentQueryQuery;
use Elementor\Controls_Manager;

/**
 * Built-in Current Query data source: lists exactly what the page's own main
 * query returned, so a loop in an archive, search, shop, blog or singular
 * template shows what that page shows without the author knowing the query in
 * advance. Later pages are the page's own paginated URLs (see
 * PageUrlPaginatedSourceInterface), so nothing is rebuilt and nothing the
 * browser sends can widen the result.
 *
 * @since 1.0.0
 */
class CurrentQueryDataSource implements LoopDataSourceInterface, PublicLoopSourcePolicyInterface, PageUrlPaginatedSourceInterface
{
    /**
     * Lists the posts of the page's main query.
     *
     * @since 1.0.0
     *
     * @var CurrentQueryQuery
     */
    protected CurrentQueryQuery $query;
    /**
     * Supplies the preview item of a Loop Item template.
     *
     * @since 1.0.0
     *
     * @var LoopDataSourceInterface
     */
    protected LoopDataSourceInterface $preview;

    /**
     * Sets up the source with its query and preview provider, or the defaults.
     *
     * @since 1.0.0
     *
     * @param CurrentQueryQuery|null       $query   Runs the main-query listing.
     * @param LoopDataSourceInterface|null $preview Supplies the standalone preview
     *                                              item; defaults to the Posts
     *                                              source's most-recent-post fallback.
     */
    public function __construct(?CurrentQueryQuery $query = null, ?LoopDataSourceInterface $preview = null)
    {
        $this->query = $query ?? new CurrentQueryQuery();
        $this->preview = $preview ?? new PostsDataSource();
    }

    /**
     * Returns the Current Query source's key.
     *
     * @since 1.0.0
     */
    public function get_key(): string
    {
        return 'current_query';
    }

    /**
     * Returns the Current Query source's label.
     *
     * @since 1.0.0
     */
    public function get_label(): string
    {
        return esc_html__('Current Query', 'elemacy');
    }

    /**
     * Adds a notice explaining that the page's own query is listed.
     *
     * @since 1.0.0
     */
    public function register_controls(BaseWidget $widget): void
    {
        $widget->add_control(
            'current_query_notice',
            [
                'type' => Controls_Manager::RAW_HTML,
                'raw' => esc_html__('Lists the posts of the page this widget is on (an archive, search, shop, blog or single page), with that page\'s own order and page size. Loops on one page share the page number.', 'elemacy'),
                'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
                'condition' => ['data_source' => $this->get_key()],
            ]
        );
    }

    /**
     * Returns the posts that the page's own main query found.
     *
     * @since 1.0.0
     */
    public function get_items(array $settings): LoopResultDTO
    {
        return $this->query->get_items($settings);
    }

    /**
     * Nothing to validate or carry: the page of results is whatever page the
     * visitor requested, and WordPress's main query already holds it. No
     * authored setting is read, so none reaches the query.
     *
     * {@inheritDoc}
     *
     * @since 1.0.0
     */
    public function get_public_settings(array $settings, array $context, int $page): array
    {
        return [];
    }

    /**
     * Adds no preview controls, because the page decides which posts show.
     *
     * @since 1.0.0
     */
    public function register_preview_controls(PreviewablePageBase $document): void
    {
        // The page decides the posts, so there is nothing to choose.
    }

    /**
     * Returns the Posts source's default preview item, the most recent post.
     *
     * @since 1.0.0
     */
    public function resolve_preview_item(array $settings): ?LoopItemInterface
    {
        return $this->preview->resolve_preview_item([]);
    }
}
