<?php

namespace Elemacy\Loop\Access;

defined('ABSPATH') || exit;

use Elemacy\Loop\Contracts\ItemPresenterInterface;

/**
 * Saved authoring definition, independent of Elementor widget instances.
 *
 * @since 1.0.0
 */
final class PublishedLoopDefinition
{
    /**
     * ID of the document that holds the widget.
     *
     * @since 1.0.0
     *
     * @var int
     */
    private int $owner_id;
    /**
     * Elementor ID of the saved widget.
     *
     * @since 1.0.0
     *
     * @var string
     */
    private string $widget_id;
    /**
     * Presenter that renders the widget's items.
     *
     * @since 1.0.0
     *
     * @var ItemPresenterInterface
     */
    private ItemPresenterInterface $presenter;
    /**
     * Saved settings of the widget.
     *
     * @since 1.0.0
     *
     * @var array
     */
    private array $settings;
    /**
     * Revision hash of the owner document for this widget.
     *
     * @since 1.0.0
     *
     * @var string
     */
    private string $fingerprint;

    /**
     * Sets up the saved definition of one loop widget.
     *
     * @since 1.0.0
     *
     * @param int                    $owner_id Authoring document ID.
     * @param string                 $widget_id Saved widget identity.
     * @param ItemPresenterInterface $presenter What the saved widget renders its items with, already checked.
     * @param array                  $settings Saved authoring settings; source policy adds runtime context.
     * @param string                 $fingerprint Site-bound owner document revision.
     */
    public function __construct(int $owner_id, string $widget_id, ItemPresenterInterface $presenter, array $settings, string $fingerprint)
    {
        $this->owner_id = $owner_id;
        $this->widget_id = $widget_id;
        $this->presenter = $presenter;
        $this->settings = $settings;
        $this->fingerprint = $fingerprint;
    }

    /**
     * Returns the ID of the document that holds the widget.
     *
     * @since 1.0.0
     *
     * @return int
     */
    public function owner_id(): int
    {
        return $this->owner_id;
    }

    /**
     * Returns the saved widget's Elementor ID.
     *
     * @since 1.0.0
     *
     * @return string
     */
    public function widget_id(): string
    {
        return $this->widget_id;
    }

    /**
     * Returns the presenter that renders the widget's items.
     *
     * @since 1.0.0
     *
     * @return ItemPresenterInterface
     */
    public function presenter(): ItemPresenterInterface
    {
        return $this->presenter;
    }

    /**
     * Returns the widget's saved settings.
     *
     * @since 1.0.0
     *
     * @return array
     */
    public function settings(): array
    {
        return $this->settings;
    }

    /**
     * Returns the revision hash of the saved definition.
     *
     * @since 1.0.0
     *
     * @return string
     */
    public function fingerprint(): string
    {
        return $this->fingerprint;
    }

    /**
     * Returns the saved data source key, posts by default.
     *
     * @since 1.0.0
     *
     * @return string
     */
    public function source_key(): string
    {
        return $this->settings['data_source'] ?? 'posts';
    }
}
