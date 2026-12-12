<?php

namespace Elemacy\Loop\Sources\Users;

defined('ABSPATH') || exit;

/**
 * The Users source's setting names and defaults, written once. The names are
 * saved in sites' Elementor data, and Elementor stores nothing for a control
 * left at its default, so neither ever changes (loop-control-defaults.php
 * pins both). The control, the query and the public policy all read them
 * from here.
 *
 * @since 1.0.0
 */
final class UsersSettings
{
    /**
     * Setting name of the roles to list.
     *
     * @since 1.0.0
     */
    public const ROLES = 'users_roles';
    /**
     * Setting name of the number of users per page.
     *
     * @since 1.0.0
     */
    public const NUMBER = 'users_number';
    /**
     * Setting name of the field users are sorted by.
     *
     * @since 1.0.0
     */
    public const ORDER_BY = 'users_orderby';
    /**
     * Setting name of the sort direction.
     *
     * @since 1.0.0
     */
    public const ORDER = 'users_order';
    /**
     * Setting name of the switch that leaves out the logged-in user.
     *
     * @since 1.0.0
     */
    public const EXCLUDE_CURRENT = 'exclude_current_user';

    /**
     * Default roles filter, which is empty and matches every role.
     *
     * @since 1.0.0
     */
    public const DEFAULT_ROLES = [];
    /**
     * Default number of users per page.
     *
     * @since 1.0.0
     */
    public const DEFAULT_NUMBER = 6;
    /**
     * Default field users are sorted by.
     *
     * @since 1.0.0
     */
    public const DEFAULT_ORDER_BY = 'display_name';
    /**
     * Default sort direction.
     *
     * @since 1.0.0
     */
    public const DEFAULT_ORDER = 'ASC';
    /**
     * Default of the exclude current user switch, which is off.
     *
     * @since 1.0.0
     */
    public const DEFAULT_EXCLUDE_CURRENT = '';

    /**
     * Not a control: the logged-in visitor the public policy adds for the query.
     *
     * @since 1.0.0
     */
    public const CURRENT_USER_ID = 'current_user_id';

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
            self::ROLES => self::DEFAULT_ROLES,
            self::NUMBER => self::DEFAULT_NUMBER,
            self::ORDER_BY => self::DEFAULT_ORDER_BY,
            self::ORDER => self::DEFAULT_ORDER,
            self::EXCLUDE_CURRENT => self::DEFAULT_EXCLUDE_CURRENT,
        ];
    }
}
