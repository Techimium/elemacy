<?php

namespace Elemacy\Integrations\Acf;

defined('ABSPATH') || exit;

use Elemacy\Integrations\Acf\Contracts\FieldReaderInterface;

/**
 * The real ACF-backed field reader — moved from the former static Dynamic Tags
 * ACF service, converted to an instance so callers (loop items, chiefly) can
 * receive it through their own constructor instead of a static import.
 *
 * @since 1.0.0
 */
class AcfFieldReader implements FieldReaderInterface
{
    /**
     * Returns a field's value formatted by type, falling back to post meta.
     *
     * @since 1.0.0
     */
    public function get_field_value(string $key, $post_id = false)
    {
        if (function_exists('get_field')) {
            $field = $this->read_field($key, $post_id);

            if ($field && isset($field['type'])) {
                $value = $field['value'];

                switch ($field['type']) {
                    case 'radio':
                    case 'select':
                    case 'checkbox':
                        $value = $this->get_choice_value($field);
                        break;

                    case 'google_map':
                        $value = is_array($value) ? (string) ($value['address'] ?? '') : '';
                        break;
                    case 'true_false':
                        $value = (string) $value;
                        break;
                    case 'color_picker':
                        $value = $this->get_color_value($field);
                        break;
                    case 'date_time_picker':
                        $value = $this->get_date_time_value($field);
                        break;
                    case 'image':
                        $value = $this->get_image_value($field);
                        break;
                    case 'link':
                        $value = $this->get_url_value($field);
                        break;
                    case 'relationship':
                        break;
                }
            } else {
                $value = get_field($key, $post_id);
            }
        } elseif (is_string($post_id) && 0 === strpos($post_id, 'term_')) {
            // Without ACF, "term_5" means nothing to the post meta functions.
            $value = get_term_meta((int) substr($post_id, 5), $key, true);
        } else {
            // Fallback if ACF not installed.
            $value = get_post_meta($post_id ? $post_id : get_the_ID(), $key, true);
        }

        return $value;
    }

    /**
     * Returns the address a field points to (email, file, image, link, post or
     * term), or an empty string. Other field types are returned as written.
     *
     * @since 1.0.0
     *
     * @param string           $key
     * @param int|string|false $post_id
     */
    public function get_url(string $key, $post_id = false): string
    {
        $field = function_exists('get_field') ? $this->read_field($key, $post_id) : null;

        $value = !empty($field['type'])
            ? $this->get_url_value($field)
            : $this->get_field_value($key, $post_id);

        return is_string($value) ? $value : '';
    }

    /**
     * Returns the field, looked up in the current repeater row first.
     *
     * Its value is formatted by ACF, except where ACF's formatting loses what a
     * tag needs: an oEmbed field becomes markup, fetched from the provider, and
     * a date is translated into a form PHP cannot read back.
     *
     * @since 1.0.0
     *
     * @param string           $key
     * @param int|string|false $post_id
     * @return array|false
     */
    private function read_field(string $key, $post_id)
    {
        $field = get_sub_field_object($key, false);
        $in_row = !empty($field);

        if (!$in_row) {
            $field = get_field_object($key, $post_id, false);

            // ACF finds a field by name only through the reference a save
            // writes, so on a post that never saved it, look the name up in
            // the field groups shown for that post: ACF then applies the
            // field's default value, as it does for a field key.
            if (empty($field)) {
                $field_key = $this->field_key_for($key, $post_id);

                if ('' !== $field_key) {
                    $key = $field_key;
                    $field = get_field_object($key, $post_id, false);
                }
            }
        }

        if (empty($field['type']) || in_array($field['type'], ['oembed', 'date_time_picker'], true)) {
            return $field;
        }

        return $in_row ? get_sub_field_object($key) : get_field_object($key, $post_id);
    }

    /**
     * Returns the key of the field named $name in the field groups that apply
     * to the object, or an empty string.
     *
     * @since 1.0.0
     *
     * @param string           $name
     * @param int|string|false $post_id
     */
    private function field_key_for(string $name, $post_id): string
    {
        if (!function_exists('acf_get_field_groups') || !function_exists('acf_get_fields') || !function_exists('acf_get_valid_post_id')) {
            return '';
        }

        $object_id = acf_get_valid_post_id($post_id);

        if (!$object_id) {
            return '';
        }

        foreach (acf_get_field_groups(['post_id' => $object_id]) as $group) {
            foreach ((array) acf_get_fields($group) as $field) {
                if (($field['name'] ?? '') === $name && !empty($field['key'])) {
                    return (string) $field['key'];
                }
            }
        }

        return '';
    }

    /**
     * Returns the labels of the chosen options, joined with commas.
     *
     * @since 1.0.0
     *
     * @param array $field The ACF field with its formatted value.
     */
    private function get_choice_value(array $field): string
    {
        $value = $field['value'] ?? null;

        if (null === $value || false === $value || '' === $value) {
            return '';
        }

        // The "both" return format gives a value and label pair for each choice.
        $items = is_array($value) && !isset($value['label']) ? $value : [$value];
        $labels = array_map(static function ($item) use ($field) {
            return is_array($item) ? ($item['label'] ?? '') : ($field['choices'][$item] ?? $item);
        }, $items);

        return implode(', ', $labels);
    }

    /**
     * Returns the color as written in CSS.
     *
     * @since 1.0.0
     *
     * @param array $field The ACF field with its formatted value.
     */
    private function get_color_value(array $field): string
    {
        $value = $field['value'] ?? '';

        if (!is_array($value)) {
            return (string) $value;
        }

        return isset($value['red'], $value['green'], $value['blue'], $value['alpha'])
            ? sprintf('rgba(%d,%d,%d,%s)', $value['red'], $value['green'], $value['blue'], (float) $value['alpha'])
            : '';
    }

    /**
     * Returns the image field's value according to its return format.
     *
     * @since 1.0.0
     */
    protected function get_image_value($field)
    {
        $value = '';

        // An empty field stays empty, so the tag's fallback image applies.
        if ($field && is_array($field) && !empty($field['value'])) {
            $field['return_format'] = isset($field['save_format']) ? $field['save_format'] : $field['return_format'];
            switch ($field['return_format']) {
                case 'object':
                case 'array':
                    $value = $field['value'];
                    break;
                case 'url':
                    $value = [
                        'id' => 0,
                        'url' => $field['value'],
                    ];
                    break;
                case 'id':
                    $src = wp_get_attachment_image_src($field['value'], $field['preview_size']);
                    if ($src) {
                        $value = [
                            'id' => $field['value'],
                            'url' => $src[0],
                        ];
                    }
                    break;
            }
        }

        return $value;
    }

    /**
     * Returns the saved date in the field's display format, in the site language.
     *
     * @since 1.0.0
     *
     * @param array $field The ACF field with its value as saved.
     */
    protected function get_date_time_value($field)
    {
        $saved = $field['value'] ?? '';
        $timestamp = is_string($saved) && '' !== $saved ? strtotime($saved) : false;

        return false === $timestamp
            ? ''
            : date_i18n($field['display_format'] ?? 'Y-m-d H:i:s', $timestamp);
    }

    /**
     * Returns a link URL built from the field according to its type.
     *
     * @since 1.0.0
     *
     * @param array $field The ACF field with its formatted value.
     * @return mixed The URL, or the value as written for other field types.
     */
    protected function get_url_value($field)
    {
        $value = $field['value'] ?? null;

        // A field that allows several choices links to the first.
        if (is_array($value) && isset($value[0])) {
            $value = $value[0];
        }

        if (empty($value)) {
            return '';
        }

        switch ($field['type']) {
            case 'email':
                return 'mailto:' . $value;

            case 'link':
                return is_array($value) ? (string) ($value['url'] ?? '') : $value;

            case 'google_map':
                return is_array($value) ? (string) ($value['address'] ?? '') : '';

            case 'image':
            case 'file':
                if (is_array($value)) {
                    return (string) ($value['url'] ?? '');
                }

                return is_numeric($value) ? (string) wp_get_attachment_url((int) $value) : $value;

            case 'page_link':
            case 'post_object':
            case 'relationship':
                // A page link is already an address; the others are posts.
                return is_string($value) && !is_numeric($value) ? $value : (string) get_permalink($value);

            case 'taxonomy':
                $link = get_term_link(is_numeric($value) ? (int) $value : $value, $field['taxonomy']);

                return is_wp_error($link) ? '' : $link;
        }

        return $value;
    }
}
