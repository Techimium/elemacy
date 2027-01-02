<?php

/**
 * Architecture check.
 *
 * 1. Shared layers (Core, Http, Elementor, Widgets, Loop, Conditions,
 *    TemplateLibrary, Integrations, Support) never import a feature module, and a feature
 *    module never imports another module's classes; modules cooperate only
 *    through the shared layers' contracts and the hooks in Core\Hooks.
 *    Config/ is the composition root's declaration of which modules exist and
 *    may name them. Pro is held to the same when its checkout is present: an
 *    extension reaches no other extension and no Free module but the one it
 *    is named after, and Pro's shared code reaches neither.
 * 2. Only src/Elementor/, src/Widgets/ and the Elementor-instantiated classes
 *    inside src/Modules/ reference Elementor's own PHP namespace. In
 *    Modules/FormBuilder only Widgets/ and Elementor/ may: the forms engine
 *    there stays builder-neutral.
 * 3. Production source and shipped assets never reference planning
 *    artifacts (design documents, task numbers, change names).
 * 4. Every persisted identifier in persisted-identifiers.php is still
 *    declared where it says, unless a migration still names it: a rename
 *    ships with the Core\Migrator step that rewrites the stored value.
 *    ELEMACY_PERSISTED_IDENTIFIERS points at another list (used to plant a
 *    rename).
 *
 * 5. No retired public popup or form name (content hooks, JavaScript globals,
 *    events, the old form endpoint and placement token) appears in Free's or
 *    Pro's shipped source: the 1.0 names are final and
 *    nothing keeps an alias. Pro is checked when its checkout sits beside
 *    this one, as it does in development and CI.
 *
 * 6. Every REST route and REST URL either plugin hands out is versioned
 *    (`elemacy/v1/...`): no unversioned namespace, `rest_url('elemacy/...')`
 *    or `/elemacy/...` route literal in shipped source.
 * 7. Every Elementor widget type Free registers is `elemacy-` plus lowercase
 *    words joined by hyphens: no underscore, so one naming rule holds for
 *    every widget saved in `_elementor_data`.
 * 8. The PHP extension contract (docs/CONTRACTS.md § PHP extension
 *    contract): every interface lives in a Contracts/ folder and ends in
 *    `Interface`; every Free symbol pinned in pro-uses.php is still
 *    declared; and every Free class, interface or trait that Pro's shipped
 *    PHP (src/, its main file and uninstall.php) names exists and is pinned,
 *    including one named in a class_exists()-style string (checked when Pro's
 *    checkout sits beside this one; ELEMACY_PRO_ROOT points at another copy).
 * 9. One layout for Free and Pro (docs/ARCHITECTURE.md § Where files go):
 *    canonical role folders and no synonyms (Mock, Locked, views, Helpers,
 *    Utils, scripts, styles...); PascalCase folders of PHP and fixed asset
 *    folders (assets, js, css, images); a class suffix (Interface, DTO,
 *    Controller, Middleware, Exception) decides its folder and the folder
 *    demands the suffix; every widget is <Name>/<Name>.php and keeps its own
 *    scripts and styles; every script and stylesheet sits in assets/js or
 *    assets/css; src/Config holds only the composition root; and each Pro
 *    extension folder names the Free area it extends, with a listed
 *    Pro<Area> entry point.
 * 10. One admin contract version (docs/CONTRACTS.md § Admin and browser entry
 *    points): `AdminScripts::CONTRACT_VERSION`, the version the admin bridge
 *    publishes at runtime, equals the version of the declaration package Pro
 *    builds against (src-react/contract/package.json).
 * 11. The shared loop engine names no concrete widget type: src/Loop/ reaches
 *    a widget only through what the widget's owner registers.
 * 12. Every class, interface, trait, function, method, property, constant and
 *    Elemacy hook in the PHP Free and Pro ship (src/, the main file and
 *    uninstall.php) has a docblock with a summary line and `@since`
 *    (docs/CONTRACTS.md § PHP extension contract).
 *
 * There is no allowlist; an exception is a violation.
 *
 * Run: php tests/architecture/check.php
 */

$plugin_root = dirname(__DIR__, 2) . '/';
// Pro's checkout, beside this one in development and CI. ELEMACY_PRO_ROOT
// points at another copy (used to plant a violation without editing Pro).
$pro_root = rtrim(getenv('ELEMACY_PRO_ROOT') ?: dirname($plugin_root) . '/elemacy-pro', '/') . '/';
$has_pro = is_dir($pro_root . 'src');
$shared_layers = ['Core', 'Http', 'Elementor', 'Widgets', 'Loop', 'Conditions', 'TemplateLibrary', 'Integrations', 'Support'];
// Inside these modules only the named folders may reach Elementor: the rest is
// a builder-neutral engine.
$builder_neutral_modules = ['FormBuilder' => ['Widgets', 'Elementor']];
$violations = [];

$php_files = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($plugin_root . 'src', FilesystemIterator::SKIP_DOTS)
);

foreach ($php_files as $file_info) {
    if ('php' !== $file_info->getExtension()) {
        continue;
    }

    $relative_path = ltrim(str_replace($plugin_root, '', $file_info->getPathname()), '/');
    $segments = explode('/', substr($relative_path, strlen('src/')));
    $layer = $segments[0];
    $module = 'Modules' === $layer ? ($segments[1] ?? '') : null;
    $may_use_elementor = in_array($layer, ['Elementor', 'Widgets'], true)
        || (null !== $module && (!isset($builder_neutral_modules[$module]) || in_array($segments[2] ?? '', $builder_neutral_modules[$module], true)));

    foreach (file($file_info->getPathname()) as $number => $line) {
        $trimmed = trim($line);

        if (preg_match('/^use Elemacy\\\\Modules\\\\([A-Za-z0-9_]+)\\\\/', $trimmed, $match)) {
            if (null === $module && in_array($layer, $shared_layers, true)) {
                $violations[] = sprintf('[%s -> Modules\\%s] %s: %s', $layer, $match[1], $relative_path, $trimmed);
            } elseif (null !== $module && $match[1] !== $module) {
                $violations[] = sprintf('[Modules\\%s -> Modules\\%s] %s: %s', $module, $match[1], $relative_path, $trimmed);
            }
        }

        if (!$may_use_elementor && preg_match('/(?<![A-Za-z\\\\])\\\\?Elementor\\\\/', $line)) {
            $violations[] = sprintf('[Elementor API outside src/Elementor, src/Widgets and the Elementor-facing module folders] %s:%d: %s', $relative_path, $number + 1, $trimmed);
        }
    }
}

// 1, in Pro. An extension reaches its own area only; Pro's shared code reaches
// no extension and no module. Config/ lists the extensions, so it may.
if ($has_pro) {
    $pro_files = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($pro_root . 'src', FilesystemIterator::SKIP_DOTS)
    );

    foreach ($pro_files as $file_info) {
        if ('php' !== $file_info->getExtension()) {
            continue;
        }

        $relative_path = ltrim(str_replace($pro_root, '', $file_info->getPathname()), '/');
        $segments = explode('/', substr($relative_path, strlen('src/')));

        if ('Config' === $segments[0]) {
            continue;
        }

        $area = 'Extensions' === $segments[0] ? ($segments[1] ?? '') : null;
        // Comments may name any class; only code counts. Line numbers are kept.
        $code = '';

        foreach (token_get_all((string) file_get_contents($file_info->getPathname())) as $token) {
            if (is_array($token) && in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true)) {
                $code .= str_repeat("\n", substr_count($token[1], "\n"));
                continue;
            }

            $code .= is_array($token) ? $token[1] : $token;
        }

        // Imports, fully qualified names and class names in strings.
        foreach (explode("\n", $code) as $number => $line) {
            preg_match_all('/(ElemacyPro\\\\{1,2}Extensions|Elemacy\\\\{1,2}Modules)\\\\{1,2}([A-Za-z0-9_]+)/', $line, $references, PREG_SET_ORDER);

            foreach ($references as $reference) {
                if ($reference[2] !== $area) {
                    $violations[] = sprintf('[Pro %s -> %s] elemacy-pro/%s:%d: %s', $area ?? $segments[0], str_replace('\\\\', '\\', $reference[0]), $relative_path, $number + 1, trim($line));
                }
            }
        }
    }
}

$planning = '/design\.md|tasks\.md|\btask \d+\.\d+|openspec|harden-first-release-architecture|clean-architecture-for-first-release/i';

foreach (['src', 'assets', 'src-react/src'] as $tree) {
    if (!is_dir($plugin_root . $tree)) {
        continue;
    }

    $files = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($plugin_root . $tree, FilesystemIterator::SKIP_DOTS)
    );

    foreach ($files as $file_info) {
        if (!in_array($file_info->getExtension(), ['php', 'js', 'ts', 'tsx', 'css', 'json', 'html'], true)) {
            continue;
        }

        $relative_path = ltrim(str_replace($plugin_root, '', $file_info->getPathname()), '/');

        foreach (file($file_info->getPathname()) as $number => $line) {
            if (preg_match($planning, $line)) {
                $violations[] = sprintf('[planning reference] %s:%d: %s', $relative_path, $number + 1, trim($line));
            }
        }
    }
}

// Retired names, with what replaced them. Case-sensitive: `elemacyPopups` is
// the current API global, `ElemacyPopups` the retired one.
$retired_names = [
    '/elemacy-close-popup/' => 'elemacy-close-popup (use the class elemacy-popup-close)',
    '/data-elemacy-popup-(?:open|close|convert)\b/' => 'data-elemacy-popup-open/-close/-convert (use #elemacy-popup-{id}, elemacy-popup-close, elemacy-popup-convert)',
    '/elemacy-open-popup/' => 'elemacy-open-popup (use a link to #elemacy-popup-{id})',
    '/\bElemacyPopups\b/' => 'ElemacyPopups (the API is window.elemacyPopups)',
    '/wp_localize_script\([^,]+,\s*\'elemacyPopups\'/' => "the config global 'elemacyPopups' (the config is elemacyPopupsConfig)",
    '/elemacy-popup:shown/' => 'elemacy-popup:shown (the event is elemacy-popup:opened)',
    '/\belemacyPopupsAnalytics\b/' => 'elemacyPopupsAnalytics (the config is elemacyPopupsAnalyticsConfig)',
    '/\belemacyVisitCounts\b/' => 'elemacyVisitCounts (the global is elemacyPopupsVisitCounts)',
    '/\bElemacyElementorLifecycle\b/' => 'ElemacyElementorLifecycle (the global is elemacyElementorLifecycle)',
    '/\belemacy_widgets_form_submit\b/' => 'elemacy_widgets_form_submit (the form endpoint is elemacy_form_submit)',
    '/\belemacy_form_context\b/' => 'elemacy_form_context (forms carry no placement token)',
    '#elemacy/filter/conditions/excluded_post_types#' => 'elemacy/filter/conditions/excluded_post_types (the filter is elemacy/filter/excluded_post_types)',
    '#elemacy/filter/popups/duplicate_excluded_meta#' => 'elemacy/filter/popups/duplicate_excluded_meta (use elemacy/filter/library/duplicate_excluded_meta)',
    '/\belemacy_widgets_loop_grid_pagination\b/' => 'elemacy_widgets_loop_grid_pagination (the loop pagination action is elemacy_loop_builder_pagination)',
];
// REST namespaces, URLs and route literals that leave out the version.
$unversioned_rest = [
    '/set_namespace\(\s*[\'"]elemacy[\'"]\s*\)/',
    '/rest_url\(\s*[\'"]\/?elemacy\/(?!v\d+\/)/',
    '/rest_url\(\s*\)\s*\)?\s*\.\s*[\'"]\/?elemacy\/(?!v\d+\/)/',
    '/[\'"`]\/(?:wp-json\/)?elemacy\/(?!v\d+\/)[a-z{]/',
];
$public_name_roots = ['Free' => $plugin_root];
if ($has_pro) {
    $public_name_roots['Pro'] = $pro_root;
}

foreach ($public_name_roots as $plugin => $root) {
    foreach (['src', 'assets', 'src-react/src'] as $tree) {
        if (!is_dir($root . $tree)) {
            continue;
        }

        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . $tree, FilesystemIterator::SKIP_DOTS)) as $file_info) {
            if (!in_array($file_info->getExtension(), ['php', 'js', 'ts', 'tsx', 'css', 'html'], true)) {
                continue;
            }

            $relative_path = $plugin . ':' . ltrim(str_replace($root, '', $file_info->getPathname()), '/');

            foreach (file($file_info->getPathname()) as $number => $line) {
                foreach ($retired_names as $pattern => $name) {
                    if (preg_match($pattern, $line)) {
                        $violations[] = sprintf('[retired public name] %s:%d: %s', $relative_path, $number + 1, $name);
                    }
                }
                foreach ($unversioned_rest as $pattern) {
                    if (preg_match($pattern, $line)) {
                        $violations[] = sprintf('[unversioned REST route] %s:%d: %s', $relative_path, $number + 1, trim($line));
                    }
                }
            }
        }
    }
}

$without_comments = static function (string $path): string {
    $code = '';

    foreach (token_get_all((string) file_get_contents($path)) as $token) {
        if (!is_array($token)) {
            $code .= $token;
        } elseif (T_COMMENT !== $token[0] && T_DOC_COMMENT !== $token[0]) {
            $code .= $token[1];
        }
    }

    return $code;
};

$migrations = $without_comments($plugin_root . 'src/Core/Migrator.php');
foreach (glob($plugin_root . 'src/Core/Migrations/*.php') ?: [] as $migration) {
    $migrations .= $without_comments($migration);
}

$identifiers = require (getenv('ELEMACY_PERSISTED_IDENTIFIERS') ?: __DIR__ . '/persisted-identifiers.php');

foreach ($identifiers as $identifier) {
    $path = $plugin_root . $identifier['file'];
    $quoted = "'" . $identifier['id'] . "'";
    $declared = is_file($path)
        && 1 === preg_match($identifier['declaration'] ?? '/' . preg_quote($quoted, '/') . '/', $without_comments($path));

    if (!$declared && false === strpos($migrations, $quoted)) {
        $violations[] = sprintf('[persisted identifier] %s is no longer declared in %s and no migration names it; a rename ships a Core\\Migrator step (docs/CONTRACTS.md § Permanent identifiers)', $quoted, $identifier['file']);
    }
}

// Saved content names a dynamic tag by its registered name, and Elementor's
// tag registry is keyed by that name alone: an unprefixed built-in tag can
// replace (or be replaced by) another plugin's tag of the same name.
$tag_files = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($plugin_root . 'src/Modules/DynamicTags/Tags', FilesystemIterator::SKIP_DOTS)
);

foreach ($tag_files as $file_info) {
    if ('php' !== $file_info->getExtension()) {
        continue;
    }

    $relative_path = ltrim(str_replace($plugin_root, '', $file_info->getPathname()), '/');
    $code = $without_comments($file_info->getPathname());

    if (!preg_match('/function\s+get_name\s*\(/', $code)) {
        continue;
    }

    if (!preg_match('/function\s+get_name\s*\([^)]*\)[^{]*\{\s*return\s+\'([^\']*)\'\s*;/', $code, $match)) {
        $violations[] = sprintf('[dynamic tag name] %s: get_name() must return a string literal', $relative_path);
    } elseif (0 !== strpos($match[1], 'elemacy-')) {
        $violations[] = sprintf("[dynamic tag name] %s: '%s' must start with 'elemacy-' so it never shares a registered name with another plugin's tag", $relative_path, $match[1]);
    }
}

// The plugin declares PHP 7.4, where these tokens do not parse. PHPCS's
// PHPCompatibility 9.x predates PHP 8 and cannot see them; CI's PHP 7.4
// `php -l` stays the authority, this is the fast local net. On a 7.4 runner
// the constants are undefined and the scan is a no-op.
$php8_tokens = [];
foreach (['T_NULLSAFE_OBJECT_OPERATOR', 'T_MATCH', 'T_ATTRIBUTE', 'T_ENUM', 'T_READONLY'] as $token_name) {
    if (defined($token_name)) {
        $php8_tokens[constant($token_name)] = $token_name;
    }
}

$shipped_php = [$plugin_root . 'elemacy.php', $plugin_root . 'uninstall.php'];
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($plugin_root . 'src', FilesystemIterator::SKIP_DOTS)) as $file_info) {
    if ('php' === $file_info->getExtension()) {
        $shipped_php[] = $file_info->getPathname();
    }
}

foreach ($php8_tokens ? $shipped_php : [] as $path) {
    $relative_path = ltrim(str_replace($plugin_root, '', $path), '/');

    // TOKEN_PARSE: a keyword used as a name (a method called match()) is a
    // plain identifier, which 7.4 accepts, rather than the PHP 8 construct.
    foreach (token_get_all((string) file_get_contents($path), TOKEN_PARSE) as $token) {
        if (is_array($token) && isset($php8_tokens[$token[0]])) {
            $violations[] = sprintf('[PHP 7.4 syntax floor] %s:%d: %s does not parse on PHP 7.4', $relative_path, $token[2], $php8_tokens[$token[0]]);
        }
    }
}

// Every widget catalog: the platform's own and each module's Config/widgets.php.
$widget_catalogs = array_merge(
    [$plugin_root . 'src/Widgets/Config/widgets.php'],
    glob($plugin_root . 'src/Modules/*/Config/widgets.php') ?: []
);
$widget_names_seen = 0;
foreach ($widget_catalogs as $catalog_path) {
    $catalog = ltrim(str_replace($plugin_root, '', $catalog_path), '/');
    preg_match_all("/'name'\\s*=>\\s*'([^']+)'/", (string) file_get_contents($catalog_path), $widget_names);
    $widget_names_seen += count($widget_names[1]);
    foreach ($widget_names[1] as $widget_name) {
        if (!preg_match('/^elemacy(-[a-z0-9]+)+$/', $widget_name)) {
            $violations[] = sprintf("[widget type naming] '%s' in %s must be elemacy- plus lowercase words joined by hyphens", $widget_name, $catalog);
        }
    }
}
if (0 === $widget_names_seen) {
    $violations[] = '[widget type naming] no widget type could be read from src/Widgets/Config/widgets.php or any src/Modules/*/Config/widgets.php';
}

/**
 * The class, interface or trait each PHP file under $src_root declares.
 *
 * @since 1.0.0
 *
 * @return array<string, array{path: string, kind: string}>
 */
$declared_symbols = static function (string $src_root): array {
    $symbols = [];

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($src_root, FilesystemIterator::SKIP_DOTS)) as $file_info) {
        if ('php' !== $file_info->getExtension()) {
            continue;
        }

        $code = '';
        foreach (token_get_all((string) file_get_contents($file_info->getPathname())) as $token) {
            if (!is_array($token) || !in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true)) {
                $code .= is_array($token) ? $token[1] : $token;
            }
        }

        if (preg_match('/^namespace\s+([^;]+);/m', $code, $namespace)
            && preg_match('/^(?:final\s+|abstract\s+)?(class|interface|trait)\s+(\w+)/m', $code, $name)) {
            $symbols[$namespace[1] . '\\' . $name[2]] = ['path' => $file_info->getPathname(), 'kind' => $name[1]];
        }
    }

    return $symbols;
};

$free_symbols = $declared_symbols($plugin_root . 'src');

// 8a. Interfaces live in a Contracts/ folder and end in Interface.
foreach ($free_symbols as $fqn => $symbol) {
    $relative_path = ltrim(str_replace($plugin_root, '', $symbol['path']), '/');
    if ('interface' === $symbol['kind'] && (false === strpos($relative_path, '/Contracts/') || !preg_match('/Interface$/', $fqn))) {
        $violations[] = sprintf('[interface convention] %s must live in a Contracts/ folder and its name must end in Interface', $relative_path);
    }
}

// 8b. Every Free symbol a released Pro names stays declared, with or without
// a Pro checkout: pro-uses.php pins them.
$pro_uses = require __DIR__ . '/pro-uses.php';
foreach ($pro_uses as $pinned) {
    if (!isset($free_symbols[$pinned])) {
        $violations[] = sprintf('[Pro contract] %s is in tests/architecture/pro-uses.php (Pro uses it) but Free no longer declares it', $pinned);
    }
}

// 8c. With Pro beside Free, every Free symbol Pro names exists and is pinned:
// in every PHP file it ships (src/, its main file and uninstall.php), as code
// and as a class name inside an existence check such as
// class_exists('Elemacy\\...').
if ($has_pro) {
    $pro_php = array_filter([$pro_root . 'elemacy-pro.php', $pro_root . 'uninstall.php'], 'is_file');
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($pro_root . 'src', FilesystemIterator::SKIP_DOTS)) as $file_info) {
        if ('php' === $file_info->getExtension()) {
            $pro_php[] = $file_info->getPathname();
        }
    }

    foreach ($pro_php as $pro_file) {
        $code = '';
        foreach (token_get_all((string) file_get_contents($pro_file)) as $token) {
            if (!is_array($token) || !in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true)) {
                $code .= is_array($token) ? $token[1] : $token;
            }
        }

        preg_match_all('/(?:^use\s+|\\\\)(Elemacy\\\\[\w\\\\]+)/m', $code, $references);
        preg_match_all('/\b(?:class|interface|trait)_exists\(\s*([\'"])(?:\\\\){0,2}(Elemacy(?:\\\\{1,2}\w+)+)\1/', $code, $named);
        $relative_path = ltrim(str_replace($pro_root, '', $pro_file), '/');
        // A name in a string may escape its separators ('Elemacy\\Core\\Hooks').
        $unescape = static fn(string $name): string => str_replace('\\\\', '\\', $name);

        foreach (array_unique(array_map($unescape, array_merge($references[1], $named[2]))) as $reference) {
            if (!isset($free_symbols[$reference])) {
                $violations[] = sprintf('[Pro uses unknown] elemacy-pro/%s references %s, which Free does not declare', $relative_path, $reference);
            } elseif (!in_array($reference, $pro_uses, true)) {
                $violations[] = sprintf('[Pro use not pinned] elemacy-pro/%s references %s: add it to tests/architecture/pro-uses.php', $relative_path, $reference);
            }
        }
    }
}

// 9. One layout for both plugins (docs/ARCHITECTURE.md § Where files go).
$layout_roots = ['Free' => $plugin_root];
if ($has_pro) {
    $layout_roots['Pro'] = $pro_root;
}
$role_synonyms = [
    'Mock' => 'Placeholders', 'Locked' => 'Placeholders', 'views' => 'Views', 'Helpers' => 'Support',
    'Utils' => 'Support', 'Utilities' => 'Support', 'Interfaces' => 'Contracts', 'Dtos' => 'DTO',
    'scripts' => 'js', 'styles' => 'css',
];
$suffix_folders = ['Interface' => 'Contracts', 'DTO' => 'DTO', 'Controller' => 'Controllers', 'Middleware' => 'Middlewares', 'Exception' => 'Exceptions'];
$asset_folders = ['assets', 'js', 'css', 'images'];
$composition_root = ['Free' => ['modules.php', 'api.php', 'index.php'], 'Pro' => ['extensions.php', 'index.php']];
$namespace_roots = ['Free' => 'Elemacy\\', 'Pro' => 'ElemacyPro\\'];
// Paths (plugin-relative) excused from rule 9. Empty for 1.0: an entry is a decision to record here.
$layout_exceptions = [];
$widget_bases = '(?:BaseWidget|LoopWidget|Widget_Base|Widget_[A-Z][A-Za-z_]*)';

foreach ($layout_roots as $plugin => $root) {
    $label = 'Free' === $plugin ? '' : 'elemacy-pro/';
    $asset_files = [];
    $widget_dirs = [];
    $tree = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . 'src', FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);

    foreach ($tree as $info) {
        $relative = ltrim(str_replace($root, '', $info->getPathname()), '/');
        if (in_array($relative, $layout_exceptions, true)) {
            continue;
        }

        $parts = explode('/', $relative);
        $name = $info->getFilename();

        // 9a/9b. Folder names: canonical role folders, PascalCase PHP folders, fixed asset folders.
        if ($info->isDir()) {
            $in_assets = in_array('assets', $parts, true);

            if (isset($role_synonyms[$name]) || ('Http' === $name && count($parts) > 2)) {
                $violations[] = sprintf('[layout: role folder] %s%s/ is a synonym; use %s/', $label, $relative, $role_synonyms[$name] ?? 'Controllers');
            } elseif ($in_assets ? !in_array($name, $asset_folders, true) : !preg_match('/^[A-Z][A-Za-z0-9]*$/', $name)) {
                $violations[] = sprintf('[layout: folder case] %s%s/: folders of PHP are PascalCase; asset folders are assets, js, css or images', $label, $relative);
            }
            continue;
        }

        $extension = $info->getExtension();

        // 9d. Scripts and stylesheets live in an assets/js or assets/css folder.
        if (in_array($extension, ['js', 'css'], true)) {
            $asset_files[] = $relative;
            if (!preg_match('#(^|/)assets/(js|css)/[^/]+$#', $relative)) {
                $violations[] = sprintf('[layout: asset folder] %s%s is outside an assets/js or assets/css folder', $label, $relative);
            }
            continue;
        }

        if ('php' !== $extension) {
            continue;
        }

        // 9c. A class suffix decides its folder, and a role folder's classes carry its suffix.
        $stem = $info->getBasename('.php');
        $folder = basename(dirname($info->getPathname()));
        foreach ($suffix_folders as $suffix => $role_folder) {
            $has_suffix = substr($stem, -strlen($suffix)) === $suffix;
            if ($has_suffix && $folder !== $role_folder) {
                $violations[] = sprintf('[layout: suffix] %s%s ends in %s and belongs in a %s/ folder', $label, $relative, $suffix, $role_folder);
            } elseif (!$has_suffix && $folder === $role_folder && 'index' !== $stem) {
                $violations[] = sprintf('[layout: suffix] %s%s is in %s/ and its name must end in %s', $label, $relative, $role_folder, $suffix);
            }
        }

        // 9d. A concrete widget class is <Name>/<Name>.php.
        $code = (string) file_get_contents($info->getPathname());
        if (preg_match('/^(?!abstract)(?:final\s+)?class\s+(\w+)\s+extends\s+\\\\?(?:Elementor\\\\)?' . $widget_bases . '\b/m', $code, $match)) {
            if (basename(dirname($info->getPathname())) !== $match[1]) {
                $violations[] = sprintf('[layout: widget folder] %s%s: widget %s lives at %s/%s.php', $label, $relative, $match[1], $match[1], $match[1]);
            } else {
                $widget_dirs[] = dirname($relative);
            }
        }
    }

    // 9d. Every class a widget catalog lists is a widget folder too.
    foreach (array_merge(glob($root . 'src/*/Config/widgets.php') ?: [], glob($root . 'src/Modules/*/Config/widgets.php') ?: []) as $catalog) {
        preg_match_all('/^use\s+([\w\\\\]+);/m', (string) file_get_contents($catalog), $listed);
        foreach ($listed[1] as $class) {
            $path = 'src/' . str_replace('\\', '/', substr($class, strlen($namespace_roots[$plugin]))) . '.php';
            if (basename(dirname($path)) !== basename($path, '.php')) {
                $violations[] = sprintf('[layout: widget folder] %s%s lists %s, which is not at <Name>/<Name>.php', $label, ltrim(str_replace($root, '', $catalog), '/'), $class);
            }
        }
    }

    // 9d. A widget's own script or stylesheet (named after the widget) stays in its folder,
    // or in the assets/ of the module that owns it.
    foreach ($widget_dirs as $widget_dir) {
        $handle = strtolower((string) preg_replace('/(?<!^)[A-Z]/', '-$0', basename($widget_dir)));
        $module_assets = preg_match('#^(src/Modules/[^/]+)/#', $widget_dir, $module) ? $module[1] . '/assets/' : null;
        foreach ($asset_files as $asset) {
            if (pathinfo($asset, PATHINFO_FILENAME) === $handle && 0 !== strpos($asset, $widget_dir . '/') && (null === $module_assets || 0 !== strpos($asset, $module_assets))) {
                $violations[] = sprintf('[layout: widget assets] %s%s belongs in %s/assets/', $label, $asset, $widget_dir);
            }
        }
    }

    // Shared assets: the root assets/<surface>/{js,css,images}/.
    if (is_dir($root . 'assets')) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . 'assets', FilesystemIterator::SKIP_DOTS)) as $info) {
            $relative = ltrim(str_replace($root, '', $info->getPathname()), '/');
            if (in_array($info->getExtension(), ['js', 'css'], true) && !preg_match('#^assets/[a-z-]+/(js|css)/[^/]+$#', $relative)) {
                $violations[] = sprintf('[layout: asset folder] %s%s is outside an assets/<surface>/js or /css folder', $label, $relative);
            }
        }
    }

    // 9e. The plugin-wide Config/ holds only the composition root.
    foreach (glob($root . 'src/Config/*') ?: [] as $config) {
        if (!in_array(basename($config), $composition_root[$plugin], true)) {
            $violations[] = sprintf('[layout: composition root] %ssrc/Config/%s belongs in its owner\'s Config/ folder', $label, basename($config));
        }
    }
}

// 9f. Each Pro extension folder names the Free area it extends and has one listed entry point.
if (isset($layout_roots['Pro'])) {
    $pro_root = $layout_roots['Pro'];
    $free_areas = array_map('basename', array_merge(glob($plugin_root . 'src/*', GLOB_ONLYDIR) ?: [], glob($plugin_root . 'src/Modules/*', GLOB_ONLYDIR) ?: []));
    $extension_list = (string) @file_get_contents($pro_root . 'src/Config/extensions.php');

    foreach (glob($pro_root . 'src/Extensions/*', GLOB_ONLYDIR) ?: [] as $extension_dir) {
        $area = basename($extension_dir);
        $entry = $extension_dir . '/Pro' . $area . '.php';

        if (!in_array($area, $free_areas, true)) {
            $violations[] = sprintf('[layout: Pro extension] elemacy-pro/src/Extensions/%s/ names no Free shared layer or module', $area);
        } elseif (!is_file($entry) || !preg_match('/class\s+Pro' . $area . '\s+implements\s+ExtensionInterface\b/', (string) file_get_contents($entry))) {
            $violations[] = sprintf('[layout: Pro extension] elemacy-pro/src/Extensions/%s/ needs Pro%s.php implementing ExtensionInterface', $area, $area);
        } elseif (!preg_match('/\bPro' . $area . '::class\b/', $extension_list)) {
            $violations[] = sprintf('[layout: Pro extension] Pro%s is not listed in elemacy-pro/src/Config/extensions.php', $area);
        }
    }
}

// 10. One admin contract version: the runtime constant and the declaration package must agree.
$admin_scripts = file_get_contents($plugin_root . 'src/Core/Admin/AdminScripts.php');
$contract_package = json_decode((string) file_get_contents($plugin_root . 'src-react/contract/package.json'), true);
$runtime_contract = preg_match("/const\\s+CONTRACT_VERSION\\s*=\\s*'([^']+)'/", (string) $admin_scripts, $contract_match) ? $contract_match[1] : null;
$declared_contract = is_array($contract_package) ? ($contract_package['version'] ?? null) : null;

if (null === $runtime_contract) {
    $violations[] = '[admin contract] src/Core/Admin/AdminScripts.php has no CONTRACT_VERSION constant';
} elseif ($runtime_contract !== $declared_contract) {
    $violations[] = sprintf('[admin contract] AdminScripts::CONTRACT_VERSION is %s but src-react/contract/package.json declares %s; they change together, and only when the declared admin surface changes', $runtime_contract, var_export($declared_contract, true));
}

// 11. The shared loop engine names no concrete widget type.
$declared_widget_types = [];
foreach (array_merge(glob($plugin_root . 'src/*/Config/widgets.php') ?: [], glob($plugin_root . 'src/Modules/*/Config/widgets.php') ?: []) as $catalog) {
    preg_match_all("/'name'\\s*=>\\s*'(elemacy-[a-z0-9-]+)'/", (string) file_get_contents($catalog), $declared);
    $declared_widget_types = array_merge($declared_widget_types, $declared[1]);
}
$loop_files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($plugin_root . 'src/Loop', FilesystemIterator::SKIP_DOTS));
foreach ($loop_files as $loop_file) {
    if ('php' !== $loop_file->getExtension()) {
        continue;
    }
    $loop_code = (string) file_get_contents($loop_file->getPathname());
    foreach ($declared_widget_types as $widget_type) {
        if (false !== strpos($loop_code, "'" . $widget_type . "'")) {
            $violations[] = sprintf('[loop engine names a widget] %s: %s; register what the engine needs from the widget\'s owner instead', ltrim(str_replace($plugin_root, '', $loop_file->getPathname()), '/'), $widget_type);
        }
    }
}

// 12. Every declaration and Elemacy hook in shipped PHP says when it was added.
require_once __DIR__ . '/docblocks.php';
foreach (array_filter(['' => $plugin_root, 'elemacy-pro/' => $has_pro ? $pro_root : null]) as $label => $root) {
    foreach (elemacy_shipped_php($root) as $shipped_file) {
        $source = (string) file_get_contents($shipped_file);
        $tokens = token_get_all($source);
        foreach (elemacy_declarations($source) as $item) {
            $problem = elemacy_docblock_problem($item['kind'], null === $item['doc'] ? null : $tokens[$item['doc']][1]);
            if (null !== $problem) {
                $violations[] = sprintf('[docblock] %s%s:%d %s %s %s', $label, ltrim(str_replace(rtrim($root, '/'), '', $shipped_file), '/'), $item['line'], $item['kind'], $item['name'], $problem);
            }
        }
    }
}

if ($violations) {
    fwrite(STDERR, "Architecture check failed:\n\n");

    foreach ($violations as $violation) {
        fwrite(STDERR, '  - ' . $violation . "\n");
    }

    fwrite(STDERR, "\nMove shared code into a shared layer, reach another module through a contract or hook, go through src/Elementor for Elementor APIs, keep planning references in docs/, migrate stored values you rename, use the final public popup names, version every REST route, keep every Free class Pro names, put each file where docs/ARCHITECTURE.md § Where files go says, change the admin contract version in AdminScripts.php and src-react/contract/package.json together, and give every declaration and hook a docblock with a summary and @since. There is no allowlist.\n");

    exit(1);
}

echo "Architecture check: layering, Elementor boundary, planning-reference, persisted-identifier, retired-public-name, versioned-REST, dynamic-tag-name, widget-type-naming, PHP 7.4 syntax-floor, PHP-extension-contract, layout, admin-contract-version, loop-engine-widget and docblock rules all pass.\n";
