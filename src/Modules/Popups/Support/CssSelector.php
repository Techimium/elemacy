<?php

namespace Elemacy\Modules\Popups\Support;

defined('ABSPATH') || exit;

/**
 * A conservative server-side check of trigger CSS selectors. The admin form
 * checks exactly with the browser; this only rejects what is certainly
 * invalid, so a request that skips the form cannot save a selector such as
 * a lone "." that would make the popup never open.
 *
 * @since 1.0.0
 */
final class CssSelector
{
    /**
     * Param keys that hold a CSS selector, in any trigger type.
     *
     * @since 1.0.0
     */
    public const PARAM_KEYS = ['selector'];

    /**
     * Whether $selector may be a usable CSS selector.
     *
     * @since 1.0.0
     */
    public static function is_plausible(string $selector): bool
    {
        $selector = trim($selector);

        if ('' === $selector) {
            return false;
        }

        // Cannot start with a combinator or a list comma, or end with one, or
        // with a bare class, ID, attribute, pseudo or function opener.
        if (1 === preg_match('/^[>+~,]/', $selector) || 1 === preg_match('/[.#>+~,\[(:]$/', $selector)) {
            return false;
        }

        if (1 === preg_match('/\.\.|##|\.#|#\.|,\s*,/', $selector)) {
            return false;
        }

        return self::is_balanced($selector);
    }

    /**
     * Whether brackets, parentheses and quotes are balanced, ignoring
     * anything inside quotes.
     *
     * @since 1.0.0
     */
    private static function is_balanced(string $selector): bool
    {
        $stack = [];
        $quote = '';
        $length = strlen($selector);

        for ($i = 0; $i < $length; $i++) {
            $char = $selector[$i];

            if ('' !== $quote) {
                if ('\\' === $char) {
                    ++$i;
                } elseif ($char === $quote) {
                    $quote = '';
                }
                continue;
            }

            if ('\\' === $char) {
                ++$i;
            } elseif ('"' === $char || "'" === $char) {
                $quote = $char;
            } elseif ('[' === $char || '(' === $char) {
                $stack[] = $char;
            } elseif (']' === $char || ')' === $char) {
                if (array_pop($stack) !== (']' === $char ? '[' : '(')) {
                    return false;
                }
            }
        }

        return '' === $quote && [] === $stack;
    }
}
