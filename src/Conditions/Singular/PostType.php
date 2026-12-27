<?php

namespace Elemacy\Conditions\Singular;

defined('ABSPATH') || exit;

use Elemacy\Conditions\Specificity;
use Elemacy\Conditions\BaseCondition;
use Elemacy\Conditions\DTO\ConditionRuleDTO;
use Elemacy\Support\PostTypes;

/**
 * The display condition that matches singular content of a post type.
 *
 * @since 1.0.0
 */
class PostType extends BaseCondition
{
    /**
     * Returns the Singular condition's identifier.
     *
     * @since 1.0.0
     */
    public function get_name(): string
    {
        return 'singular/post_type';
    }

    /**
     * Returns the Singular condition's type, which is singular.
     *
     * @since 1.0.0
     */
    public function get_type(): string
    {
        return 'singular';
    }

    /**
     * Returns the Singular condition's label.
     *
     * @since 1.0.0
     */
    public function get_label(): string
    {
        return __('Singular', 'elemacy');
    }

    /**
     * One post type with a value; every singular document without one.
     *
     * @since 1.0.0
     */
    public function get_specificity(ConditionRuleDTO $rule): int
    {
        return Specificity::narrowed($rule->value, Specificity::TYPE, Specificity::SECTION);
    }

    /**
     * Checks for a singular page, limited to the chosen post type if one is set.
     *
     * @since 1.0.0
     */
    public function check(ConditionRuleDTO $rule): bool
    {
        if ($rule->value !== '') {
            return is_singular($rule->value);
        }

        return is_singular() && !$this->is_woocommerce_page();
    }

    /**
     * Whether this is a page WooCommerce draws itself, which "All" leaves
     * alone as "All archives" leaves the shop: a product, or the cart,
     * checkout or account page. A template that targets Products, or Pages
     * with that page, still matches.
     *
     * @since 1.0.0
     */
    private function is_woocommerce_page(): bool
    {
        if (!post_type_exists('product')) {
            return false;
        }

        if (is_singular('product')) {
            return true;
        }

        if (!function_exists('wc_get_page_id')) {
            return false;
        }

        $pages = array_filter([wc_get_page_id('cart'), wc_get_page_id('checkout'), wc_get_page_id('myaccount')], static fn ($id): bool => $id > 0);

        return $pages !== [] && is_page($pages);
    }

    /**
     * Returns the post types offered as the Singular condition's values.
     *
     * @since 1.0.0
     */
    public function get_sub_values(): array
    {
        return PostTypes::as_sub_values();
    }
}
