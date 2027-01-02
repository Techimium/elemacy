<?php

/**
 * The ACF, image, Site Logo and date dynamic tags. run.php runs this in its own process, so
 * the ACF functions stubbed here never change what other checks see. Prints one
 * JSON object of check name => passed.
 */

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/dynamic-tag-stubs.php';

eval('namespace Elementor\Core\DynamicTags; class Data_Tag extends Tag {}');

define('ELEMACY_URL', 'https://example.test/wp-content/plugins/elemacy/');

$GLOBALS['__acf_field'] = null;
$GLOBALS['__acf_raw'] = null;
$GLOBALS['__acf_sub_field'] = false;
$GLOBALS['__acf_formatted'] = 0;
$GLOBALS['__custom_logo'] = false;

/** As ACF does: formatting is what turns the stored value into the template value. */
function acf_stub_object($field, $format)
{
    if (!$field) {
        return false;
    }
    if ($format) {
        $GLOBALS['__acf_formatted']++;
    } else {
        $field['value'] = $GLOBALS['__acf_raw'];
    }

    return $field;
}

function get_field($key, $post_id = false, $format = true)
{
    return $format ? ($GLOBALS['__acf_field']['value'] ?? null) : $GLOBALS['__acf_raw'];
}

function get_field_object($key, $post_id = false, $format = true)
{
    return acf_stub_object($GLOBALS['__acf_field'], $format);
}

function get_sub_field_object($key, $format = true)
{
    return acf_stub_object($GLOBALS['__acf_sub_field'], $format);
}

/** Core translates month names; German here. */
function date_i18n($format, $timestamp)
{
    return str_replace('December', 'Dezember', gmdate($format, $timestamp));
}

function get_post_thumbnail_id()
{
    return 404;
}

function get_post()
{
    return new \stdClass();
}

function attachment_url_to_postid($url)
{
    return 'https://example.test/uploads/two.jpg' === $url ? 12 : 0;
}

function get_theme_mod($name, $default = false)
{
    return $GLOBALS['__custom_logo'];
}

function wp_get_attachment_url($id)
{
    return 'https://example.test/uploads/file-' . (int) $id;
}

/** Core returns false for an attachment that does not exist. */
function wp_get_attachment_image_src($id, $size = 'thumbnail')
{
    return 404 === (int) $id || !(int) $id ? false : ['https://example.test/uploads/image-' . (int) $id];
}

function get_permalink($post)
{
    return 'https://example.test/?p=' . (int) (is_object($post) ? $post->ID : $post);
}

class WP_Error
{
}

function is_wp_error($thing)
{
    return $thing instanceof WP_Error;
}

/** Core reads a string as a slug and an integer as a term ID. */
function get_term_link($term, $taxonomy = '')
{
    if (is_object($term)) {
        return 'https://example.test/term/' . $term->term_id;
    }

    return is_int($term) && 404 !== $term ? 'https://example.test/term/' . $term : new WP_Error();
}

function wp_date($format)
{
    return 'site:' . $format;
}

eval('namespace Elementor; class Controls_Manager { const SELECT = "select"; const TEXT = "text"; }');

$gallery = static function (array $value): array {
    $GLOBALS['__acf_field'] = ['type' => 'gallery', 'value' => $value];

    return (new \Elemacy\Modules\DynamicTags\Tags\Acf\AcfGallery(['settings' => ['key' => 'photos']]))->get_value();
};

$address = static function ($value) {
    $GLOBALS['__acf_field'] = ['type' => 'google_map', 'value' => $value];

    return (new \Elemacy\Integrations\Acf\AcfFieldReader())->get_field_value('place', 7);
};

$results = [
    'ACF Gallery tag reads a field that returns image arrays' => [['id' => 11]] === $gallery([['ID' => 11]]),
    'ACF Gallery tag reads a field that returns image IDs' => [['id' => 11], ['id' => 12]] === $gallery([11, '12']),
    'ACF Gallery tag reads a field that returns image URLs and drops unknown ones' => [['id' => 12]] === $gallery(['https://example.test/uploads/two.jpg', 'https://elsewhere.test/x.jpg']),
    'ACF Google Map value is the address of the post that was read' => 'Dhaka' === $address(['address' => 'Dhaka']),
    'ACF Google Map value is empty when the field has no place' => '' === $address(null),
];

$url = static function (string $type, $value, string $format = 'array') {
    $GLOBALS['__acf_field'] = ['type' => $type, 'value' => $value, 'return_format' => $format, 'taxonomy' => 'category'];

    return (new \Elemacy\Modules\DynamicTags\Tags\Acf\AcfUrl(['settings' => ['key' => 'link']]))->get_value();
};
$post = (object) ['ID' => 5];
$term = (object) ['term_id' => 8];
$file = 'https://example.test/uploads/a.pdf';

$results += [
    'ACF URL tag keeps a text or URL field as written' => $file === $url('url', $file) && $file === $url('page_link', $file),
    'ACF URL tag turns an email field into a mailto link' => 'mailto:a@example.test' === $url('email', 'a@example.test'),
    'ACF URL tag reads a file field in every return format' => $file === $url('file', ['url' => $file])
        && $file === $url('file', $file, 'url') && 'https://example.test/uploads/file-9' === $url('file', 9, 'id'),
    'ACF URL tag links the first of the chosen posts' => 'https://example.test/?p=5' === $url('post_object', $post)
        && 'https://example.test/?p=6' === $url('post_object', 6) && 'https://example.test/?p=5' === $url('relationship', [$post, 7]),
    'ACF URL tag links a term by ID or object, and nothing for a missing one' => 'https://example.test/term/8' === $url('taxonomy', $term)
        && 'https://example.test/term/3' === $url('taxonomy', '3') && '' === $url('taxonomy', 404),
    'ACF URL tag reads a link field that returns an array' => $file === $url('link', ['url' => $file, 'title' => 'A']),
    'ACF URL tag is empty for an empty field' => '' === $url('post_object', null) && '' === $url('email', ''),
];

$oembed = (static function () {
    $GLOBALS['__acf_field'] = ['type' => 'oembed', 'value' => '<iframe></iframe>'];
    $GLOBALS['__acf_raw'] = 'https://video.example.test/1';

    return (new \Elemacy\Integrations\Acf\AcfFieldReader())->get_field_value('video', 7);
})();
$results['ACF oEmbed value is the address of the post that was read, on any page'] = 'https://video.example.test/1' === $oembed;
$GLOBALS['__acf_formatted'] = 0;
$results['ACF URL tag gives the address of an oEmbed field'] = 'https://video.example.test/1' === $url('oembed', '<iframe></iframe>');
$results['ACF oEmbed fields are read without fetching the embed'] = 0 === $GLOBALS['__acf_formatted'];

$GLOBALS['__acf_sub_field'] = ['type' => 'oembed', 'value' => '<iframe></iframe>'];
$results['ACF oEmbed value inside a repeater row is the address'] = 'https://video.example.test/1'
    === (new \Elemacy\Integrations\Acf\AcfFieldReader())->get_field_value('video', 7);
$GLOBALS['__acf_sub_field'] = false;
$GLOBALS['__acf_raw'] = null;

$read = static function (array $field) {
    $GLOBALS['__acf_field'] = $field;

    return (new \Elemacy\Integrations\Acf\AcfFieldReader())->get_field_value('choice', 7);
};
$choice = static function (string $type, $value) use ($read) {
    return $read(['type' => $type, 'value' => $value, 'choices' => ['r' => 'Red', 'b' => 'Blue', 0 => 'None']]);
};
$pair = static fn(string $value, string $label): array => ['value' => $value, 'label' => $label];
$choices_case = static function (callable $case): bool {
    try {
        return $case();
    } catch (\Throwable $e) {
        return false;
    }
};
$results['ACF choice fields print the label of a value'] = $choices_case(static fn() => 'Red' === $choice('radio', 'r')
    && 'Red, Blue' === $choice('checkbox', ['r', 'b']) && 'Blue' === $choice('select', 'b') && 'None' === $choice('radio', '0'));
$results['ACF choice fields that return value and label print the label'] = $choices_case(static fn() => 'Red' === $choice('radio', $pair('r', 'Red'))
    && 'Red' === $choice('select', $pair('r', 'Red'))
    && 'Red, Blue' === $choice('checkbox', [$pair('r', 'Red'), $pair('b', 'Blue')]));
$results['ACF choice fields print nothing when nothing is chosen'] = $choices_case(static fn() => '' === $choice('radio', null)
    && '' === $choice('select', false) && '' === $choice('checkbox', []));

$results['ACF Color field that returns an array prints an rgba color'] = $choices_case(static fn() => 'rgba(1,2,3,0.5)'
    === $read(['type' => 'color_picker', 'value' => ['red' => 1, 'green' => 2, 'blue' => 3, 'alpha' => 0.5]])
    && '#fff' === $read(['type' => 'color_picker', 'value' => '#fff'])
    && '' === $read(['type' => 'color_picker', 'value' => []]));

$date = static function ($raw) use ($read) {
    $GLOBALS['__acf_raw'] = $raw;

    return $read(['type' => 'date_time_picker', 'value' => '12 Dezember 2026', 'return_format' => 'j F Y', 'display_format' => 'd F Y H:i']);
};
$results['ACF Date Time field is shown in its display format in the site language'] = '12 Dezember 2026 18:30' === $date('2026-12-12 18:30:00');
$results['ACF Date Time field is empty when no date is saved'] = '' === $date('') && '' === $date(null) && '' === $date(false);
$GLOBALS['__acf_raw'] = null;

$image = static function (string $format) {
    $GLOBALS['__acf_field'] = ['type' => 'image', 'value' => false, 'return_format' => $format, 'preview_size' => 'full'];
    $tag = new \Elemacy\Modules\DynamicTags\Tags\Acf\AcfImage(['settings' => ['key' => 'photo', 'fallback' => ['id' => 3, 'url' => 'fallback.jpg']]]);

    return $tag->get_value();
};
set_error_handler(static function (int $severity, string $message): bool {
    throw new \ErrorException($message, 0, $severity);
});
foreach (['url', 'id'] as $format) {
    try {
        $results["ACF Image tag shows the fallback for an empty field that returns its $format"] = ['id' => 3, 'url' => 'fallback.jpg'] === $image($format);
    } catch (\Throwable $e) {
        $results["ACF Image tag shows the fallback for an empty field that returns its $format"] = false;
    }
}
try {
    $GLOBALS['__custom_logo'] = 404;
    $results['Site Logo tag uses the placeholder when the logo attachment is gone'] = false !== strpos(
        (string) (new \Elemacy\Modules\DynamicTags\Tags\Base\SiteLogo())->get_value()['url'],
        'logo-placeholder.png'
    );
} catch (\Throwable $e) {
    $results['Site Logo tag uses the placeholder when the logo attachment is gone'] = false;
}
$deleted = static function (callable $case): bool {
    try {
        return $case();
    } catch (\Throwable $e) {
        return false;
    }
};
$fallback = ['id' => 3, 'url' => 'fallback.jpg'];
$results['ACF Image tag shows the fallback when the attachment is gone'] = $deleted(static function () use ($fallback) {
    $GLOBALS['__acf_field'] = ['type' => 'image', 'value' => 404, 'return_format' => 'id', 'preview_size' => 'full'];

    return $fallback === (new \Elemacy\Modules\DynamicTags\Tags\Acf\AcfImage(['settings' => ['key' => 'photo', 'fallback' => $fallback]]))->get_value();
});
$results['Featured Image tag shows the fallback when the attachment is gone'] = $deleted(static fn() => $fallback
    === (new \Elemacy\Modules\DynamicTags\Tags\Base\PostFeaturedImage(['settings' => ['fallback' => $fallback]]))->get_value());
restore_error_handler();
$GLOBALS['__custom_logo'] = false;

$clock = new class () extends \Elemacy\Modules\DynamicTags\Tags\Utility\CurrentDateTime {
    /** @var array */
    public $controls = [];

    public function add_control($id, array $args)
    {
        $this->controls[$id] = $args;
    }

    public function read_controls(): array
    {
        $this->register_controls();

        return $this->controls;
    }
};
$results['Current Date Time format samples use the site time zone'] = 'site:g:i a' === $clock->read_controls()['format']['options']['g:i a'];

$dates = new class () extends \Elemacy\Modules\DynamicTags\Tags\Base\PostDate {
    /** @var array */
    public $controls = [];

    public function add_control($id, array $args)
    {
        $this->controls[$id] = $args;
    }

    public function read_controls(): array
    {
        $this->register_controls();

        return $this->controls;
    }
};
$results['Post Date format samples use the site time zone'] = 'site:Y-m-d' === $dates->read_controls()['format']['options']['Y-m-d'];

$logo = (new \Elemacy\Modules\DynamicTags\Tags\Base\SiteLogo())->get_value()['url'];
$results['Site Logo tag placeholder points at a shipped file'] = 0 === strpos($logo, ELEMACY_URL)
    && is_file(ELEMACY_PATH . substr($logo, strlen(ELEMACY_URL)));

$widget = (string) file_get_contents(ELEMACY_PATH . 'src/Widgets/SiteLogo/SiteLogo.php');
$results['Site Logo editor preview sanitizes the custom caption'] = false === strpos($widget, '{{{ caption }}}')
    && false !== strpos($widget, '{{{ elementor.helpers.sanitize( caption ) }}}');

echo json_encode($results);
