<?php

namespace Elemacy\Conditions\Archive;

defined('ABSPATH') || exit;

use Elemacy\Conditions\Specificity;
use Elemacy\Conditions\BaseCondition;
use Elemacy\Conditions\DTO\ConditionRuleDTO;
use Elemacy\Support\PostTypes;

/**
 * The display condition that matches the archives of a post type.
 *
 * @since 1.0.0
 */
class PostType extends BaseCondition
{
    /**
     * Returns the Post Type Archive condition's identifier.
     *
     * @since 1.0.0
     */
    public function get_name(): string
    {
        return 'archive/post_type';
    }

    /**
     * Returns the Post Type Archive condition's type, which is archive.
     *
     * @since 1.0.0
     */
    public function get_type(): string
    {
        return 'archive';
    }

    /**
     * Returns the Post Type Archive condition's label.
     *
     * @since 1.0.0
     */
    public function get_label(): string
    {
        return __('Post Type Archive', 'elemacy');
    }

    /**
     * One post type archive with a value; every archive without one.
     *
     * @since 1.0.0
     */
    public function get_specificity(ConditionRuleDTO $rule): int
    {
        return Specificity::narrowed($rule->value, Specificity::TYPE, Specificity::SECTION);
    }

    /**
     * Decided from the request alone, never from the posts it lists, so an
     * empty archive matches as a full one does. A post type's archives are
     * its own archive (the blog index for Posts), the archive of any
     * taxonomy registered for it, and, for Posts, date and author archives.
     *
     * @since 1.0.0
     */
    public function check(ConditionRuleDTO $rule): bool
    {
        $value = $rule->value;

        if ($value === '') {
            return (is_archive() || is_home()) && !$this->is_product_archive();
        }

        if ($value === 'post' && (is_home() || is_date() || is_author())) {
            return true;
        }

        return is_post_type_archive($value) || $this->is_taxonomy_archive_of($value);
    }

    /**
     * Post type whose archives "All archives" leaves alone: WooCommerce's
     * products, which keep WooCommerce's own templates (prices, Add to cart)
     * unless a template targets Products.
     *
     * @since 1.0.0
     */
    private const OWN_TEMPLATE_POST_TYPE = 'product';

    /**
     * Whether this is the products archive (the shop) or the archive of a
     * taxonomy registered only for products (product categories, tags and
     * attributes).
     *
     * @since 1.0.0
     */
    private function is_product_archive(): bool
    {
        if (!post_type_exists(self::OWN_TEMPLATE_POST_TYPE)) {
            return false;
        }

        if (is_post_type_archive(self::OWN_TEMPLATE_POST_TYPE)) {
            return true;
        }

        if (!is_tax()) {
            return false;
        }

        $term = get_queried_object();
        $taxonomy = $term instanceof \WP_Term ? get_taxonomy($term->taxonomy) : false;

        return $taxonomy && [self::OWN_TEMPLATE_POST_TYPE] === array_values((array) $taxonomy->object_type);
    }

    /**
     * Checks for a term archive whose taxonomy is registered for the post type.
     *
     * @since 1.0.0
     */
    private function is_taxonomy_archive_of(string $post_type): bool
    {
        if (!is_category() && !is_tag() && !is_tax()) {
            return false;
        }

        $term = get_queried_object();
        $taxonomy = $term instanceof \WP_Term ? get_taxonomy($term->taxonomy) : false;

        return $taxonomy && in_array($post_type, (array) $taxonomy->object_type, true);
    }

    /**
     * Returns the Post Type Archive condition's values: first the label of
     * its no-post-type choice (value ''), then the post types that have an
     * archive or a public taxonomy, Posts always. Other public types (Pages)
     * are marked hidden: a rule saved with one keeps its value and label,
     * but it is not offered.
     *
     * @since 1.0.0
     */
    public function get_sub_values(): array
    {
        $values = [
            [
                'value' => '',
                'label' => __('All archives (blog, categories, tags, dates, authors)', 'elemacy'),
            ],
        ];

        foreach (PostTypes::as_sub_values() as $choice) {
            if (!$this->has_archives($choice['value'])) {
                $choice['hidden'] = true;
            }
            $values[] = $choice;
        }

        return $values;
    }

    /**
     * Checks that a post type has archive pages of its own: a post type
     * archive, or a public taxonomy. Posts always do (the blog, categories,
     * tags, dates and authors).
     *
     * @since 1.0.0
     */
    private function has_archives(string $post_type): bool
    {
        if ('post' === $post_type) {
            return true;
        }

        $object = get_post_type_object($post_type);

        if ($object && !empty($object->has_archive)) {
            return true;
        }

        foreach (get_object_taxonomies($post_type, 'objects') as $taxonomy) {
            if (!empty($taxonomy->public)) {
                return true;
            }
        }

        return false;
    }
}
