# Integrations

Optional third-party plugins. Part of the map in `docs/ARCHITECTURE.md`.

**Integrations.** ACF access lives in `Integrations\Acf`; `AcfCursor` is the only class that moves ACF's native row cursor. It enters a row at any depth by replaying the row's field-key path on a cleared loop stack, checks each level, and restores the exact enclosing stack on exit; `isolate()` hides that stack while a post, term or user item is entered.

**ACF field defaults and the field list.** ACF finds a field by name only through the reference meta that a save writes, so on a post that never saved a field `get_field()` returns nothing, default value included. `AcfFieldReader` then looks the name up in the field groups that apply to that object (`acf_get_field_groups(['post_id' => …])`) and reads the field by its key, so ACF applies the field's default. A saved empty value stays empty. The ACF Field tag's `field` select lists the text-like fields of every registered group by label, under the group's title; its first choice keeps the typed `key`, which serves fields registered in code and every tag saved before the list existed.

**ACF values in a preview.** On a preview link ACF reads the page's latest revision instead of the page, and a revision saved by Elementor holds no ACF values. `PreviewFieldSource` runs after ACF on `acf/validate_post_id` and returns the page again when that revision has none, for every ACF read on the request. A revision that does hold ACF values is still read, so unsaved field edits preview, and a revision asked for by its own ID is left alone.
