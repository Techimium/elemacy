<?php

namespace Elemacy\Conditions\Placeholders;

defined('ABSPATH') || exit;

use Elemacy\Conditions\Specificity;
use Elemacy\Conditions\DTO\ConditionRuleDTO;
use Elemacy\Conditions\Support\Taxonomies;
use WP_Taxonomy;

/**
 * Placeholder for Pro's per-taxonomy "{Taxonomy} Archive" condition. One instance is
 * registered per public taxonomy, matching the name pro overrides.
 *
 * @since 1.0.0
 */
class TaxonomyArchive extends PlaceholderCondition
{
    /**
     * Stores the name of the taxonomy this condition covers.
     *
     * @since 1.0.0
     *
     * @var string
     */
    protected string $taxonomy;
    /**
     * Stores the singular label of the taxonomy.
     *
     * @since 1.0.0
     *
     * @var string
     */
    protected string $singular;

    /**
     * Sets up the condition for the given taxonomy.
     *
     * @since 1.0.0
     */
    public function __construct(WP_Taxonomy $taxonomy)
    {
        $this->taxonomy = $taxonomy->name;
        $this->singular = $taxonomy->labels->singular_name ?? $taxonomy->label;
    }

    /**
     * One placeholder per public taxonomy. Called at registration time (on `init`),
     * once taxonomies are available.
     *
     * @since 1.0.0
     *
     * @return self[]
     */
    public static function make_all(): array
    {
        return array_map(
            static fn(WP_Taxonomy $taxonomy): self => new self($taxonomy),
            Taxonomies::public_objects()
        );
    }

    /**
     * Returns the Taxonomy Archive condition's identifier, ending in the taxonomy.
     *
     * @since 1.0.0
     */
    public function get_name(): string
    {
        return 'archive/tax/' . $this->taxonomy;
    }

    /**
     * Returns the Taxonomy Archive condition's type, which is archive.
     *
     * @since 1.0.0
     */
    public function get_type(): string
    {
        return 'archive';
    }

    /**
     * Returns the Taxonomy Archive condition's label with the taxonomy name.
     *
     * @since 1.0.0
     */
    public function get_label(): string
    {
        /* translators: %s: taxonomy singular name, e.g. "Category". */
        return sprintf(__('%s Archive', 'elemacy'), $this->singular);
    }

    /**
     * One term archive with a value; the whole taxonomy without one.
     *
     * @since 1.0.0
     */
    public function get_specificity(ConditionRuleDTO $rule): int
    {
        return Specificity::narrowed($rule->value, Specificity::OBJECT, Specificity::TYPE);
    }
}
