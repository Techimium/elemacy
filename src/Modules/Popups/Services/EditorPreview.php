<?php

namespace Elemacy\Modules\Popups\Services;

defined('ABSPATH') || exit;

use Elemacy\Modules\Popups\Support\PopupTypes;
use Elemacy\Support\Utils;
use Elemacy\TemplateLibrary\Constants\MetaKeys;
use Elemacy\TemplateLibrary\LibraryPostType;
use Elemacy\TemplateLibrary\TypeRegistry;

/**
 * Renders the popup "chrome" (overlay + framed box + position + a real close
 * button) inside the Elementor editor preview, so authors see the popup as it
 * appears on the site — like Elementor Pro's popup editor.
 *
 * @since 1.0.0
 */
class EditorPreview
{
    /**
     * Hooks the popup preview styles and script into the Elementor preview.
     *
     * @since 1.0.0
     */
    public function register_hooks(): void
    {
        add_action('elementor/preview/enqueue_styles', [$this, 'enqueue']);
        add_action('elementor/preview/enqueue_scripts', [$this, 'enqueue_script']);
    }

    /**
     * Adds inline styles that frame a popup in the Elementor preview.
     *
     * @since 1.0.0
     */
    public function enqueue(): void
    {
        if (!$this->is_popup_preview()) {
            return;
        }

        $css = $this->build_css((int) get_queried_object_id());

        wp_register_style('elemacy-popup-preview', false, [], ELEMACY_VERSION);
        wp_enqueue_style('elemacy-popup-preview');
        wp_add_inline_style('elemacy-popup-preview', $css);
    }

    /**
     * Enqueues the popup preview script when a popup is being previewed.
     *
     * @since 1.0.0
     */
    public function enqueue_script(): void
    {
        if (!$this->is_popup_preview()) {
            return;
        }

        $rel  = 'src/Modules/Popups/assets/js/preview.js';
        $file = Utils::get_plugin_path($rel);
        $ver  = is_readable($file) && filemtime($file) ? (string) filemtime($file) : ELEMACY_VERSION;

        wp_enqueue_script(
            'elemacy-popup-preview',
            Utils::get_plugin_url($rel),
            ['jquery'],
            $ver,
            true
        );
    }

    /**
     * Checks whether the previewed post is a popup library item.
     *
     * @since 1.0.0
     */
    protected function is_popup_preview(): bool
    {
        $id = (int) get_queried_object_id();

        if ($id <= 0 || LibraryPostType::POST_TYPE !== get_post_type($id)) {
            return false;
        }

        $type = (string) get_post_meta($id, MetaKeys::TEMPLATE_TYPE, true);

        return in_array($type, TypeRegistry::instance()->names_in_group('popup'), true);
    }

    /**
     * Builds the preview CSS for the popup's type.
     *
     * @since 1.0.0
     */
    protected function build_css(int $id): string
    {
        $type = get_post_meta($id, MetaKeys::TEMPLATE_TYPE, true);
        $type = $type ? $type : PopupTypes::POPUP;
        $wrap = '.elementor-' . $id;

        $css = PopupTypes::TOPBAR === $type
            ? $this->topbar_css($wrap)
            : $this->frame_css($wrap);

        // Only the modal popup has a backdrop.
        if (PopupTypes::POPUP === $type) {
            $css .= $this->overlay_css();
        }

        return $css
            . $this->empty_document_state_css()
            . $this->close_base_css();
    }

    /**
     * Keep Elementor's document-level creation prompt limited to an empty
     * popup.
     *
     * @since 1.0.0
     */
    protected function empty_document_state_css(): string
    {
        return '[data-elementor-type="elemacy_popup"] '
            . '.elementor-section-wrap:not(:empty) + #elementor-add-new-section{display:none;}';
    }

    /**
     * Centered/positioned box (popup + floating). Alignment comes from the
     * Position control via the --elemacy-align / --elemacy-justify variables,
     * and the frame's padding from the Screen Gap control's --elemacy-gap.
     *
     * @since 1.0.0
     */
    protected function frame_css(string $wrap): string
    {
        $css  = 'body{margin:0;min-height:100vh;box-sizing:border-box;display:flex;padding:var(--elemacy-gap,30px);'
            . 'align-items:var(--elemacy-align,center);justify-content:var(--elemacy-justify,center);}';
        $css .= $wrap . '{position:relative;z-index:1;max-width:100%;}';

        return $css;
    }

    /**
     * Returns the preview CSS for a top or bottom bar.
     *
     * @since 1.0.0
     */
    protected function topbar_css(string $wrap): string
    {
        $css  = 'body{margin:0;}';
        $css .= $wrap . '{position:relative;z-index:1;}';

        return $css;
    }

    /**
     * Overlay backdrop — always shown for a popup; colour/opacity come from the
     * overlay controls' CSS variables, so appearance updates live.
     *
     * @since 1.0.0
     */
    protected function overlay_css(): string
    {
        return 'body::before{content:"";position:fixed;inset:0;z-index:0;pointer-events:none;'
            . 'display:block;background:transparent;'
            . '-webkit-backdrop-filter:blur(var(--elemacy-ov-blur,0px));'
            . 'backdrop-filter:blur(var(--elemacy-ov-blur,0px));}'
            . 'body::after{content:"";position:fixed;inset:0;z-index:0;pointer-events:none;display:block;'
            . 'background:var(--elemacy-ov-color,#000000);'
            . 'opacity:var(--elemacy-ov-opacity,0.6);}';
    }

    /**
     * Structural styles for the injected close button. Visibility comes from the
     * Close Button toggle (display) and all look/size from the Close Button
     * style controls, so everything previews live. The button stays hidden until
     * the popup has content, whatever the toggle says.
     *
     * @since 1.0.0
     */
    protected function close_base_css(): string
    {
        return '.elemacy-popup__close{position:absolute;display:none;z-index:2;align-items:center;'
            . 'justify-content:center;box-sizing:border-box;padding:0;margin:0;line-height:1;cursor:pointer;}'
            . '[data-elementor-type="elemacy_popup"]:has(.elementor-section-wrap:empty) .elemacy-popup__close{display:none;}';
    }
}
