<?php

namespace Elemacy\Modules\FormBuilder\Elementor;

use Elemacy\Modules\FormBuilder\Contracts\FormSourceInterface;
use Elemacy\Modules\FormBuilder\Definition\FormDefinition;
use Elemacy\Modules\FormBuilder\Exceptions\FormUnavailableException;
use Elementor\Plugin;

defined('ABSPATH') || exit;

/**
 * The Form widget's saved forms: the one elemacy-form element with the
 * requested ID in the owner's saved Elementor data, with Elementor's control
 * defaults applied (the editor does not store values equal to a default).
 *
 * @since 1.0.0
 */
final class ElementorFormSource implements FormSourceInterface
{
    /**
     * Elementor widget name of the Form widget.
     *
     * @since 1.0.0
     */
    public const WIDGET = 'elemacy-form';

    /**
     * Returns the Elementor form source's key.
     *
     * @since 1.0.0
     */
    public function key(): string
    {
        return ElementorFormDefinitions::SOURCE;
    }

    /**
     * Loads a Form widget from the post's Elementor data, or throws if unavailable.
     *
     * @since 1.0.0
     */
    public function resolve(int $owner, string $form_id): FormDefinition
    {
        if ('builder' !== get_post_meta($owner, '_elementor_edit_mode', true) || '' === $form_id || strlen($form_id) > 100) {
            throw FormUnavailableException::create();
        }

        $tree = json_decode((string) get_post_meta($owner, '_elementor_data', true), true);

        if (!is_array($tree)) {
            throw FormUnavailableException::create();
        }

        $found = null;
        $stack = [$tree];

        while ($stack) {
            foreach (array_pop($stack) as $element) {
                if (!is_array($element)) {
                    continue;
                }

                if (($element['id'] ?? null) === $form_id) {
                    // Two elements claiming one ID make the request ambiguous.
                    if (null !== $found) {
                        throw FormUnavailableException::create();
                    }

                    $found = $element;
                }

                if (!empty($element['elements']) && is_array($element['elements'])) {
                    $stack[] = $element['elements'];
                }
            }
        }

        if (($found['elType'] ?? '') !== 'widget' || ($found['widgetType'] ?? '') !== self::WIDGET || !is_array($found['settings'] ?? null)) {
            throw FormUnavailableException::create();
        }

        $instance = Plugin::$instance->elements_manager->create_element_instance($found);

        if (!$instance) {
            throw FormUnavailableException::create();
        }

        return ElementorFormDefinitions::from_settings($owner, $form_id, $instance->get_settings());
    }
}
