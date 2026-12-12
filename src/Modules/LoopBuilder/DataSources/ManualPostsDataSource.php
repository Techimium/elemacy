<?php

namespace Elemacy\Modules\LoopBuilder\DataSources;

defined('ABSPATH') || exit;

use Elemacy\Elementor\Controls\Query\QueryControl;
use Elemacy\Elementor\Controls\Query\QueryService;
use Elemacy\Elementor\Documents\PreviewablePageBase;
use Elemacy\Loop\Contracts\LoopDataSourceInterface;
use Elemacy\Loop\Contracts\LoopItemInterface;
use Elemacy\Loop\Contracts\PublicLoopSourcePolicyInterface;
use Elemacy\Loop\Contracts\SharedPageSizeSourceInterface;
use Elemacy\Loop\DTO\LoopResultDTO;
use Elemacy\Loop\Sources\ManualPosts\ManualPostsPolicy;
use Elemacy\Loop\Sources\ManualPosts\ManualPostsQuery;
use Elemacy\Loop\Sources\ManualPosts\ManualPostsSettings;
use Elemacy\Support\PostTypes;
use Elemacy\Widgets\BaseWidget;

/**
 * Posts an editor picks by hand, from any public post type, in the picked order.
 *
 * @since 1.0.0
 */
class ManualPostsDataSource implements LoopDataSourceInterface, PublicLoopSourcePolicyInterface, SharedPageSizeSourceInterface
{
    /**
     * Lists the hand-picked posts.
     *
     * @since 1.0.0
     *
     * @var ManualPostsQuery
     */
    protected ManualPostsQuery $query;
    /**
     * Decides which settings a public request may use.
     *
     * @since 1.0.0
     *
     * @var ManualPostsPolicy
     */
    protected ManualPostsPolicy $policy;
    /**
     * Supplies the preview item of a Loop Item template.
     *
     * @since 1.0.0
     *
     * @var LoopDataSourceInterface
     */
    protected LoopDataSourceInterface $preview;

    /**
     * Sets up the source with its query, policy and preview provider, or the defaults.
     *
     * @since 1.0.0
     */
    public function __construct(?ManualPostsQuery $query = null, ?ManualPostsPolicy $policy = null, ?LoopDataSourceInterface $preview = null)
    {
        $this->query = $query ?? new ManualPostsQuery();
        $this->policy = $policy ?? new ManualPostsPolicy();
        $this->preview = $preview ?? new PostsDataSource();
    }

    /**
     * Returns the Manual Selection source's key.
     *
     * @since 1.0.0
     */
    public function get_key(): string
    {
        return 'manual_posts';
    }

    /**
     * Returns the Manual Selection source's label.
     *
     * @since 1.0.0
     */
    public function get_label(): string
    {
        return esc_html__('Manual Selection', 'elemacy');
    }

    /**
     * Registers the post picker of the Manual Selection source.
     *
     * @since 1.0.0
     */
    public function register_controls(BaseWidget $widget): void
    {
        $condition = ['data_source' => $this->get_key()];

        $widget->add_control(
            ManualPostsSettings::IDS,
            [
                'label' => esc_html__('Posts', 'elemacy'),
                'type' => QueryControl::TYPE,
                'label_block' => true,
                'multiple' => true,
                'autocomplete' => [
                    'object' => QueryService::OBJECT_POST,
                    'query' => ['post_type' => PostTypes::public_names()],
                ],
                'default' => [],
                'description' => esc_html__('Posts appear in the order you pick them.', 'elemacy'),
                'condition' => $condition,
            ]
        );
    }

    /**
     * Returns the hand-picked posts for the given widget settings.
     *
     * @since 1.0.0
     */
    public function get_items(array $settings): LoopResultDTO
    {
        return $this->query->get_items($settings);
    }

    /**
     * {@inheritDoc}
     *
     * @since 1.0.0
     */
    public function get_public_settings(array $settings, array $context, int $page): array
    {
        return $this->policy->get_public_settings($settings, $context, $page);
    }

    /**
     * Adds no preview controls, because the Posts source already provides them.
     *
     * @since 1.0.0
     */
    public function register_preview_controls(PreviewablePageBase $document): void
    {
        // A Loop Item template previews any post the same way: the Posts source owns that control.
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
