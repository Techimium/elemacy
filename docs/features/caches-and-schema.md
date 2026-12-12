# Caches and schema

Request-level caches, the per-request reset, and site setup and migrations. Part of the map in `docs/ARCHITECTURE.md`.

Request-level caches (matched popups, resolved templates, display settings) reset on library changes and on `switch_blog`.

**One page render is one request, even in a long-running process.** The caches the rendering pipeline keeps for a page — prepared foreign-document fragments (`TemplateRenderer`), loop base-style markers (`LoopItemStyles`), resolved templates (`TemplateResolver`), the render-once guard for header and footer (`ThemeBuilderManager`), matched popups (`PopupManager`), registered asset ids (`TemplateAssetsRegistrar`) and form instance counts (`Modules\FormBuilder\Rendering\FormRenderer`) — each register a reset with `Core\RequestState`.

It flushes them as the first callback on `wp`, which `WP::main()` fires once per page after the main query exists and before anything resolves or prepares a template. The fragment, style-marker and resolution caches also key every entry by the acting blog id, so a site never reads another site's entry and a `switch_to_blog()` round trip keeps the current site's.

`RequestState` is the entry point for anything that renders outside `WP::main()`: a WP-CLI command or batch job that renders several pages, or a test harness, calls `RequestState::flush()` before each page. A new request-scoped cache calls `RequestState::register()` from the code that owns it; a cache that does not register outlives its page in every such process. `elemacy_db_version` records the release last seen; `elemacy_schema_version` records completed data migrations and only `Migrator::run()` advances it, one completed step at a time, resumable and never lowered on downgrade. Pro owns `elemacy_pro_schema_version` independently.

A step that throws is written to the error log and the request carries on; the lock is kept, so the step is retried once it expires (`Migrator::LOCK_TTL`, five minutes). A fatal error PHP cannot catch, such as running out of time or memory, breaks the request that was running the step; while the step keeps failing that way, one request breaks each time the lock expires and the others load. Every step starts with a full lock. A step that outlives it can be started by another request while the first is still running it, so long work returns `false` and continues in batches.

## Rationale

**Bounded network seeding.** Network activation seeds sites in batches of 100 and records a network-wide offset; ordinary requests resume the job and a site that is somehow still unseeded seeds itself on its first real visit. An unbounded loop over every site could exceed one request's execution time.
**One init per request.** `Elemacy::init()` guards the whole bootstrap, not only the provider phase, because provider subscribers construct a fresh provider instance every time they run; a second `do_action` would boot a brand-new instance regardless of the old one's own guard.
**Container lifetimes.** `make()` requesting freshness never overrides an explicit shared binding, and nested dependencies resolve as shared unless they have their own fresh binding, so a service never receives two copies of a registry by accident. Cycle detection is instance state so a cycle reached through a bound factory is caught exactly like one reached through reflection.
