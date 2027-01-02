(function ($) {
    'use strict';

    const SKIN_CLASS = 'elemacy-search-form--skin-full_screen';
    const OPEN_CLASS = 'is-open';
    const BODY_LOCK_CLASS = 'elemacy-search-form-is-open';
    const FOCUSABLE = [
        'a[href]',
        'button:not([disabled])',
        'input:not([disabled]):not([type="hidden"])',
        'select:not([disabled])',
        'textarea:not([disabled])',
        '[tabindex]:not([tabindex="-1"])',
    ].join(',');

    $(window).on('elementor/frontend/init', () => {
        const Base = elementorModules.frontend.handlers.Base;

        /**
         * The full-screen skin: the toggle opens an overlay that behaves as a
         * modal dialog. The skin class lives on the widget wrapper (Elementor's
         * `prefix_class`), so the open class goes there too. The classic and
         * minimal skins submit natively and need no script.
         */
        const SearchHandler = Base.extend({
            onInit(...args) {
                Base.prototype.onInit.apply(this, args);

                const widget = this.$element[0];

                this.toggle = widget.querySelector('.elemacy-search-form__toggle');
                this.container = widget.querySelector('.elemacy-search-form__container');
                this.input = widget.querySelector('.elemacy-search-form__input');
                this.lastFocused = null;

                if (!widget.classList.contains(SKIN_CLASS) || !this.toggle || !this.container) {
                    return;
                }

                this.abort = new AbortController();
                this.listen = this.listener(widget);
                const listen = this.listen;
                const closeButton = widget.querySelector('.elemacy-search-form__close');

                listen(this.toggle, 'click', (event) => this.open(event));

                if (closeButton) {
                    listen(closeButton, 'click', (event) => this.close(event));
                }

                // A press on the dimmed backdrop itself, not on what it holds.
                listen(this.container, 'mousedown', (event) => {
                    if (event.target === this.container) {
                        this.close(event);
                    }
                });
            },

            onDestroy(...args) {
                this.teardown();
                Base.prototype.onDestroy.apply(this, args);
            },

            /**
             * Adds listeners this instance owns. A listener that fires after the
             * editor has replaced the widget's element tears the instance down
             * instead, so re-renders never accumulate listeners.
             */
            listener(widget) {
                return (target, type, callback, signal) => {
                    target.addEventListener(type, (event) => {
                        if (!widget.isConnected) {
                            this.teardown();

                            return;
                        }

                        callback(event);
                    }, { signal: signal || this.abort.signal });
                };
            },

            teardown() {
                this.stopKeys();

                if (this.abort) {
                    this.abort.abort();
                    this.abort = null;
                }

                if (this.isOpen()) {
                    document.body.classList.remove(BODY_LOCK_CLASS);
                }
            },

            /** The page-level key listener exists only while the overlay is open. */
            startKeys() {
                this.stopKeys();
                this.keys = new AbortController();
                this.listen(document, 'keydown', (event) => this.onKeydown(event), this.keys.signal);
            },

            stopKeys() {
                if (this.keys) {
                    this.keys.abort();
                    this.keys = null;
                }
            },

            isOpen() {
                return this.$element[0].classList.contains(OPEN_CLASS);
            },

            open(event) {
                event.preventDefault();

                if (this.isOpen()) {
                    return;
                }

                this.lastFocused = document.activeElement;
                this.$element[0].classList.add(OPEN_CLASS);
                this.toggle.setAttribute('aria-expanded', 'true');
                document.body.classList.add(BODY_LOCK_CLASS);
                this.startKeys();

                // CSS makes the overlay visible at once on open, so focus works synchronously.
                if (this.input) {
                    this.input.focus();
                }

                // Fallback for themes that delay visibility: retry on the next
                // frame, and once the overlay has faded in.
                const retry = () => {
                    if (this.input && this.isOpen() && document.activeElement !== this.input) {
                        this.input.focus();
                    }
                };
                window.requestAnimationFrame(retry);
                window.setTimeout(retry, 350);
            },

            close(event) {
                if (!this.isOpen()) {
                    return;
                }

                event.preventDefault();
                this.$element[0].classList.remove(OPEN_CLASS);
                this.toggle.setAttribute('aria-expanded', 'false');
                document.body.classList.remove(BODY_LOCK_CLASS);
                this.stopKeys();

                const returnTo = this.lastFocused && this.lastFocused.isConnected ? this.lastFocused : this.toggle;
                returnTo.focus();
            },

            /** Escape closes the overlay; Tab stays inside it while it is open. */
            onKeydown(event) {
                if (!this.isOpen()) {
                    return;
                }

                if ('Escape' === event.key) {
                    this.close(event);

                    return;
                }

                if ('Tab' !== event.key) {
                    return;
                }

                const stops = Array.from(this.container.querySelectorAll(FOCUSABLE))
                    .filter((element) => element.getClientRects().length > 0);

                if (!stops.length) {
                    event.preventDefault();

                    return;
                }

                const first = stops[0];
                const last = stops[stops.length - 1];
                const active = document.activeElement;

                if (!this.container.contains(active)) {
                    event.preventDefault();
                    first.focus();
                } else if (event.shiftKey && active === first) {
                    event.preventDefault();
                    last.focus();
                } else if (!event.shiftKey && active === last) {
                    event.preventDefault();
                    first.focus();
                }
            },
        });

        elementorFrontend.elementsHandler.attachHandler('elemacy-search', SearchHandler);
    });
})(jQuery);
