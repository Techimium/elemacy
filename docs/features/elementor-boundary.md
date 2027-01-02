# The Elementor boundary

How Elemacy renders foreign documents and isolates version-sensitive Elementor calls. Part of the map in `docs/ARCHITECTURE.md`.

`Elementor\Rendering\TemplateRenderer` renders a foreign document (a header, footer, popup or loop item) wherever it is needed. `prepare()` renders once per (document, context, placement) early in the request, at `wp_enqueue_scripts`, so the widgets inside can queue their scripts and styles before WordPress prints them, and caches the fragment for the actual output position. It snapshots and restores `$post`, `$wp_query`, Elementor's document stack, the editor flag and the output-buffer depth, because Elementor's own pipeline restores none of them when a widget throws.

`Elementor\Compatibility\Capabilities` is the single place that asks whether the installed Elementor exposes an internal class; the adapters beside it own the version-sensitive calls behind those probes, so a future Elementor change is absorbed in one file rather than several. The supported range is verified by CI against the minimum and current versions and recorded in `docs/ELEMENTOR-COMPATIBILITY.md`.

Classic CSS and atomic CSS are separate renderers; classic dynamic CSS never depends on the optional atomic traversal being present.

## Rationale

**Early preparation restores ambient state.** Elementor nests several output buffers with no `finally`; a widget that throws mid-render leaves them open and silently swallows the rest of the page. `TemplateRenderer` discards buffers back to the depth it saw before rendering and pops the document stack until it matches the snapshot, bounded so a corrupted stack cannot hang the request. `prepare()` then logs the failure and returns an empty fragment; `render()` restores the same state and lets the error reach its caller.
**Elementor capability probes.** A `true` from `Capabilities` only means the class exists; the adapters own the calls whose shape a future Elementor version could change, and the CI matrix is the evidence that they still behave.
