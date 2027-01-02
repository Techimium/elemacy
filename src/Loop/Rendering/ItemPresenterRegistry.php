<?php

namespace Elemacy\Loop\Rendering;

defined('ABSPATH') || exit;

use Elemacy\Core\Container;
use Elemacy\Loop\Contracts\ItemPresenterInterface;

/**
 * Which presenter renders the items of each widget type the pagination
 * endpoint may serve. A widget type with no entry is refused, so registering
 * one is what opens a widget to the endpoint.
 *
 * @since 1.0.0
 */
final class ItemPresenterRegistry
{
    /**
     * Shared registry instance.
     *
     * @since 1.0.0
     *
     * @var self|null
     */
    private static ?self $instance = null;

    /**
     * Presenter class names, keyed by widget type.
     *
     * @since 1.0.0
     *
     * @var array<string, class-string<ItemPresenterInterface>>
     */
    private array $presenters = [];

    /**
     * Returns the shared registry instance.
     *
     * @since 1.0.0
     */
    public static function instance(): self
    {
        if (null === self::$instance) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * Sets the presenter class that renders a widget type's items.
     *
     * @since 1.0.0
     *
     * @param string $widget_type Elementor widget name.
     * @param string $presenter   An ItemPresenterInterface class, built from the container on first use.
     * @return void
     */
    public function register(string $widget_type, string $presenter): void
    {
        $this->presenters[$widget_type] = $presenter;
    }

    /**
     * Returns the presenter for a widget type, or null if none is registered.
     *
     * @since 1.0.0
     */
    public function for_widget(string $widget_type): ?ItemPresenterInterface
    {
        if (!isset($this->presenters[$widget_type])) {
            return null;
        }

        $presenter = Container::instance()->singleton($this->presenters[$widget_type]);

        return $presenter instanceof ItemPresenterInterface ? $presenter : null;
    }
}
