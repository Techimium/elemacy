import type { FieldError, FieldErrorsImpl, Merge } from 'react-hook-form';

type EntryErrors = Merge<FieldError, FieldErrorsImpl<{ params: Record<string, unknown> }>> | undefined;

/** A trigger's or rule's param validation messages, by param key. */
export function paramErrors(entry: EntryErrors | unknown): Record<string, string> {
    const params = (entry as { params?: Record<string, { message?: unknown }> } | undefined)?.params;
    const messages: Record<string, string> = {};

    if (!params || typeof params !== 'object') {
        return messages;
    }

    for (const [key, error] of Object.entries(params)) {
        if (error && typeof error.message === 'string') {
            messages[key] = error.message;
        }
    }

    return messages;
}
