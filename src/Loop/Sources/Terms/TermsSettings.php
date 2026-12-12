<?php

namespace Elemacy\Loop\Sources\Terms;

defined('ABSPATH') || exit;

/**
 * The Taxonomy Terms source's setting names and defaults, written once. The
 * names are saved in sites' Elementor data, and Elementor stores nothing for
 * a control left at its default, so neither ever changes
 * (loop-control-defaults.php pins both). The control, the query and the
 * public policy all read them from here.
 *
 * @since 1.0.0
 */
final class TermsSettings
{
    /**
     * Setting name of the taxonomy to list.
     *
     * @since 1.0.0
     */
    public const TAXONOMY = 'taxonomy';
    /**
     * Setting name of the number of terms per page.
     *
     * @since 1.0.0
     */
    public const NUMBER = 'terms_number';
    /**
     * Setting name of the field terms are sorted by.
     *
     * @since 1.0.0
     */
    public const ORDER_BY = 'terms_orderby';
    /**
     * Setting name of the sort direction.
     *
     * @since 1.0.0
     */
    public const ORDER = 'terms_order';
    /**
     * Setting name of the switch that hides terms without posts.
     *
     * @since 1.0.0
     */
    public const HIDE_EMPTY = 'hide_empty';
    /**
     * Setting name of the switch that leaves out the current term.
     *
     * @since 1.0.0
     */
    public const EXCLUDE_CURRENT = 'exclude_current_term';

    /**
     * Taxonomy listed when none is chosen.
     *
     * @since 1.0.0
     */
    public const DEFAULT_TAXONOMY = 'category';
    /**
     * Default number of terms per page.
     *
     * @since 1.0.0
     */
    public const DEFAULT_NUMBER = 6;
    /**
     * Default field terms are sorted by.
     *
     * @since 1.0.0
     */
    public const DEFAULT_ORDER_BY = 'name';
    /**
     * Default sort direction.
     *
     * @since 1.0.0
     */
    public const DEFAULT_ORDER = 'ASC';
    /**
     * Default of the hide empty switch, which is on.
     *
     * @since 1.0.0
     */
    public const DEFAULT_HIDE_EMPTY = 'yes';
    /**
     * Default of the exclude current term switch, which is on.
     *
     * @since 1.0.0
     */
    public const DEFAULT_EXCLUDE_CURRENT = 'yes';

    /**
     * Not a control: the current term the public policy adds for the query.
     *
     * @since 1.0.0
     */
    public const CURRENT_TERM_ID = 'current_term_id';

    /**
     * Returns the default of each control, keyed by setting name.
     *
     * @since 1.0.0
     *
     * @return array<string, mixed> Each control's default, keyed by its setting name.
     */
    public static function defaults(): array
    {
        return [
            self::TAXONOMY => self::DEFAULT_TAXONOMY,
            self::NUMBER => self::DEFAULT_NUMBER,
            self::ORDER_BY => self::DEFAULT_ORDER_BY,
            self::ORDER => self::DEFAULT_ORDER,
            self::HIDE_EMPTY => self::DEFAULT_HIDE_EMPTY,
            self::EXCLUDE_CURRENT => self::DEFAULT_EXCLUDE_CURRENT,
        ];
    }
}
