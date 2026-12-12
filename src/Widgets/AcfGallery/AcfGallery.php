<?php

namespace Elemacy\Widgets\AcfGallery;

defined('ABSPATH') || exit;

use Elemacy\Integrations\Acf\AcfRepeaterResolver;
use Elementor\Controls_Manager;
use Elementor\Widget_Image_Gallery;

/**
 * Renders an Elementor image gallery populated from an ACF gallery field.
 *
 * @since 1.0.0
 */
class AcfGallery extends Widget_Image_Gallery
{
    /**
     * The saved setting that names the ACF gallery field.
     *
     * @since 1.0.0
     */
    private const FIELD_SETTING = 'gallery_field';

    /**
     * Returns the ACF Gallery widget's name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy-acf-gallery';
    }

    /**
     * Returns the ACF Gallery widget's title.
     *
     * @since 1.0.0
     */
    public function get_title()
    {
        return esc_html__('ACF Gallery', 'elemacy');
    }

    /**
     * Returns the ACF Gallery widget's icon class.
     *
     * @since 1.0.0
     */
    public function get_icon()
    {
        return 'eicon-gallery-grid';
    }

    /**
     * Returns the ACF Gallery widget's categories.
     *
     * @since 1.0.0
     */
    public function get_categories()
    {
        return ['elemacy'];
    }

    /**
     * Returns the ACF Gallery widget's search keywords.
     *
     * @since 1.0.0
     */
    public function get_keywords()
    {
        return ['image', 'photo', 'gallery', 'acf', 'dynamic'];
    }

    /**
     * Returns true, as the ACF Gallery widget's output depends on field values.
     *
     * @since 1.0.0
     */
    protected function is_dynamic_content(): bool
    {
        return true;
    }

    /**
     * Replaces the gallery's image picker with an ACF field name control.
     *
     * @since 1.0.0
     */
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

    /**
     * Returns the settings with the gallery images filled from the ACF field.
     *
     * @since 1.0.0
     */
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
     * @since 1.0.0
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

    /**
     * Returns the attachment ID from any ACF image format, or 0.
     *
     * @since 1.0.0
     */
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
