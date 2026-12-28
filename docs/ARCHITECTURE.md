# Elemacy architecture

Elemacy is an Elementor addon. Elementor owns the editor, the element tree and template rendering; Elemacy adds a template library, display conditions, a theme builder, popups, loop widgets, forms, dynamic tags and custom CSS on top of it, all persisted in native WordPress storage. Elemacy Pro extends Free through published hooks and contracts and never the other way round.

This document is the map; each feature's reasoning lives in `docs/features/` (see Feature guides below). `docs/CONTRACTS.md` lists the identifiers that must never change, `docs/STORAGE.md` the stored shapes, `docs/ELEMENTOR-COMPATIBILITY.md` every Elementor API touched, and `docs/RELEASE.md` how a release is verified.

## Folder map

| Folder | Responsibility | May import |
| --- | --- | --- |
| `src/Core/` | Plugin lifecycle and composition: bootstrap (`Elemacy`), `Module`, `ModuleManager`, `Container`, `Hooks`, providers, constants, migrations, multisite batching, capabilities, cache purging, admin menu and scripts | `Http`, `Elementor`, shared domains, `Support` |
| `src/Http/` | The in-house transport layer: REST `Route`, `AjaxRouter`, request/response objects, middlewares, validation rules, `Sanitizer`, exceptions, resources and result DTOs | `Core\Container`, `Support` |
| `src/Elementor/` | Everything that calls Elementor's PHP API on behalf of the rest of the plugin: template rendering and preparation, classic and atomic CSS, editor preview, previewable documents, query controls, and the compatibility probes and adapters that isolate version-sensitive calls | `Core`, `Http`, shared domains |
| `src/Widgets/` | The always-on widget platform: `BaseWidget`, `WidgetRegistry` (one list from the platform's own `Config/widgets.php`, each active module's `get_widgets()` and `Hooks::WIDGETS_REGISTER_FILTER`), per-widget switches, the Widgets screen, and the general widgets (Site Logo, Nav Menu, Search, ACF Accordion, ACF Icon List, ACF Gallery), one folder each | `Core`, `Http`, `Elementor`, shared domains |
| `src/Loop/` | The loop domain: source contract and registry, loop items and context, render pipeline, pagination security model, placement resolvers, limits | `Core`, `Http`, `Elementor`, `TemplateLibrary`, `Integrations` |
| `src/Conditions/` | Display conditions: registry, evaluator, repository, DTOs, built-in predicates | `Core`, `Http` |
| `src/TemplateLibrary/` | The one library post type and its types, persistence primitives, resolver and cache | `Core`, `Http`, `Conditions` |
| `src/Integrations/` | Optional third-party plugins (ACF today), each behind its own boundary | `Core` |
| `src/Modules/<Feature>/` | Features an administrator can switch off (Theme Builder, Loop Builder, Form Builder, Popups, Dynamic Tags, Custom CSS). Each module is a `Module` holding everything only it uses: its engine, widgets, documents, routes, config and assets | any shared layer, never another module |
| `src/Support/` | Small stateless helpers | nothing above it |
| `src/Config/` | The composition root only: the module list (`modules.php`) and the shared layers' routes (`api.php`) | may name modules |

Inside a module or a shared layer the folders mean the same thing everywhere: `Config/` (routes, AJAX actions, document classes, widget and other declaration lists), `Controllers/` (HTTP handlers), `Services/` (application services), `Requests/` and `Resources/` (HTTP input and output shapes), `DTO/`, `Contracts/` (interfaces), `Exceptions/`, `Middlewares/`, `Documents/` (Elementor documents), `Widgets/` (Elementor widgets, one folder each), `Placeholders/` (Pro placeholders), `Support/` (local helpers), `Views/` and `assets/`.

## Where files go

One rule decides every file's home, the same in Free and Pro, and `php tests/architecture/check.php` (rule 9) rejects any other layout.

```
src/<Layer>/                  shared, always on: code two or more areas use
src/Modules/<Feature>/        switchable feature: everything only it uses
  Config/ Contracts/ Controllers/ DTO/ Documents/ Exceptions/ Middlewares/
  Placeholders/ Requests/ Resources/ Services/ Support/ Views/
  Widgets/<Name>/<Name>.php   one folder per widget: Controls/, helpers, assets/{js,css}/
  assets/{js,css,images}/     the module's own shared sources
src/Widgets/<Name>/<Name>.php the general widgets, same folder shape
src/Config/                   composition root only (modules.php, api.php)
assets/<surface>/{js,css,images}/  assets shared across areas (admin, editor, frontend)
Pro: src/Extensions/<FreeArea>/Pro<FreeArea>.php, same role folders and rules
```

- **Shared or module.** Code goes in a shared layer only when two or more areas (layers, modules, Pro) use it; otherwise it lives in the one module that uses it, engine included. `src/Loop/` is shared because Theme Builder, Popups, Dynamic Tags and Pro use it; the forms engine lives in `Modules/FormBuilder/` because only the Form widget does.
- **Role folders.** One canonical name per role and no synonyms (`Mock`, `Locked`, `views`, `Helpers`, `Utils`, `Interfaces`, `scripts`, `styles`). Folders of PHP are PascalCase; asset folders are exactly `assets`, `js`, `css` and `images`.
- **Suffix decides the folder.** `*Interface` lives in `Contracts/`, `*DTO` in `DTO/`, `*Controller` in `Controllers/`, `*Middleware` in `Middlewares/`, `*Exception` in `Exceptions/`, and those folders hold nothing else.
- **A widget is a folder.** `<Name>/<Name>.php` with its helpers, `Controls/` and its own `assets/js` and `assets/css`. It is listed once, in its owner's `Config/widgets.php`; deleting the folder and the entry removes it. Its asset handles stay `elemacy-<file>` wherever the folder lives.
- **Assets live with their owner.** A widget's in its folder, a module's in the module's `assets/`, an engine's beside the engine (`Modules/FormBuilder/assets/` for `elemacy-form`), and only assets shared across areas in the root `assets/<surface>/`.
- **Declarations live with their owner.** Each list (widgets, documents, routes, conditions, triggers, rules, tags, field types, actions, query resolvers) is in its owner's `Config/`; `src/Config/` holds only the composition root.
- **Pro mirrors Free.** Each extension is `src/Extensions/<Area>/` named after the Free layer or module it extends, with one `Pro<Area>.php` implementing `ExtensionInterface` and listed in `src/Config/extensions.php`. `depends_on()` names the module it needs, or `null` for a shared layer.
- **Pro placeholders.** A Free placeholder (`Placeholders/`) lists a Pro condition, rule or trigger so users see what Pro adds. It declares only an identifier, a label and a settings shape and never contains the feature's logic, which ships only in Pro and supersedes it through the registry (WordPress.org's no-trialware rule).

The rule has no exception list in practice: `$layout_exceptions` in the check is empty, and adding an entry is a decision recorded there.

## Dependency rules

Shared layers never import a feature module. A feature module never imports another module's classes; modules cooperate through the shared layers' contracts and the hooks in `Core\Hooks`. Pro follows the same rule: an extension never imports another extension or any Free module but the one it is named after, and Pro's code outside `Extensions/` and `Config/` imports neither. Only `src/Elementor/`, `src/Widgets/` and the Elementor-instantiated classes inside modules (widgets, documents, dynamic tags, controls) reference Elementor's PHP API, and inside `Modules/FormBuilder/` only its `Widgets/` and `Elementor/` folders do; `Loop`, `Conditions` and `TemplateLibrary` obtain rendering, CSS, preview and capability probes from the Elementor layer. Production source never references planning documents.

`php tests/architecture/check.php` enforces all of this on every push. It has no allowlist: an exception is a violation.

## Boot lifecycle

1. `elemacy.php` loads the autoloader and calls `Elemacy::get_instance()`. The constructor attaches `Core\SiteInstaller`'s hooks (activation, new-site seeding, resumed network seeding), subscribes its own core provider to `Hooks::REGISTER_PROVIDERS_ACTION`, and waits for `plugins_loaded`.
2. `Elemacy::init()` runs once per request. It checks requirements (Elementor present and supported), has `SiteInstaller` seed the site's defaults if missing, fires `REGISTER_PROVIDERS_ACTION` so Free and Pro queue their providers, then runs every provider's `register()` before any provider's `boot()`. Booting at most once is the composition root's job, not the provider's: `init()` runs once, so a provider does not defend itself against a second call and an add-on's provider is correct by default. Two instances of one provider class are two contributions and each boots. `Elemacy` itself only connects the parts; what Core attaches to WordPress (admin menu, REST/AJAX routes, library types, assets, Elementor integration) lives in the bootstraps `Core\Providers\CoreServiceProvider::boot()` creates.
3. `Core\ModuleLoader` loads modules into the container-shared `ModuleManager`: it registers the shared `ModuleCatalog`'s modules, fires `Hooks::REGISTER_MODULES_ACTION` for add-on modules, then calls `ModuleManager::init_modules()`. That resolves each module's state from the stored preferences, runs every active module's `register()` before any module's `boot()`, then each module's routes and assets. A module is a service provider with an identity: `register()` binds what it shares, `boot()` attaches its hooks. `Elemacy::get_module_manager()` returns the same shared manager (empty before `init()`), and `ModuleManager` is never bound in a provider, because a binding made during `init()` would replace an instance a caller already holds.
4. Which modules are active is owned by the modules and the administrator: `elemacy_active_modules` stores only explicit `slug => bool` choices, and a module with no recorded choice follows its own `Module::is_default_active()`, so a default-active module added by a later release reaches existing sites. Seeding stores no choices. A stored list of slugs (the pre-release shape) reads as exactly that active set. Once released, a module's declared default is frozen: flipping it changes every site that never toggled it. `Core\ModuleCatalog` enumerates the plugin's own modules for `ModuleLoader`; it reads `src/Config/modules.php` with a plain `require` and caches the instantiated modules, because `require_once` would hand a second reader `true` instead of the array.
5. Site setup runs where the bootstrap does not: the activation request and `plugins_loaded@1` happen before any provider registers. `SiteInstaller` and everything it takes are therefore built by container auto-wiring alone and are never bound in a provider.
6. Registrations that need translated labels (library types, admin menus, data sources, placement resolvers) hook `init`; anything an add-on contributes hooks `Hooks::LOADED_ACTION` or a domain registration action, all of which fire after every module has booted.

Pro follows the same shape: `ElemacyPro` subscribes a provider to `REGISTER_PROVIDERS_ACTION`, and its extensions register into Free's registries on `LOADED_ACTION` whenever the Free module they extend is active. Pro's license covers updates and support; no feature depends on it.

## Composition and injection

`Core\Container` is a small reflection container with explicit bindings. `make()` builds a fresh object, `singleton()` a shared one, and `bind()` registers a factory with a shared or fresh lifetime. Constructor parameters are auto-wired by class type; a required built-in parameter needs a factory, because scalar configuration belongs to a binding, not to reflection.

The rules:

- A service (anything with dependencies, shared state, or a lifetime worth controlling) is obtained from the container with `make()` or `singleton()`, not `new`, so a provider's `register()` can override it with `bind()`. Providers build their bootstraps this way too (`$container->make(X::class)->register_hooks()`). Value objects, DTOs, and classes Elementor or WordPress instantiate are still built with `new`.
- Anything the container builds (controllers, application services) declares its dependencies as required constructor parameters. No `?Dependency $x = null` defaults there: auto-wiring resolves a class-typed parameter even when it has a default, so the default never applies.
- Some classes default a collaborator in their constructor (`?Collaborator $x = null`, then `?? new Collaborator()` or `?? Registry::instance()`) so tests can pass a stand-in: `TemplateRenderer`, `ClassicCssRenderer`, `AtomicStylesRenderer` and the `Elementor/Compatibility` adapters, which callers build with `new`; `TemplateResolver` and `ConditionEvaluator`, which the container binds to their `::instance()`; and `LibraryRepository`, whose `TypeRegistry` the container binds to the live registry. None of them is an override point. Promote one to a container service with required parameters before documenting it as overridable.
- Anything documented as overridable through the container is a public contract: keep its class name and behavior stable.
- Every process-wide registry keeps its `::instance()` accessor for hook callbacks and is also bound in the container by the layer or module that owns it, so a container-built service always receives the populated singleton and never a fresh empty copy.
- Each service an add-on may use is published as a small interface in its area's `Contracts/` folder and bound, by the provider that owns the service, to that same live instance. `ContainerInterface` binds to the container itself. Add-ons build on these interfaces and the documented hooks (`docs/CONTRACTS.md` § PHP extension contract); the implementations stay free to change.
- A shared registry accepts a real implementation superseding a Pro placeholder, and rejects the reverse. Free ships placeholders for the identifiers Pro implements; Pro registers after Free, so the real one wins. A placeholder arriving after a real implementation can only downgrade a live feature, so `Core\Capabilities\RegistryIdentifierGuard` refuses it rather than trusting registration order.
- `Container::instance()` is reached for only inside classes that Elementor or WordPress instantiate (widgets, documents, dynamic tags, hook callbacks) and inside bootstrap. Application services never locate their own dependencies.
- Route and AJAX handlers are resolved through the container lazily, inside the transport error boundary.

## Architecture rules

`php tests/architecture/check.php` runs these numbered rules on every push, with no allowlist. The numbers are cited from code, tests and docs, so they stay stable.

1. Layering: shared layers never import a module, and a module never imports another module. A Pro extension likewise reaches only its own area.
2. Only `src/Elementor/`, `src/Widgets/` and Elementor-instantiated module classes touch Elementor's PHP API (Form Builder: only `Widgets/` and `Elementor/`).
3. Production source and shipped assets never reference planning artifacts.
4. Every persisted identifier is still declared, or a migration names its rename.
5. No retired public popup or form name appears in shipped source.
6. Every REST route and URL is versioned (`elemacy/v1/...`).
7. Every widget type is `elemacy-` plus lowercase hyphenated words.
8. PHP extension contract: interfaces live in `Contracts/`, every Free class Pro names exists and is pinned in `tests/architecture/pro-uses.php`, and every pinned class stays declared (`docs/CONTRACTS.md` § PHP extension contract).
9. One layout for Free and Pro (§ Where files go).
10. One admin contract version in `AdminScripts` and `src-react/contract/package.json`.
11. The shared loop engine names no concrete widget type.
12. Every declaration and Elemacy hook in shipped PHP has a docblock with a summary and `@since`.

The check also enforces the PHP 7.4 syntax floor and dynamic-tag naming; those carry no number.

## Feature guides

Everything feature-specific lives in `docs/features/`, one file per area.

| File | Covers |
| --- | --- |
| `features/elementor-boundary.md` | Template rendering and preparation, capability probes |
| `features/template-library.md` | The library post type, types, resolver, registries |
| `features/conditions.md` | Condition matching, template precedence, search conditions, picker resolvers |
| `features/loop-builder.md` | Loop engine, sources, signed pagination, Post widgets, nested loops |
| `features/theme-builder.md` | Native chrome replacement, theme adapters, archive preview |
| `features/popups.md` | Popup front end and analytics |
| `features/form-builder.md` | Form module layout, submission pipeline, extension points |
| `features/transport.md` | REST and AJAX authorization |
| `features/free-and-pro.md` | The Pro seam and the admin bridge contract |
| `features/caches-and-schema.md` | Request caches, per-request reset, setup and migrations |
| `features/integrations.md` | ACF |

## Invariants

- Persisted identifiers (post type, meta keys, option keys, widget names, source keys, document types, hook names, REST and AJAX action names) are listed in `docs/CONTRACTS.md` and never renamed by a code move.
- Hook names live in `Core\Hooks`; no raw hook string in a consumer.
- No custom tables. Every stored shape is documented in `docs/STORAGE.md` and changes only through a migration step.
- Release archives are staged from an explicit manifest with production autoload metadata, verified file by file, and installed into a clean WordPress before publication; unshipped code is not on the release branch.
- Uninstall deletes only plugin-owned data, through native deletion in bounded batches per site, and never schedules future work. Each plugin's `uninstall.php` runs without either bootstrap or the Composer autoloader, so it loads `Multisite\SiteBatchIterator` by path — which is why that class stays dependency-free (a plain array return, no DTO) and why Pro keeps its own copy rather than referencing Free's.
- Every phase of a release runs the full gate in `docs/RELEASE.md`.
