<?php

namespace Elemacy\Tests\Integration\Fixtures;

use Elemacy\Core\Container;
use Elemacy\Integrations\Acf\AcfRepeaterResolver;
use Elemacy\Loop\LoopDataSourceRegistry;
use Elemacy\Modules\Popups\Support\PopupTypes;
use Elemacy\TemplateLibrary\Constants\MetaKeys;
use Elemacy\Widgets\WidgetRegistry;
use Elementor\Base_Data_Control;
use Elementor\Controls_Manager;
use Elementor\Core\Frontend\Performance;
use Elementor\Plugin;

/**
 * Every setting either plugin registers with Elementor, as a flat sorted list
 * of `{owner, kind, subject, setting, default[, requires][, responsive]}` entries (registered-settings.php).
 *
 * - widget:   every widget whose class is Elemacy's or Elemacy Pro's, minus the
 *             controls Elementor gives every widget and minus injected ones.
 * - tag:      every dynamic tag whose class is Elemacy's or Elemacy Pro's, minus
 *             Elementor's own tag controls (before / after / fallback).
 * - document: every library document type whose class is Elemacy's or Elemacy
 *             Pro's (a popup once per popup type), minus what Elementor's page
 *             document has without Elemacy.
 * - injected: controls Elemacy adds to Elementor's own elements and page
 *             settings. Found by diffing the stack with and without every
 *             callback that Elemacy's code has hooked to `elementor/element/*`,
 *             `elementor/widget/*` and `elementor/documents/register_controls`,
 *             so a later module that injects a control is caught unchanged.
 *
 * Owner is `free` or `pro`: the namespace of the registering class, or for a
 * control a Pro data source adds to a Free widget, the source's namespace.
 *
 * A responsive control (add_responsive_control) is one entry with `responsive: true`;
 * its per-device copies are not listed (responsive_role()).
 *
 * Only value-holding controls count (Elementor's Base_Data_Control). A
 * repeater's row fields count too, as `repeater[field]`. Environment-dependent
 * defaults are normalised (see normalise()).
 */
final class RegisteredSettings
{
    private const OWNER_NAMESPACES = ['free' => 'Elemacy\\', 'pro' => 'ElemacyPro\\'];

    /** Hooks whose Elemacy callbacks inject controls while a stack is built. */
    private const INJECTION_HOOKS = '#^elementor/(element|widget)/|^elementor/documents/register_controls$#';

    /** Elementor elements whose stacks Elemacy may inject into: [kind label, how to get it]. */
    private const INJECTION_TARGETS = [
        ['widget', 'heading'],
        ['element', 'container'],
        ['element', 'section'],
        ['element', 'column'],
    ];

    /** Document templates a registered type can be created from (see LibraryDocument::create()). */
    private const DOCUMENT_TEMPLATES = ['header', 'footer', 'single', 'archive', 'search', '404', 'loop', 'popup'];

    /**
     * @return array<int, array{owner: string, kind: string, subject: string, setting: string, default: mixed, requires?: string, responsive?: bool}>
     */
    public static function collect(LibraryDocument $documents): array
    {
        $plugin = Plugin::instance();
        // Everything Elementor builds lazily must exist before callbacks are
        // taken off, or the strip would change what gets registered.
        $plugin->widgets_manager->get_widget_types();
        $plugin->dynamic_tags->get_tags();
        $plugin->documents->get_document_types();
        $plugin->elements_manager->get_element_types();

        if (function_exists('switch_to_locale')) {
            switch_to_locale('en_US');
        }

        try {
            return self::build($documents);
        } finally {
            if (function_exists('restore_previous_locale')) {
                restore_previous_locale();
            }
        }
    }

    private static function build(LibraryDocument $documents): array
    {
        $plugin = Plugin::instance();
        $roots = self::roots();
        $pro_sources = self::pro_sources();
        $entries = [];

        // Injected controls, per target and per owner.
        $injected_names = [];
        $targets = [];
        foreach (self::INJECTION_TARGETS as [$kind, $name]) {
            // Elementor builds the controls every widget shares (the whole Advanced tab) on its
            // 'common' pseudo-widget, so that is where Elemacy's injected ones are found for a widget.
            $element = 'widget' === $kind ? $plugin->widgets_manager->get_widget_types('common') : $plugin->elements_manager->get_element_types($name);
            if ($element) {
                $targets[$kind . ':' . $name] = $element;
            }
        }
        $page = self::document($documents, 'section', 'wp-page');
        $targets['document:wp-page'] = $page;
        if (!isset($targets['widget:heading'])) {
            throw new \RuntimeException('Elementor\'s heading widget is missing, so Elemacy\'s injected controls cannot be found.');
        }

        foreach ($targets as $label => $element) {
            $with = self::stack($element);
            foreach ($roots as $owner => $root) {
                $without = self::without([$root], static function () use ($element): array {
                    return self::stack($element);
                });
                foreach (array_diff_key($with, $without) as $name => $control) {
                    if (self::holds_value($control)) {
                        $injected_names[$name] = true;
                        $entries[] = self::entry($owner, 'injected', $label, (string) $name, $control);
                    }
                }
            }
        }

        // What Elementor itself gives every widget, every tag and every page.
        $everything = array_values($roots);
        $widget_baseline = self::without($everything, static function () use ($plugin): array {
            return self::stack($plugin->widgets_manager->get_widget_types('common'));
        });
        $page_baseline = self::without($everything, static function () use ($page): array {
            return self::stack($page);
        });
        // Elementor's own tag controls (before / after / fallback) come from its Tag base
        // class, so measure them on a tag that adds nothing of its own. A core tag such as
        // post-title only exists with Elementor Pro, so a free-only site would pin them.
        $baseline_tag = new class () extends \Elementor\Core\DynamicTags\Tag {
            public function get_name()
            {
                return 'elemacy-registered-settings-baseline';
            }

            public function get_title()
            {
                return 'Baseline';
            }

            public function get_group()
            {
                return 'site';
            }

            public function get_categories()
            {
                return [];
            }

            public function render()
            {
            }
        };
        $tag_baseline = self::stack($baseline_tag);

        // Widgets.
        $registered = [];
        foreach ((array) Container::instance()->make(WidgetRegistry::class)->get_available_widgets() as $widget) {
            $registered[(string) $widget['name']] = ((string) ($widget['requires'] ?? '')) ?: ((string) ($widget['extends'] ?? ''));
        }
        foreach ($plugin->widgets_manager->get_widget_types() as $name => $widget) {
            $owner = self::owner_of(get_class($widget));
            if (null === $owner) {
                if (0 === strpos((string) $name, 'elemacy-') && 0 !== strpos((string) $name, 'elemacy-fixture-')) {
                    throw new \RuntimeException("Widget \"$name\" is named like an Elemacy widget but its class " . get_class($widget) . ' is not in an Elemacy namespace.');
                }
                continue;
            }
            foreach (self::stack($widget) as $setting => $control) {
                if (isset($widget_baseline[$setting]) || isset($injected_names[$setting]) || !self::holds_value($control)) {
                    continue;
                }
                $entries[] = self::entry(self::control_owner($control, $owner, $pro_sources), 'widget', (string) $name, (string) $setting, $control, $registered[$name] ?? '');
            }
        }

        // Dynamic tags.
        $tag_requires = [];
        foreach (require \Elemacy\Support\Utils::get_plugin_path('src/Modules/DynamicTags/Config/tags.php') as $group => $config) {
            $tag_requires[$group] = (string) ($config['requires'] ?? '');
        }
        foreach ($plugin->dynamic_tags->get_tags() as $name => $info) {
            $owner = self::owner_of((string) $info['class']);
            if (null === $owner) {
                continue;
            }
            $requires = '';
            foreach ((array) $info['instance']->get_group() as $group) {
                $requires = $requires ?: ($tag_requires[$group] ?? '');
            }
            foreach (self::stack($info['instance']) as $setting => $control) {
                if (isset($tag_baseline[$setting]) || !self::holds_value($control)) {
                    continue;
                }
                $entries[] = self::entry($owner, 'tag', (string) $name, (string) $setting, $control, $requires);
            }
        }

        // Library document types.
        $templates = (new \ReflectionClass(PopupTypes::class))->getConstants();
        foreach ($plugin->documents->get_document_types() as $type => $class) {
            $owner = self::owner_of((string) $class);
            if (null === $owner) {
                continue;
            }
            $template = 0 === strpos((string) $type, 'elemacy_') ? substr((string) $type, 8) : '';
            if (!in_array($template, self::DOCUMENT_TEMPLATES, true)) {
                throw new \RuntimeException("Document type \"$type\" has no fixture template; add its template to RegisteredSettings::DOCUMENT_TEMPLATES and LibraryDocument::create().");
            }
            $variants = 'popup' === $template ? array_values($templates) : [''];
            foreach ($variants as $variant) {
                $document = self::document($documents, $template, (string) $type, $variant);
                foreach (self::stack($document) as $setting => $control) {
                    if (isset($page_baseline[$setting]) || isset($injected_names[$setting]) || !self::holds_value($control)) {
                        continue;
                    }
                    // A control a Pro data source adds to a Free document (its preview controls) is Pro's.
                    $entries[] = self::entry(self::control_owner($control, $owner, $pro_sources), 'document', $type . ('' === $variant ? '' : ':' . $variant), (string) $setting, $control);
                }
            }
        }

        $entries = self::with_row_fields($entries);

        usort($entries, static function (array $a, array $b): int {
            return strcmp(self::key($a), self::key($b));
        });

        return $entries;
    }

    /**
     * A repeater's row fields are settings too: each becomes `repeater[field]`.
     *
     * @param array<int, array> $entries
     * @return array<int, array>
     */
    private static function with_row_fields(array $entries): array
    {
        $all = [];
        foreach ($entries as $entry) {
            $fields = $entry['_fields'] ?? [];
            unset($entry['_fields']);
            $all[] = $entry;
            foreach ($fields as $name => $field) {
                $row = $entry;
                $row['setting'] = $entry['setting'] . '[' . $name . ']';
                $row['default'] = self::normalise($field['default'] ?? null);
                unset($row['responsive']);
                if ('base' === self::responsive_role($field)) {
                    $row['responsive'] = true;
                }
                $all[] = $row;
            }
        }

        return $all;
    }

    /** The comparison key of an entry: one setting of one owner. */
    public static function key(array $entry): string
    {
        return $entry['owner'] . ' | ' . $entry['kind'] . ' | ' . $entry['subject'] . ' | ' . $entry['setting'];
    }

    private static function entry(string $owner, string $kind, string $subject, string $setting, array $control, string $requires = ''): array
    {
        $entry = ['owner' => $owner, 'kind' => $kind, 'subject' => $subject, 'setting' => $setting, 'default' => self::normalise($control['default'] ?? null)];
        if ('' !== $requires) {
            $entry['requires'] = $requires;
        }
        if ('base' === self::responsive_role($control)) {
            $entry['responsive'] = true;
        }
        if ('repeater' === ($control['type'] ?? '') && is_array($control['fields'] ?? null)) {
            $fields = [];
            foreach ($control['fields'] as $name => $field) {
                if (is_array($field) && self::holds_value($field)) {
                    $fields[is_string($name) ? $name : (string) ($field['name'] ?? $name)] = $field;
                }
            }
            if ($fields) {
                $entry['_fields'] = $fields;
            }
        }

        return $entry;
    }

    /**
     * Defaults that depend on the site or on a generated id are replaced: the
     * site, content and file-system locations by a placeholder, and Elementor's
     * generated repeater row `_id` by `{id}`. Associative arrays are key-sorted
     * so the order a control lists its keys in does not matter; lists keep theirs.
     *
     * @param mixed $value
     * @return mixed
     */
    public static function normalise($value)
    {
        if (is_array($value)) {
            $out = [];
            foreach ($value as $key => $item) {
                $out[$key] = '_id' === $key ? '{id}' : self::normalise($item);
            }
            if (array_keys($out) !== range(0, count($out) - 1)) {
                ksort($out);
            }

            return $out;
        }
        if (is_string($value)) {
            return str_replace(
                [content_url(), home_url(), site_url(), untrailingslashit(ABSPATH)],
                ['{content_url}', '{home_url}', '{site_url}', '{abspath}'],
                $value
            );
        }

        return $value;
    }

    /**
     * Whether a control is one setting worth pinning: a value-holding control
     * that is not a per-device copy of a responsive control (see responsive_role()).
     */
    private static function holds_value(array $control): bool
    {
        if ('copy' === self::responsive_role($control)) {
            return false;
        }

        return Plugin::instance()->controls_manager->get_control($control['type'] ?? '') instanceof Base_Data_Control;
    }

    /**
     * `base` for a responsive control's own entry (`add_responsive_control`),
     * `copy` for the `<name>_tablet` / `_mobile` / `_widescreen` ... copies Elementor
     * derives from it, `` for a control that is not responsive. The copies depend on
     * the site's breakpoints and on Elementor's duplication mode, so they are never
     * pinned: the base entry carries `responsive: true` instead. In Elementor's
     * single-control mode (`is_responsive`) there are no copies at all.
     */
    private static function responsive_role(array $control): string
    {
        if (!empty($control['is_responsive'])) {
            return 'base';
        }
        if (empty($control['responsive']) || !is_array($control['responsive'])) {
            return '';
        }

        return '' === Controls_Manager::get_responsive_control_device_suffix($control) ? 'base' : 'copy';
    }

    /** `pro` for a control a Pro data source adds, otherwise the owner of the registering class. */
    private static function control_owner(array $control, string $default, array $pro_sources): string
    {
        $source = $control['condition']['data_source'] ?? $control['condition']['preview_data_source'] ?? null;

        return array_intersect((array) $source, $pro_sources) ? 'pro' : $default;
    }

    private static function owner_of(string $class): ?string
    {
        foreach (self::OWNER_NAMESPACES as $owner => $namespace) {
            if (0 === strpos($class, $namespace)) {
                return $owner;
            }
        }

        return null;
    }

    /** @return string[] Keys of the loop data sources Pro registers. */
    private static function pro_sources(): array
    {
        $keys = [];
        foreach (LoopDataSourceRegistry::instance()->all() as $key => $source) {
            if (0 === strpos(get_class($source), self::OWNER_NAMESPACES['pro'])) {
                $keys[] = (string) $key;
            }
        }

        return $keys;
    }

    /** @return array<string, string> Plugin directory (real path, trailing slash) per owner; Pro only while loaded. */
    private static function roots(): array
    {
        // From the loaded class, not this checkout: an installed archive runs
        // Free from its own plugin directory.
        $roots = ['free' => rtrim((string) realpath(dirname((string) (new \ReflectionClass(\Elemacy\Core\Elemacy::class))->getFileName(), 3)), '/') . '/'];
        if (class_exists(\ElemacyPro\Core\ElemacyPro::class)) {
            $roots['pro'] = rtrim((string) realpath(dirname((string) (new \ReflectionClass(\ElemacyPro\Core\ElemacyPro::class))->getFileName(), 3)), '/') . '/';
        }

        return $roots;
    }

    /** A fresh document of a registered type (a popup of the given popup type). */
    private static function document(LibraryDocument $documents, string $template, string $type, string $variant = '')
    {
        $id = $documents->create('Registered settings (' . $type . ($variant ? ' ' . $variant : '') . ')', $template, 'draft');
        if ('' !== $variant) {
            update_post_meta($id, MetaKeys::TEMPLATE_TYPE, $variant);
        }
        // A fresh instance: the manager's cache would hand back one whose controls were registered for another variant.
        $document = Plugin::instance()->documents->get($id, false);
        if (!$document) {
            throw new \RuntimeException("Document type \"$type\" could not be loaded.");
        }

        return $document;
    }

    /**
     * The full control stack as the editor builds it (Elementor drops options
     * and UI controls outside the editor), as name => control.
     *
     * @param object $element A widget, element, document or tag.
     * @return array<string, array>
     */
    public static function stack(object $element): array
    {
        $manager = Plugin::instance()->controls_manager;
        $is_frontend = new \ReflectionProperty(Performance::class, 'is_frontend');
        $is_frontend->setAccessible(true);
        $previous = $is_frontend->getValue();

        try {
            $is_frontend->setValue(null, false);
            $manager->delete_stack($element);
            $element->get_controls();
            $stack = $manager->get_stacks()[$element->get_unique_name()] ?? null;
            if (!is_array($stack)) {
                throw new \RuntimeException('No control stack was registered for ' . $element->get_unique_name() . '.');
            }

            return array_merge($stack['controls'], $stack['style_controls'] ?? []);
        } finally {
            $is_frontend->setValue(null, $previous);
            $manager->delete_stack($element);
        }
    }

    /**
     * Runs $callback with every callback defined under $roots taken off the
     * Elementor control-building hooks, then puts the hooks back.
     *
     * @param string[] $roots Plugin directories.
     */
    private static function without(array $roots, callable $callback): array
    {
        global $wp_filter;
        $original = [];

        foreach (array_keys($wp_filter) as $hook) {
            if (!preg_match(self::INJECTION_HOOKS, (string) $hook) || !$wp_filter[$hook] instanceof \WP_Hook) {
                continue;
            }
            $copy = clone $wp_filter[$hook];
            $changed = false;
            foreach ($copy->callbacks as $priority => $callbacks) {
                foreach ($callbacks as $id => $registered) {
                    if (self::defined_under($registered['function'], $roots)) {
                        unset($copy->callbacks[$priority][$id]);
                        $changed = true;
                    }
                }
                if (!$copy->callbacks[$priority]) {
                    unset($copy->callbacks[$priority]);
                }
            }
            if ($changed) {
                $original[$hook] = $wp_filter[$hook];
                $wp_filter[$hook] = $copy;
            }
        }

        try {
            return $callback();
        } finally {
            foreach ($original as $hook => $object) {
                $wp_filter[$hook] = $object;
            }
        }
    }

    /** @param mixed $callable */
    private static function defined_under($callable, array $roots): bool
    {
        try {
            if ($callable instanceof \Closure || (is_string($callable) && function_exists($callable))) {
                $reflection = new \ReflectionFunction($callable);
            } elseif (is_array($callable)) {
                $reflection = new \ReflectionMethod($callable[0], $callable[1]);
            } elseif (is_object($callable)) {
                $reflection = new \ReflectionMethod($callable, '__invoke');
            } else {
                return false;
            }
        } catch (\ReflectionException $error) {
            return false;
        }
        $file = (string) realpath((string) $reflection->getFileName());
        foreach ($roots as $root) {
            if (0 === strpos($file, $root)) {
                return true;
            }
        }

        return false;
    }

    /** Whether a pinned entry's `requires` (a plugin class, or `acf`) is met here. */
    public static function requirement_met(string $requires): bool
    {
        if ('' === $requires) {
            return true;
        }

        return 'acf' === $requires ? AcfRepeaterResolver::is_acf_active() : class_exists($requires);
    }

    /**
     * One line per setting, so a reviewed diff of the fixture is one line per change.
     *
     * @param array<int, array> $entries
     */
    public static function encode(array $entries): string
    {
        $lines = [];
        foreach ($entries as $entry) {
            $lines[] = '        ' . wp_json_encode($entry, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }

        return "{\n    \"settings\": [\n" . implode(",\n", $lines) . "\n    ]\n}\n";
    }
}
