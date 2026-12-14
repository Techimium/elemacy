<?php

namespace Elemacy\Loop\Contracts;

defined('ABSPATH') || exit;

use Elemacy\Loop\DTO\LoopResultDTO;
use Elemacy\Loop\LoopQuery;

/**
 * Optional source capability: resolve items from a whole LoopQuery, including
 * the loop frame the loop renders inside, instead of from settings alone. Core
 * calls query() when a source implements this and get_items() otherwise.
 *
 * @since 1.0.0
 */
interface ContextualLoopSourceInterface
{
    /**
     * Returns the items for a loop query, including its loop context.
     *
     * @since 1.0.0
     */
    public function query(LoopQuery $query): LoopResultDTO;
}
