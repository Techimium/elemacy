# Integrations

Optional third-party plugins. Part of the map in `docs/ARCHITECTURE.md`.

**Integrations.** ACF access lives in `Integrations\Acf`; `AcfCursor` is the only class that moves ACF's native row cursor. It enters a row at any depth by replaying the row's field-key path on a cleared loop stack, checks each level, and restores the exact enclosing stack on exit; `isolate()` hides that stack while a post, term or user item is entered.
