<?php

namespace Elemacy\Core\Constants;

defined('ABSPATH') || exit;

/**
 * Holds the date formats and interval steps shared across the plugin.
 *
 * @since 1.0.0
 */
class DateTimeFormats
{
    /**
     * Date format used for database dates.
     *
     * @since 1.0.0
     */
    public const DB_DATE = 'Y-m-d';

    /**
     * Format of a year and month used for database values.
     *
     * @since 1.0.0
     */
    public const DB_MONTH_OF_YEAR = 'Y-m';

    /**
     * Date and time format used for database values.
     *
     * @since 1.0.0
     */
    public const DB_DATETIME = 'Y-m-d H:i:s';

    /**
     * Readable date format with month, day and year.
     *
     * @since 1.0.0
     */
    public const HUMAN_READABLE_DATE = 'M j, Y';

    /**
     * Readable date format with month and day only.
     *
     * @since 1.0.0
     */
    public const HUMAN_READABLE_DAY_OF_MONTH = 'M j';

    /**
     * Readable date format with month and year only.
     *
     * @since 1.0.0
     */
    public const HUMAN_READABLE_MONTH_OF_YEAR = 'M Y';

    /**
     * Date interval of one day.
     *
     * @since 1.0.0
     */
    public const PER_DAY_STEP = 'P1D';

    /**
     * Date interval of three days.
     *
     * @since 1.0.0
     */
    public const THREE_DAY_STEP = 'P3D';

    /**
     * Date interval of one month.
     *
     * @since 1.0.0
     */
    public const PER_MONTH_STEP = 'P1M';

    /**
     * Date interval of three months.
     *
     * @since 1.0.0
     */
    public const THREE_MONTH_STEP = 'P3M';

    /**
     * Date interval of one week.
     *
     * @since 1.0.0
     */
    public const PER_WEEK_STEP = 'P7D';

    /**
     * Date interval of three weeks.
     *
     * @since 1.0.0
     */
    public const THREE_WEEK_STEP = 'P21D';

    /**
     * Date format that gives the first day of a date's month.
     *
     * @since 1.0.0
     */
    public const FIRST_DAY_OF_CURRENT_MONTH = 'Y-m-01';

    /**
     * Date format that gives the last day of a date's month.
     *
     * @since 1.0.0
     */
    public const LAST_DAY_OF_CURRENT_MONTH = 'Y-m-t';
}
