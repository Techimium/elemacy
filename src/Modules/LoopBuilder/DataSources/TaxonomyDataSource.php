<?php

namespace Elemacy\Modules\LoopBuilder\DataSources;

defined('ABSPATH') || exit;

use Elemacy\Elementor\Controls\Query\QueryControl;
use Elemacy\Elementor\Controls\Query\QueryService;
use Elemacy\Elementor\Documents\PreviewablePageBase;
use Elemacy\Loop\Contracts\LoopItemInterface;
use Elemacy\Loop\Contracts\PublicLoopSourcePolicyInterface;
use Elemacy\Loop\Sources\Terms\TermsQuery;
use Elemacy\Loop\Sources\Terms\TermsSettings;
use Elemacy\Loop\Items\TermLoopItem;
use Elemacy\Loop\DTO\LoopResultDTO;
use Elemacy\Loop\Sources\Terms\TermsPolicy;
use Elemacy\Loop\Contracts\LoopDataSourceInterface;
use Elementor\Controls_Manager;
use Elemacy\Widgets\BaseWidget;
use WP_Term;
use WP_Term_Query;

/**
 * Built-in Taxonomy Terms data source: loops over a chosen taxonomy's terms
 * instead of posts, so a Loop Grid/Carousel can build a "browse by category"
 * grid or similar.
 *
 * @since 1.0.0
 */
class TaxonomyDataSource implements LoopDataSourceInterface, PublicLoopSourcePolicyInterface
{
    /**
     * Runs the term query for this data source.
     *
     * @since 1.0.0
     *
     * @var TermsQuery
     */
    protected TermsQuery $query;
    /**
     * Rules for what public loop requests may ask of the terms source.
     *
     * @since 1.0.0
     *
     * @var TermsPolicy
     */
    protected TermsPolicy $policy;

    /**
     * Sets up the term query and public policy, creating defaults when none are given.
     *
     * @since 1.0.0
     */
    public function __construct(?TermsQuery $query = null, ?TermsPolicy $policy = null)
    {
        $this->query = $query ?? new TermsQuery();
        $this->policy = $policy ?? new TermsPolicy($this->query);
    }

    /**
     * Returns the terms data source's key.
     *
     * @since 1.0.0
     */
    public function get_key(): string
    {
        return 'terms';
    }

    /**
     * Returns the terms data source's label.
     *
     * @since 1.0.0
     */
    public function get_label(): string
    {
        return esc_html__('Terms', 'elemacy');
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
     * Returns the public taxonomy labels keyed by taxonomy name.
     *
     * @since 1.0.0
     */
    protected function get_public_taxonomies(): array
    {
        $taxonomies = get_taxonomies(['public' => true], 'objects');
        $options = [];

        foreach ($taxonomies as $taxonomy) {
            $options[$taxonomy->name] = $taxonomy->label;
        }

        return $options;
    }

    /**
     * Adds the terms query controls to the widget.
     *
     * @since 1.0.0
     */
    public function register_controls(BaseWidget $widget): void
    {
        $condition = ['data_source' => $this->get_key()];

        $widget->add_control(
            TermsSettings::TAXONOMY,
            [
                'label' => esc_html__('Taxonomy', 'elemacy'),
                'type' => Controls_Manager::SELECT,
                'options' => $this->get_public_taxonomies(),
                'default' => TermsSettings::DEFAULT_TAXONOMY,
                'condition' => $condition,
            ]
        );

        $widget->add_control(
            TermsSettings::NUMBER,
            [
                'label' => esc_html__('Number of Terms', 'elemacy'),
                'type' => Controls_Manager::NUMBER,
                'default' => TermsSettings::DEFAULT_NUMBER,
                'description' => esc_html__('Leave empty to show all terms.', 'elemacy'),
                'condition' => $condition,
            ]
        );

        $widget->add_control(
            TermsSettings::ORDER_BY,
            [
                'label' => esc_html__('Order By', 'elemacy'),
                'type' => Controls_Manager::SELECT,
                'default' => TermsSettings::DEFAULT_ORDER_BY,
                'options' => [
                    'name' => esc_html__('Name', 'elemacy'),
                    'count' => esc_html__('Count', 'elemacy'),
                    'term_id' => esc_html__('Term ID', 'elemacy'),
                    'slug' => esc_html__('Slug', 'elemacy'),
                ],
                'condition' => $condition,
            ]
        );

        $widget->add_control(
            TermsSettings::ORDER,
            [
                'label' => esc_html__('Order', 'elemacy'),
                'type' => Controls_Manager::SELECT,
                'default' => TermsSettings::DEFAULT_ORDER,
                'options' => [
                    'ASC' => esc_html__('ASC', 'elemacy'),
                    'DESC' => esc_html__('DESC', 'elemacy'),
                ],
                'condition' => $condition,
            ]
        );

        $widget->add_control(
            TermsSettings::HIDE_EMPTY,
            [
                'label' => esc_html__('Hide Empty Terms', 'elemacy'),
                'type' => Controls_Manager::SWITCHER,
                'return_value' => 'yes',
                'default' => TermsSettings::DEFAULT_HIDE_EMPTY,
                'condition' => $condition,
            ]
        );

        $widget->add_control(
            TermsSettings::EXCLUDE_CURRENT,
            [
                'label' => esc_html__('Exclude Current Term', 'elemacy'),
                'type' => Controls_Manager::SWITCHER,
                'return_value' => 'yes',
                'default' => TermsSettings::DEFAULT_EXCLUDE_CURRENT,
                'description' => esc_html__('When viewing a term archive, exclude that term from the results.', 'elemacy'),
                'condition' => $condition,
            ]
        );
    }

    /**
     * Returns the loop items for the terms matching the settings.
     *
     * @since 1.0.0
     */
    public function get_items(array $settings): LoopResultDTO
    {
        return $this->query->get_items($settings);
    }

    /**
     * Adds the preview taxonomy and term controls to the loop document.
     *
     * @since 1.0.0
     */
    public function register_preview_controls(PreviewablePageBase $document): void
    {
        $condition = ['preview_data_source' => $this->get_key()];

        $document->add_control(
            'preview_taxonomy',
            [
                'label' => esc_html__('Taxonomy', 'elemacy'),
                'type' => Controls_Manager::SELECT,
                'options' => $this->get_public_taxonomies(),
                'default' => 'category',
                'condition' => $condition,
            ]
        );

        $document->add_control(
            'preview_term',
            [
                'label' => esc_html__('Term', 'elemacy'),
                'type' => QueryControl::TYPE,
                'label_block' => true,
                'placeholder' => esc_html__('Auto (first term)', 'elemacy'),
                'autocomplete' => [
                    'object' => QueryService::OBJECT_TERM,
                    'query' => [],
                ],
                'default' => '',
                'description' => esc_html__("Leave empty to preview the selected taxonomy's first term.", 'elemacy'),
                'condition' => $condition,
            ]
        );
    }

    /**
     * Returns the chosen preview term, or the first term of the preview taxonomy.
     *
     * @since 1.0.0
     */
    public function resolve_preview_item(array $settings): ?LoopItemInterface
    {
        $selected = (int) ($settings['preview_term'] ?? 0);

        if ($selected > 0) {
            $term = get_term($selected);

            if ($term instanceof WP_Term) {
                return new TermLoopItem($term);
            }
        }

        $terms = (new WP_Term_Query([
            'taxonomy' => $settings['preview_taxonomy'] ?? 'category',
            'hide_empty' => false,
            'number' => 1,
        ]))->get_terms();

        return $terms ? new TermLoopItem($terms[0]) : null;
    }
}
