<?php
namespace Elemacy\Modules\DynamicTags\Tags\Acf;

use Elementor\Controls_Manager;
use Elementor\Core\DynamicTags\Data_Tag;
use Elementor\Modules\DynamicTags\Module;
use Elemacy\Integrations\Acf\AcfFieldReader;

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

/**
 * Dynamic tag that supplies the images of an ACF gallery field.
 *
 * @since 1.0.0
 */
class AcfGallery extends Data_Tag
{
    use LoopLevelControl;

    /**
     * Returns the ACF Gallery tag's name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy-acf-gallery';
    }

    /**
     * Returns the ACF Gallery tag's title.
     *
     * @since 1.0.0
     */
    public function get_title()
    {
        return esc_html__('ACF Gallery Field', 'elemacy');
    }

    /**
     * Returns the value categories of the ACF Gallery tag.
     *
     * @since 1.0.0
     */
    public function get_categories()
    {
        return [Module::GALLERY_CATEGORY];
    }

    /**
     * Returns the panel group of the ACF Gallery tag.
     *
     * @since 1.0.0
     */
    public function get_group()
    {
        return 'elemacy';
    }

    /**
     * Returns the setting shown in the ACF Gallery tag's panel preview.
     *
     * @since 1.0.0
     */
    public function get_panel_template_setting_key()
    {
        return 'key';
    }

    /**
     * Returns the image IDs of the chosen ACF gallery field.
     *
     * @since 1.0.0
     */
    public function get_value(array $options = [])
    {
        $images = [];

        $value = $this->read_at_loop_level(fn() => (new AcfFieldReader())->get_field_value((string) $this->get_settings('key')));

        if (is_array($value) && !empty($value)) {
            foreach ($value as $image) {
                $id = $this->attachment_id($image);

                if ($id > 0) {
                    $images[] = ['id' => $id];
                }
            }
        }

        return $images;
    }

    /**
     * Returns the attachment ID of one gallery item, whichever return format
     * the field uses (image array, ID or URL), or 0 when there is none.
     *
     * @since 1.0.0
     *
     * @param mixed $image
     */
    private function attachment_id($image): int
    {
        if (is_array($image)) {
            return (int) ($image['ID'] ?? 0);
        }

        if (is_numeric($image)) {
            return (int) $image;
        }

        return is_string($image) ? (int) attachment_url_to_postid($image) : 0;
    }

    /**
     * Registers the ACF Gallery tag's field name and loop level controls.
     *
     * @since 1.0.0
     */
    protected function register_controls()
    {
        $this->add_control(
            'key',
            [
                'label' => esc_html__('Field Name (Meta Key)', 'elemacy'),
                'type' => Controls_Manager::TEXT,
                'placeholder' => esc_html__('Enter ACF field key/name (e.g. my_custom_field)', 'elemacy'),
                'ai' => [
                    'active' => false,
                ],
            ]
        );

        $this->register_loop_level_control();
    }

    /**
     * Returns the ACF field types listed for the ACF Gallery tag.
     *
     * @since 1.0.0
     */
    public function get_supported_fields()
    {
        return [
            'gallery',
        ];
    }
}
