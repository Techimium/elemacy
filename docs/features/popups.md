# Popups

The Popups module front end and its analytics. Part of the map in `docs/ARCHITECTURE.md`.

Matched popups are prepared before the head and footer deadlines and emitted later from the prepared fragment. The frontend engine has explicit per-instance states (closed, opening, open, closing, destroyed) with cancellable transitions, initializes inserted Elementor subtrees exactly once, and a single modal stack owns opening order, Escape, focus return and the shared scroll lock. Escape closes the topmost modal only when its "Close on Esc" is on (the default, as in Elementor Pro); non-modal types never respond to it.

A layer opened above a modal, meaning an element outside its root that comes after it in the document, as Elementor's lightbox, CAPTCHA challenges and date pickers do when appended to `<body>`, keeps its own focus and Escape: the engine skips it in the focus reclaim, the Tab trap and the Escape handler, also when it covers the modal while focus is still inside. While a modal is open, `<html>` carries `elemacy-has-modal` and `--elemacy-popup-top-z`, and `popups.css` lifts `.elementor-lightbox` above it.

## Rationale

**Counter leases.** `add_post_meta(..., true)` is not a unique constraint, so a counter's first creation takes a 30-second database lease and rechecks under it; existing counters increment database-side.

**Editor title and box.** `PopupDocument::register_controls()` calls Elementor's `register_document_controls()`, so a popup has Elementor's Title and Status settings: Elementor's top bar names the document from Title, and without it a new popup showed only "(Draft)". The Style tab's Box section (`elemacy_box_background`, `elemacy_box_color`) starts a popup as a white box with dark text; `popups.css` itself adds no decoration. A Top Bar has no Width control and always spans the screen.
