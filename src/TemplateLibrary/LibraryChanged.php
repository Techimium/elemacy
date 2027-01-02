<?php

namespace Elemacy\TemplateLibrary;

defined('ABSPATH') || exit;

/**
 * Typed notification payload for a completed library write — not an event-bus
 * framework, just a plain value fired once, via {@see
 * \Elemacy\Core\Hooks::LIBRARY_CHANGED_ACTION}, after a create, update,
 * duplicate or delete is fully complete and its authoritative metadata is in
 * place.
 *
 * @since 1.0.0
 */
final class LibraryChanged
{
    /**
     * Action value for a newly created item.
     *
     * @since 1.0.0
     */
    public const CREATED = 'created';
    /**
     * Action value for an updated item.
     *
     * @since 1.0.0
     */
    public const UPDATED = 'updated';
    /**
     * Action value for an item created as a copy.
     *
     * @since 1.0.0
     */
    public const DUPLICATED = 'duplicated';
    /**
     * Action value for a deleted item.
     *
     * @since 1.0.0
     */
    public const DELETED = 'deleted';

    /**
     * Post ID of the changed item.
     *
     * @since 1.0.0
     *
     * @var int
     */
    public int $id;
    /**
     * Library group of the changed item.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public string $group;
    /**
     * Library type of the changed item.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public string $type;

    /**
     * What happened to the item, one of the action constants.
     *
     * @since 1.0.0
     *
     * @var self::CREATED|self::UPDATED|self::DUPLICATED|self::DELETED
     */
    public string $action;

    /**
     * Stores which item changed and how.
     *
     * @since 1.0.0
     */
    public function __construct(int $id, string $group, string $type, string $action)
    {
        $this->id     = $id;
        $this->group  = $group;
        $this->type   = $type;
        $this->action = $action;
    }
}
