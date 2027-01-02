<?php

namespace Elemacy\Loop\Access;

defined('ABSPATH') || exit;

use Elemacy\Http\Exceptions\ValidationException;
use Elemacy\Loop\Rendering\ItemPresenterRegistry;
use JsonException;

/**
 * Reads the persisted authoring tree; never executes a source or an Elementor
 * widget. Builder placement and source-context policy remain separate checks.
 *
 * @since 1.0.0
 */
final class PublishedLoopDefinitionResolver
{
    /**
     * Error code for a loop definition that cannot be served.
     *
     * @since 1.0.0
     */
    public const UNAVAILABLE = PublicRenderPolicy::UNAVAILABLE;

    /**
     * Policy that decides whether the owner document is public.
     *
     * @since 1.0.0
     *
     * @var PublicRenderPolicy
     */
    private PublicRenderPolicy $policy;
    /**
     * Registry of item presenters by widget type.
     *
     * @since 1.0.0
     *
     * @var ItemPresenterRegistry
     */
    private ItemPresenterRegistry $presenters;

    /**
     * Sets up the resolver with the render policy and presenter registry.
     *
     * @since 1.0.0
     *
     * @param PublicRenderPolicy         $policy     Native document eligibility.
     * @param ItemPresenterRegistry|null $presenters Defaults to the shared instance.
     */
    public function __construct(PublicRenderPolicy $policy, ?ItemPresenterRegistry $presenters = null)
    {
        $this->policy = $policy;
        $this->presenters = $presenters ?? ItemPresenterRegistry::instance();
    }

    /**
     * Resolve a request against the current saved definition and revision.
     *
     * @since 1.0.0
     *
     * @param PublicLoopRequest $request Validated request shape.
     * @return PublishedLoopDefinition
     * @throws ValidationException If the definition is inaccessible or stale.
     */
    public function resolve(PublicLoopRequest $request): PublishedLoopDefinition
    {
        $definition = $this->find($request->owner_id(), $request->widget_id());
        if (!hash_equals($definition->fingerprint(), $request->fingerprint())) {
            throw PublicLoopRequest::refresh_required();
        }
        return $definition;
    }

    /**
     * Read server-owned settings for payload generation or request resolution.
     *
     * @since 1.0.0
     *
     * @param int    $owner_id Authoring document ID.
     * @param string $widget_id Exact saved widget ID.
     * @return PublishedLoopDefinition
     * @throws ValidationException On invalid authoring data or access.
     */
    public function find(int $owner_id, string $widget_id): PublishedLoopDefinition
    {
        $this->policy->assert_owner($owner_id);

        $raw = get_post_meta($owner_id, '_elementor_data', true);
        if (!is_string($raw) || '' === $raw) {
            throw self::unavailable();
        }
        try {
            $tree = json_decode($raw, true, 512, JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING);
        } catch (JsonException $error) {
            throw self::unavailable();
        }
        if (!is_array($tree)) {
            throw self::unavailable();
        }
        $element = $this->find_element($tree, $widget_id);
        if (
            'widget' !== ($element['elType'] ?? null) || !is_string($element['widgetType'] ?? null)
            || !isset($element['settings']) || !is_array($element['settings'])
        ) {
            throw self::unavailable();
        }
        $presenter = $this->presenters->for_widget($element['widgetType']);
        if (null === $presenter) {
            throw self::unavailable();
        }
        $settings = $element['settings'];
        if (array_key_exists('data_source', $settings) && (!is_string($settings['data_source']) || '' === $settings['data_source'])) {
            throw self::unavailable();
        }

        $presenter->assert_public($settings);

        $fingerprint = hash('sha256', get_current_blog_id() . ':' . $owner_id . ':' . $widget_id . ':' . $raw);
        return new PublishedLoopDefinition($owner_id, $widget_id, $presenter, $settings, $fingerprint);
    }

    /**
     * Require a unique identity across containers and widgets in the saved tree.
     *
     * @since 1.0.0
     *
     * @param array  $tree Saved Elementor elements.
     * @param string $widget_id Identity being resolved.
     * @return array
     * @throws ValidationException If an ID is absent or ambiguous.
     */
    private function find_element(array $tree, string $widget_id): array
    {
        $stack = [$tree];
        $found = null;
        while ($stack) {
            foreach (array_pop($stack) as $element) {
                if (!is_array($element)) {
                    continue;
                }
                if (($element['id'] ?? null) === $widget_id) {
                    if (null !== $found) {
                        throw self::unavailable();
                    }
                    $found = $element;
                }
                if (isset($element['elements']) && is_array($element['elements'])) {
                    $stack[] = $element['elements'];
                }
            }
        }
        if (null === $found) {
            throw self::unavailable();
        }
        return $found;
    }

    /**
     * Returns the error for a loop definition that cannot be served.
     *
     * @since 1.0.0
     *
     * @return ValidationException Client-safe unavailable-definition error.
     */
    private static function unavailable(): ValidationException
    {
        return PublicRenderPolicy::unavailable();
    }
}
