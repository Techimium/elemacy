<?php

/**
 * TemplateRenderer's workaround for Elementor < 4.3.0 dropping inline post CSS
 * on a block theme. Required last by run.php: it defines the Post CSS stub,
 * whose absence earlier checks depend on.
 */

require_once __DIR__ . '/css-file-stub.php';

use Elemacy\Elementor\Rendering\TemplateRenderer;

/** Fires Elementor's post-CSS enqueue action for a stub CSS file, as Elementor does after its own print. */
final class CssPrintingElementorFrontend
{
    /** @var array<int, array{status: string, css: string}> */
    public array $files = [];

    /** @var string Markup Elementor itself prints before the action (4.3+ behaviour). */
    public string $own_print = '';

    /** @var callable|null Runs inside the render, e.g. a nested prepare(). */
    public $inside;

    public function get_builder_content_for_display($id)
    {
        $file = new \Elementor\Core\Files\CSS\Post();
        $file->post_id = (int) $id;
        $file->meta = $this->files[$id];
        echo $this->own_print;
        do_action('elementor/css-file/post/enqueue', $file);

        if ($this->inside) {
            ($this->inside)();
        }

        return '<doc id="' . (int) $id . '">';
    }
}

function css_printing_renderer(string $status, string $css, string $own_print = ''): CssPrintingElementorFrontend
{
    $GLOBALS['__registered_styles'] = [];
    $frontend = new CssPrintingElementorFrontend();
    $frontend->files[601] = ['status' => $status, 'css' => $css];
    $frontend->own_print = $own_print;
    \Elementor\Plugin::$instance = new \Elementor\Plugin();
    \Elementor\Plugin::$instance->frontend = $frontend;
    TemplateRenderer::reset();

    return $frontend;
}

check('prepare() prints inline post CSS that Elementor dropped because elementor-frontend is not registered, exactly once, before the document', static function () {
    css_printing_renderer('inline', '.a{color:red}</style><b>');

    return (new TemplateRenderer())->prepare(601, 'theme-builder', 'header')
        === '<style id="elementor-post-601">.a{color:red}<\\/style><b></style><doc id="601">';
});

check('prepare() does not duplicate a style tag Elementor already printed (4.3+ behaviour)', static function () {
    css_printing_renderer('inline', '.a{}', '<style id="elementor-post-601">.a{}</style>');
    $fragment = (new TemplateRenderer())->prepare(601, 'theme-builder', 'header');

    return 1 === substr_count($fragment, '<style id="elementor-post-601">');
});

check('prepare() prints nothing extra when elementor-frontend is registered', static function () {
    css_printing_renderer('inline', '.a{}');
    $GLOBALS['__registered_styles'] = ['elementor-frontend'];

    return '<doc id="601">' === (new TemplateRenderer())->prepare(601, 'theme-builder', 'header');
});

check('prepare() prints nothing extra for a file-mode post CSS', static function () {
    css_printing_renderer('file', '.a{}');

    return '<doc id="601">' === (new TemplateRenderer())->prepare(601, 'theme-builder', 'header');
});

check('prepare() removes its listener afterwards, and a nested prepare() leaves the outer one in place', static function () {
    $frontend = css_printing_renderer('inline', '.a{}');
    $renderer = new TemplateRenderer();
    $hook = 'elementor/css-file/post/enqueue';
    $during_nested = null;
    $frontend->files[602] = ['status' => 'file', 'css' => ''];
    $frontend->inside = static function () use ($renderer, $frontend, &$during_nested, $hook) {
        $frontend->inside = null;
        $renderer->prepare(602, 'theme-builder', 'footer');
        $during_nested = has_action($hook);
    };
    $renderer->prepare(601, 'theme-builder', 'header');

    return true === $during_nested && false === has_action($hook);
});
