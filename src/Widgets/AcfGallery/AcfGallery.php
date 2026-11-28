<?php

namespace Elemacy\Widgets\AcfGallery;

defined('ABSPATH') || exit;

use Elemacy\Integrations\Acf\AcfRepeaterResolver;
use Elementor\Controls_Manager;
use Elementor\Widget_Image_Gallery;

/**
 * Renders an Elementor image gallery populated from an ACF gallery field.
 *
 * @internal
 */
class AcfGallery extends Widget_Image_Gallery
{
    /** The saved setting that names the ACF gallery field. */
    private const FIELD_SETTING = 'gallery_field';

    public function get_name()
    {
        return 'elemacy-acf-gallery';
    }

    public function get_title()
    {
        return esc_html__('ACF Gallery', 'elemacy');
    }

    public function get_icon()
    {
        return 'eicon-gallery-grid';
    }

    public function get_categories()
    {
        return ['elemacy'];
    }

    public function get_keywords()
    {
        return ['image', 'photo', 'gallery', 'acf', 'dynamic'];
    }

    protected function is_dynamic_content(): bool
    {
        return true;
    }

    protected function register_controls()
    {
        parent::register_controls();

        // The images come from an ACF field, so Elementor's own image picker
        // is replaced by the field's name, saved under this widget's own key.
        $this->remove_control('wp_gallery');

        $this->add_control(
            self::FIELD_SETTING,
            [
                'label'       => esc_html__('Gallery Field Name', 'elemacy'),
                'description' => esc_html__('Enter the name of the ACF gallery field that holds the images (e.g., gallery).', 'elemacy'),
                'label_block' => true,
                'type'        => Controls_Manager::TEXT,
                'default'     => 'gallery',
                'separator'   => 'after',
            ],
            [
                'position' => [
                    'type' => 'section',
                    'at'   => 'start',
                    'of'   => 'section_gallery',
                ],
            ]
        );
    }

    public function get_settings_for_display($setting_key = null)
    {
        $settings = parent::get_settings_for_display();

        $settings['wp_gallery'] = $this->build_gallery_items($settings);

        return null !== $setting_key ? ($settings[$setting_key] ?? null) : $settings;
    }

    /**
     * Normalise ACF Gallery output (object / array / id return formats) into
     * the shape Widget_Image_Gallery::render expects: an array of items each
     * containing at least an `id` key (wp_list_pluck is used downstream).
     *
     * @return array<int, array{id: int}>
     */
    private function build_gallery_items(array $settings): array
    {
        $field_name = (string) ($settings[self::FIELD_SETTING] ?? '');

        if ('' === $field_name) {
            return [];
        }

        $rows  = AcfRepeaterResolver::resolve($field_name);
        $items = [];

        foreach ($rows as $row) {
            $id = $this->extract_attachment_id($row);

            if ($id > 0) {
                $items[] = ['id' => $id];
            }
        }

        return $items;
    }

    private function extract_attachment_id($row): int
    {
        if (is_array($row) && isset($row['ID'])) {
            return (int) $row['ID'];
        }

        if (is_array($row) && isset($row['id'])) {
            return (int) $row['id'];
        }

        if (is_object($row) && isset($row->ID)) {
            return (int) $row->ID;
        }

        if (is_numeric($row)) {
            return (int) $row;
        }

        return 0;
    }
}
