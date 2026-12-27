/**
 * Param keys that hold a CSS selector, in Free's and Pro's triggers alike
 * (On Click, Scroll to Element). Validation keys off the param name, so an
 * extension trigger with a `selector` param is covered without an edit here.
 */
export const SELECTOR_PARAM_KEYS = ['selector'];

/** Whether the browser accepts `selector` as a CSS selector. */
export function isValidSelector(selector: unknown): boolean {
    if (typeof selector !== 'string' || selector.trim() === '') {
        return false;
    }

    try {
        document.createDocumentFragment().querySelector(selector);
        return true;
    } catch {
        return false;
    }
}
