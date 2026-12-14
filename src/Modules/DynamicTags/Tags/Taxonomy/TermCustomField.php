<?php
namespace Elemacy\Modules\DynamicTags\Tags\Taxonomy;

use Elemacy\Integrations\Acf\AcfFieldReader;
use Elemacy\Modules\DynamicTags\Services\Taxonomy;
use Elementor\Controls_Manager;
use Elementor\Core\DynamicTags\Tag;
use Elementor\Modules\DynamicTags\Module;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Reads an ACF term-meta field (or plain term meta, when ACF is inactive — see
 * AcfFieldReader::get_field_value()'s fallback) for the current term.
 *
 * @since 1.0.0
 */
class TermCustomField extends Tag
{
    /**
     * Returns the Term Custom Field tag's unique name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy-term-custom-field';
    }

    /**
     * Returns the Term Custom Field tag's title.
     *
     * @since 1.0.0
     */
    public function get_title()
    {
        return esc_html__('Term Custom Field', 'elemacy');
    }

    /**
     * Returns the group the Term Custom Field tag is listed under.
     *
     * @since 1.0.0
     */
    public function get_group()
    {
        return 'elemacy';
    }

    /**
     * Returns the control categories the Term Custom Field tag can feed.
     *
     * @since 1.0.0
     */
    public function get_categories()
    {
        return [
            Module::TEXT_CATEGORY,
            Module::URL_CATEGORY,
            Module::POST_META_CATEGORY,
            Module::COLOR_CATEGORY,
            Module::DATETIME_CATEGORY,
            Module::MEDIA_CATEGORY,
        ];
    }

    /**
     * Returns the setting whose value the editor shows next to the tag title.
     *
     * @since 1.0.0
     */
    public function get_panel_template_setting_key()
    {
        return 'key';
    }

    /**
     * Tells the editor that the tag needs its settings filled in.
     *
     * @since 1.0.0
     */
    public function is_settings_required()
    {
        return true;
    }

    /**
     * Registers the Term Custom Field tag's meta key control.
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
    }

    /**
     * Prints the chosen ACF or meta field of the current term, if it is a scalar.
     *
     * @since 1.0.0
     */
    public function render()
    {
        $key = $this->get_settings('key');

        if (empty($key)) {
            return;
        }

        $term = Taxonomy::get_current_term();

        if (!$term) {
            return;
        }

        $value = (new AcfFieldReader())->get_field_value((string) $key, 'term_' . $term->term_id);

        if (!is_scalar($value) || '' === (string) $value) {
            return;
        }

        echo wp_kses_post((string) $value);
    }
}
