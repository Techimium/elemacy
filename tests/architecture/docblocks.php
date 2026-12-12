<?php

/**
 * Finds every declaration and Elemacy hook in shipped PHP, with its docblock.
 * Used by check.php rule 12.
 */

/**
 * The PHP files a plugin ships: src/, its main file and uninstall.php.
 *
 * @since 1.0.0
 *
 * @return string[]
 */
function elemacy_shipped_php(string $plugin_root): array
{
    $plugin_root = rtrim($plugin_root, '/') . '/';
    $files = array_values(array_filter([
        $plugin_root . basename($plugin_root) . '.php',
        $plugin_root . 'uninstall.php',
    ], 'is_file'));

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($plugin_root . 'src', FilesystemIterator::SKIP_DOTS)) as $file_info) {
        if ('php' === $file_info->getExtension()) {
            $files[] = $file_info->getPathname();
        }
    }

    sort($files);

    return $files;
}

/**
 * Lists the classes, interfaces, traits, functions, methods, properties,
 * constants and Elemacy hooks a PHP source declares.
 *
 * Each item holds its kind, its name, its line, the index of the first token of
 * the statement that declares it (`start`), the index of its docblock token or
 * null (`doc`), and the statement's code up to its body (`code`).
 *
 * @since 1.0.0
 *
 * @return array<int, array{kind: string, name: string, line: int, start: int, doc: int|null, code: string}>
 */
function elemacy_declarations(string $source): array
{
    $tokens = token_get_all($source);
    $count = count($tokens);
    $line = 1;
    $lines = [];
    foreach ($tokens as $i => $token) {
        $lines[$i] = $line;
        $line += substr_count(is_array($token) ? $token[1] : $token, "\n");
    }

    $id = static function (int $i) use ($tokens) {
        if (!isset($tokens[$i])) {
            return null;
        }

        return is_array($tokens[$i]) ? $tokens[$i][0] : $tokens[$i];
    };
    $text = static function (int $i) use ($tokens): string {
        return is_array($tokens[$i]) ? $tokens[$i][1] : $tokens[$i];
    };
    $trivia = [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT];
    $step = static function (int $i, int $direction) use ($id, $trivia, $count): int {
        for ($i += $direction; $i >= 0 && $i < $count && in_array($id($i), $trivia, true); $i += $direction) {
        }

        return $i;
    };
    $doc_before = static function (int $start) use ($id, $trivia): ?int {
        for ($i = $start - 1; $i >= 0 && in_array($id($i), $trivia, true); $i--) {
            if (T_DOC_COMMENT === $id($i)) {
                return $i;
            }
        }

        return null;
    };
    $statement_code = static function (int $start) use ($text, $id, $count): string {
        $code = '';
        $parens = 0;
        for ($i = $start; $i < $count; $i++) {
            $current = $id($i);
            $parens += '(' === $current ? 1 : (')' === $current ? -1 : 0);
            if (0 === $parens && (';' === $current || '{' === $current)) {
                break;
            }
            $code .= $text($i);
        }

        return trim((string) preg_replace('/\s+/', ' ', $code));
    };

    $items = [];
    $namespace = '';
    $classes = []; // Stack of [name, brace depth of its body].
    $pending_class = null;
    $depth = 0;
    $hook_functions = ['do_action', 'apply_filters', 'do_action_ref_array', 'apply_filters_ref_array', 'do_action_deprecated', 'apply_filters_deprecated'];
    $add = static function (string $kind, string $name, int $start) use (&$items, $lines, $doc_before, $statement_code): void {
        $items[] = [
            'kind' => $kind,
            'name' => $name,
            'line' => $lines[$start],
            'start' => $start,
            'doc' => $doc_before($start),
            'code' => $statement_code($start),
        ];
    };
    // First token of the statement holding token $i.
    $statement_start = static function (int $i) use ($id, $step): int {
        for ($j = $i; ; $j = $previous) {
            $previous = $step($j, -1);
            if ($previous < 0 || in_array($id($previous), [';', '{', '}', T_OPEN_TAG], true)) {
                return $j;
            }
        }
    };

    for ($i = 0; $i < $count; $i++) {
        $current = $id($i);

        if ('{' === $current || T_CURLY_OPEN === $current || T_DOLLAR_OPEN_CURLY_BRACES === $current) {
            $depth++;
            if (null !== $pending_class && '{' === $current) {
                $classes[] = [$pending_class, $depth];
                $pending_class = null;
            }
            continue;
        }
        if ('}' === $current) {
            if ($classes && end($classes)[1] === $depth) {
                array_pop($classes);
            }
            $depth--;
            continue;
        }
        if (in_array($current, $trivia, true)) {
            continue;
        }

        $previous = $step($i, -1);
        $previous_id = $previous >= 0 ? $id($previous) : null;

        if (T_NAMESPACE === $current && T_WHITESPACE === $id($i + 1)) {
            $namespace = trim(substr($statement_code($i), strlen('namespace')));
            continue;
        }

        if (in_array($current, [T_CLASS, T_INTERFACE, T_TRAIT], true)) {
            if (T_DOUBLE_COLON === $previous_id) {
                continue;
            }
            if (T_NEW === $previous_id) {
                $pending_class = 'anonymous@' . $lines[$i];
                continue;
            }
            $pending_class = $text($step($i, 1));
            $add(strtolower($text($i)), $pending_class, $statement_start($i));
            continue;
        }

        $class = $classes ? end($classes) : null;
        $member_start = $class && $class[1] === $depth && in_array($previous_id, [';', '{', '}'], true);

        if ($member_start && T_USE !== $current) {
            $code = $statement_code($i);
            if (preg_match('/^(?:(?:public|protected|private|static|abstract|final)\s+)*function\s+&?\s*(\w+)/', $code, $match)) {
                $add('method', $class[0] . '::' . $match[1], $i);
            } elseif (preg_match('/^(?:(?:public|protected|private|final)\s+)*const\s+(\w+)/', $code, $match)) {
                $add('constant', $class[0] . '::' . $match[1], $i);
            } elseif (preg_match('/^(?:(?:public|protected|private|static|var)\s+)+(?:\??[\w\\\\]+\s+)?(\$\w+)/', $code, $match)) {
                $add('property', $class[0] . '::' . $match[1], $i);
            }
        }

        if (!$class && $previous_id !== T_USE && ($previous < 0 || in_array($previous_id, [';', '{', '}', T_OPEN_TAG], true))) {
            if (T_FUNCTION === $current && preg_match('/^function\s+&?\s*(\w+)/', $statement_code($i), $match)) {
                $add('function', $match[1], $i);
            } elseif (T_CONST === $current && preg_match('/^const\s+(\w+)/', $statement_code($i), $match)) {
                $add('constant', $match[1], $i);
            }
        }

        $name = ltrim($text($i), '\\');
        if ('(' !== ($id($step($i, 1)) ?? null) || in_array($previous_id, [T_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION], true)) {
            continue;
        }

        $argument = $step($step($i, 1), 1);
        if ('define' === $name) {
            if (T_CONSTANT_ENCAPSED_STRING === $id($argument)) {
                $add('constant', trim($text($argument), '\'"'), $statement_start($i));
            }
        } elseif (in_array($name, $hook_functions, true)) {
            $hook = '';
            for ($j = $argument, $parens = 0; $j < $count; $j++) {
                $parens += '(' === $id($j) || '[' === $id($j) ? 1 : (')' === $id($j) || ']' === $id($j) ? -1 : 0);
                if ($parens < 0 || (0 === $parens && ',' === $id($j))) {
                    break;
                }
                $hook .= $text($j);
            }
            // Only Elemacy's own hooks: WordPress and Elementor document theirs.
            if (preg_match('/\bHooks::|^[\'"]elemacy/', $hook)) {
                $add('hook', trim((string) preg_replace('/\s+/', ' ', $hook)), $statement_start($i));
            }
        }
    }

    return $items;
}

/**
 * Says what a declaration's docblock is missing, or null when it is complete.
 * WordPress's "This filter is documented in" pointer counts for a repeated hook.
 *
 * @since 1.0.0
 */
function elemacy_docblock_problem(string $kind, ?string $docblock): ?string
{
    if (null === $docblock) {
        return 'has no docblock';
    }

    $body = trim((string) preg_replace('/^\s*\/\*\*|\*\/\s*$|^[ \t]*\* ?/m', '', $docblock));

    if ('hook' === $kind && preg_match('/^This (action|filter) is documented in /', $body)) {
        return null;
    }
    if ('' === $body || '@' === $body[0]) {
        return 'has no summary line';
    }
    if (!preg_match('/^@since\s+\d+\.\d+\.\d+/m', $body)) {
        return 'has no @since';
    }

    return null;
}
