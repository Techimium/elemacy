# Template library

The one post type behind every builder, and how its templates are resolved. Part of the map in `docs/ARCHITECTURE.md`.

**Template library.** One post type, `elemacy_library`, holds every builder's documents; `_elemacy_template_type` says which. `TypeRegistry` describes each type (group, owning module, Elementor document class, availability). `LibraryRepository`, `DocumentWriter` and `DocumentDuplicator` own native persistence, ownership checks, Elementor document-type synchronization and compensation when a required write fails; the block, theme and popup services keep only what is specific to them and announce changes through `LibraryChanged`.

`TemplateResolver` chooses the template for a location from `ResolverCache`, a rebuildable, non-autoloaded candidate index protected by generation checks and an expiring rebuild lock. A type's `TypeDefinition::$targeting` decides how: `conditions` types (Header, Footer, Single, Archive, Search) need a matching inclusion rule, `location` types (404) take their newest published item; `default_conditions` is what a new item of the type starts with.

A library item's own URL (used by Elementor's editor and previews) answers 404 to anyone who cannot edit it and is always `noindex`.

**Registries describe executable features.** Every library type, loop source, condition, popup rule and popup trigger is registered as a descriptor with its identifier, its parameter schema and its availability. The REST layer validates saved values against those descriptors and the admin UI derives its choices from them, so an extension's type appears everywhere by registering once and a reserved or duplicate identifier is rejected at registration.
