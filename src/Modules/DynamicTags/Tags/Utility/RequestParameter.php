<?php
namespace Elemacy\Modules\DynamicTags\Tags\Utility;

use Elemacy\Modules\DynamicTags\Support\VisitorText;
use Elemacy\Support\RequestQuery;
use Elementor\Controls_Manager;
use Elementor\Core\DynamicTags\Tag;
use Elementor\Modules\DynamicTags\Module;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Dynamic tag that shows a GET or POST parameter of the request.
 *
 * @since 1.0.0
 */
class RequestParameter extends Tag
{
    /**
     * Returns the Request Parameter tag's unique name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy-request-parameter';
    }

    /**
     * Returns the Request Parameter tag's title.
     *
     * @since 1.0.0
     */
    public function get_title()
    {
        return esc_html__('Request Parameter', 'elemacy');
    }

    /**
     * Returns the group the Request Parameter tag is listed under.
     *
     * @since 1.0.0
     */
    public function get_group()
    {
        return 'elemacy';
    }

    /**
     * Returns the control categories the Request Parameter tag can feed.
     *
     * @since 1.0.0
     */
    public function get_categories()
    {
        return [Module::TEXT_CATEGORY];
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
     * Registers the Request Parameter tag's type and name controls.
     *
     * @since 1.0.0
     */
    protected function register_controls()
    {
        $this->add_control(
            'type',
            [
                'label' => esc_html__('Type', 'elemacy'),
                'type' => Controls_Manager::SELECT,
                'options' => [
                    'get' => 'GET',
                    'post' => 'POST',
                ],
                'default' => 'get',
            ]
        );

        $this->add_control(
            'param',
            [
                'label' => esc_html__('Parameter Name', 'elemacy'),
                'type' => Controls_Manager::TEXT,
                'placeholder' => 'utm_source',
                'ai' => [
                    'active' => false,
                ],
            ]
        );
    }

    /**
     * Prints the chosen request parameter, sanitized and escaped.
     *
     * @since 1.0.0
     */
    public function render()
    {
        $param = $this->get_settings('param');

        if (empty($param)) {
            return;
        }

        // GET reads the page's URL parameters, also on a later page a loop
        // loaded through AJAX (RequestQuery).
        $source = 'post' === $this->get_settings('type') ? wp_unslash($_POST) : RequestQuery::params(); // phpcs:ignore WordPress.Security.NonceVerification.Missing

        if (!isset($source[$param]) || !is_string($source[$param])) {
            return;
        }

        echo VisitorText::without_shortcodes(esc_html(sanitize_text_field($source[$param]))); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped here; the helper only encodes square brackets.
    }
}
