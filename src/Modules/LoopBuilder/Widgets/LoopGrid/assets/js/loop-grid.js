(function ($) {
    'use strict';

    /**
     * The in-place paginated list a widget printed itself. A list's items can
     * hold other lists, each with its own widget, so a match belongs to the
     * widget only when that widget is the closest one around it. For the same
     * reason everything below reaches a list's items and pagination as its
     * direct children, never by searching inside it.
     */
    function ownContainer($scope) {
        return $scope.find('.elemacy-ajax-pagination').filter(function () {
            return $(this).closest('[data-widget_type]')[0] === $scope[0];
        }).first();
    }

    // Links of the list the handler is bound to, for delegated clicks.
    var OWN_PAGE_LINK = '> .elemacy-pagination a.page-numbers';

    /**
     * What both numbered-pagination transports do around a page change, so a
     * keyboard or screen-reader visitor gets the same result from either: the
     * loop is marked busy while the page loads, and once the new page is in,
     * focus moves to its first item (never left on the body when the clicked
     * link is replaced) and the view returns to the loop, instantly for a
     * visitor who prefers reduced motion.
     */
    var PageSwap = {
        busy: function (container, busy) {
            if (busy) {
                container.setAttribute('aria-busy', 'true');
                container.classList.add('elemacy-is-loading');
            } else {
                container.removeAttribute('aria-busy');
                container.classList.remove('elemacy-is-loading');
            }
        },

        // The first item of the page just shown, or the list itself when the
        // page has none.
        firstItem: function (container) {
            var grid = container.querySelector('.elemacy-loop-grid');
            if (!grid) {
                return null;
            }
            var children = grid.children;
            for (var i = 0; i < children.length; i++) {
                if (!/^(STYLE|SCRIPT|LINK|TEMPLATE)$/.test(children[i].tagName)) {
                    return children[i];
                }
            }
            return grid;
        },

        after: function (container) {
            var target = PageSwap.firstItem(container);
            if (target) {
                if (!target.hasAttribute('tabindex')) {
                    target.setAttribute('tabindex', '-1');
                }
                target.focus({ preventScroll: true });
            }

            var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            var top = container.getBoundingClientRect().top + window.pageYOffset - 80; // Room for a sticky header.
            window.scrollTo({ top: Math.max(0, top), behavior: reduce ? 'auto' : 'smooth' });
        }
    };

    /**
     * Page-URL pagination (Current Query).
     *
     * A Current Query loop's pages are the host page's own paginated URLs, so
     * the browser fetches the clicked link's URL, finds each page-mode loop in
     * the returned document by its stable identity, and swaps it in place.
     * WordPress builds every page's query itself: nothing is rebuilt or sent
     * to a loop endpoint. Any failure falls back to a normal page load.
     */
    var PageMode = (function () {
        var SELECTOR = '.elemacy-ajax-pagination[data-elemacy-loop-mode="page"]';
        var controller = null;
        var currentUrl = null;
        var bound = false;

        function stripHash(url) {
            return String(url).split('#')[0];
        }

        function sameOrigin(url) {
            try {
                return new URL(url, window.location.href).origin === window.location.origin;
            } catch (e) {
                return false;
            }
        }

        function supported() {
            return !!(window.fetch && window.DOMParser && window.URL && window.history && window.history.pushState);
        }

        function containers(root) {
            return Array.prototype.slice.call(root.querySelectorAll(SELECTOR));
        }

        function findById(root, id) {
            var nodes = containers(root);
            for (var i = 0; i < nodes.length; i++) {
                if (nodes[i].getAttribute('data-elemacy-loop-id') === id) {
                    return nodes[i];
                }
            }
            return null;
        }

        function setBusy(busy) {
            containers(document).forEach(function (node) {
                PageSwap.busy(node, busy);
            });
        }

        // Replaces one live loop's items and pagination with the fetched
        // document's copy of the same loop. False when either side lacks the
        // loop's grid, so the caller falls back to a normal page load.
        function swap(live, fetched) {
            var liveGrid = live.querySelector('.elemacy-loop-grid');
            var fetchedGrid = fetched.querySelector('.elemacy-loop-grid');
            if (!liveGrid || !fetchedGrid) {
                return false;
            }

            $(liveGrid).html(fetchedGrid.innerHTML);

            var livePagination = live.querySelector(':scope > .elemacy-pagination');
            var fetchedPagination = fetched.querySelector(':scope > .elemacy-pagination');
            if (fetchedPagination) {
                var copy = document.importNode(fetchedPagination, true);
                if (livePagination) {
                    livePagination.parentNode.replaceChild(copy, livePagination);
                } else {
                    live.appendChild(copy);
                }
            } else if (livePagination) {
                livePagination.parentNode.removeChild(livePagination);
            }

            // The grid node is the same across swaps, so release() first: the
            // lifecycle adapter otherwise skips an already-seen subtree.
            if (window.elemacyElementorLifecycle) {
                window.elemacyElementorLifecycle.release(liveGrid);
                window.elemacyElementorLifecycle.hydrate(liveGrid);
            }

            return true;
        }

        function load(url, options) {
            options = options || {};

            if (controller) {
                controller.abort();
            }
            controller = window.AbortController ? new AbortController() : null;
            var mine = controller;

            setBusy(true);

            fetch(url, {
                credentials: 'same-origin',
                headers: { Accept: 'text/html' },
                signal: mine ? mine.signal : undefined
            }).then(function (response) {
                // A failing status (404 past the last page) or a redirect
                // off-site is not something to splice in: let the browser load it.
                if (!response.ok || !sameOrigin(response.url || url)) {
                    throw new Error('elemacy-loop-fallback');
                }
                return response.text().then(function (html) {
                    return { html: html, url: response.url || url };
                });
            }).then(function (result) {
                // A newer request took over while this one was in flight.
                if (mine !== controller) {
                    return;
                }
                var doc = new DOMParser().parseFromString(result.html, 'text/html');
                var lives = containers(document);
                var swapped = [];

                for (var i = 0; i < lives.length; i++) {
                    var fetched = findById(doc, lives[i].getAttribute('data-elemacy-loop-id'));
                    if (!fetched || !swap(lives[i], fetched)) {
                        throw new Error('elemacy-loop-fallback');
                    }
                    swapped.push(lives[i]);
                }

                if (options.push !== false && stripHash(result.url) !== stripHash(window.location.href)) {
                    window.history.pushState({ elemacyLoop: true }, '', result.url);
                }
                currentUrl = stripHash(window.location.href);

                if (doc.title) {
                    document.title = doc.title;
                }

                setBusy(false);

                if (options.focus && swapped.length) {
                    PageSwap.after(swapped[0]);
                }
            }).catch(function (error) {
                if (error && error.name === 'AbortError') {
                    // Superseded by a newer request, which owns the busy state.
                    return;
                }
                setBusy(false);
                window.location.assign(url);
            });
        }

        function onClick(event) {
            // Leave new-tab / new-window gestures to the browser.
            if (event.which > 1 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                return;
            }

            var href = this.href;
            if (!href || !sameOrigin(href)) {
                return;
            }

            event.preventDefault();
            load(href, { push: true, focus: true });
        }

        function bindHistory() {
            if (bound) {
                return;
            }
            bound = true;
            currentUrl = stripHash(window.location.href);

            window.addEventListener('popstate', function () {
                var url = stripHash(window.location.href);
                if (url === currentUrl || !containers(document).length) {
                    return;
                }
                load(window.location.href, { push: false, focus: false });
            });
        }

        return {
            init: function ($container) {
                // Without fetch/History the links simply navigate; in the
                // editor preview they must not be hijacked.
                if (!supported() || elementorFrontend.isEditMode()) {
                    return;
                }
                bindHistory();
                $container.off('click.elemacyLoopPage').on('click.elemacyLoopPage', OWN_PAGE_LINK, onClick);
            }
        };
    })();

    /**
     * Loop Grid Frontend Script
     * Handles the AJAX pagination logic for the loop grid widget.
     */
    var WidgetLoopGridHandler = function ($scope, $) {
        var $targetContainer = ownContainer($scope);

        // If AJAX pagination is not enabled for this widget, do nothing
        if (!$targetContainer.length) {
            return;
        }

        // Load More and Infinite Scroll append pages; loop-incremental.js owns them.
        var paginationStyle = $targetContainer.attr('data-elemacy-loop-style');
        if (paginationStyle === 'load_more' || paginationStyle === 'infinite_scroll') {
            return;
        }

        // Current Query paginates by the page's own URLs, not the loop endpoint.
        if ($targetContainer.attr('data-elemacy-loop-mode') === 'page') {
            PageMode.init($targetContainer);
            return;
        }

        var $loopGrid = $targetContainer.children('.elemacy-loop-grid');
        var requestRaw = $targetContainer.attr('data-elemacy-loop-request');
        var paginateBase = $targetContainer.attr('data-elemacy-loop-base') || '';
        var pageArg = $targetContainer.attr('data-elemacy-loop-page-arg') || '';
        var singular = $targetContainer.attr('data-elemacy-loop-singular') === '1';

        if (!requestRaw || !window.elemacyLoopConfig) {
            return;
        }

        var baseRequest;
        try {
            baseRequest = JSON.parse(requestRaw);
        } catch (e) {
            return;
        }

        // The page a pagination link leads to, read the way the server built
        // it: the widget's own argument, the site's `/page/N/` or `?paged=N`,
        // or a singular page's own `/slug/N/` or `?page=N`. A link with none
        // of them is page one, the clean URL.
        function pageFromLink(href) {
            var url;
            try {
                url = new URL(href, window.location.href);
            } catch (e) {
                return 1;
            }

            var match;
            if (pageArg) {
                match = (url.searchParams.get(pageArg) || '').match(/^\d+$/);
            } else {
                match = url.pathname.match(/\/page\/(\d+)/)
                    || (url.search.match(/[?&]paged=(\d+)/))
                    || (singular && (url.search.match(/[?&]page=(\d+)/) || url.pathname.match(/\/(\d+)\/?$/)));
                match = match ? [match[1]] : null;
            }

            return match ? Math.max(1, parseInt(match[match.length > 1 ? 1 : 0], 10)) : 1;
        }

        // The link was only intercepted to swap the items in place, so a
        // failed request ends in the ordinary page load the link always was
        // (never inside the editor preview, which must not navigate away).
        function followLink(href) {
            if (!elementorFrontend.isEditMode()) {
                window.location.assign(href);
            }
        }

        // The page request still on its way, if any.
        var pageRequest = null;

        // Delegate pagination clicks
        $targetContainer.on('click.elemacyLoopGrid', OWN_PAGE_LINK, function (e) {
            e.preventDefault();

            var $btn = $(this);
            var href = $btn.attr('href');
            if (!href) return;

            // The page is the widget's own page argument; page one is the
            // link with no argument at all.
            var paged = pageFromLink(href);

            // Only the latest click counts. Cancelled before the list is
            // marked busy, because a cancelled request clears that mark.
            if (pageRequest) {
                pageRequest.abort();
            }

            PageSwap.busy($targetContainer[0], true);

            var requestPayload = $.extend({}, baseRequest, { page: paged });

            pageRequest = $.ajax({
                url: window.elemacyLoopConfig.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'elemacy_loop_builder_pagination',
                    request: JSON.stringify(requestPayload),
                    paginate_base: paginateBase,
                    // The page's URL parameters, which the loaded items read (none past 2 KB).
                    query: window.location.search.length <= 2048 ? window.location.search : ''
                },
                success: function (response) {
                    if (response.success && response.data) {

                        // Update grid items
                        if (response.data.items) {
                            $loopGrid.html(response.data.items);
                        }

                        // Update or replace pagination HTML
                        var $oldPagination = $targetContainer.children('.elemacy-pagination');
                        if (response.data.pagination) {
                            if ($oldPagination.length) {
                                $oldPagination.replaceWith(response.data.pagination);
                            } else {
                                $targetContainer.append(response.data.pagination);
                            }
                        } else {
                            $oldPagination.remove();
                        }

                        // Re-initialize any Elementor elements inside the grid that just
                        // loaded, through the shared lifecycle adapter rather than a second
                        // copy of this widget-handler-initialization loop. $loopGrid[0] is the SAME container node across every
                        // pagination click (.html() replaces its inner content, not the
                        // node itself), so release() first is required: without it, the
                        // adapter's own "never initialize an already-seen subtree twice"
                        // guard (needed for a reopened popup) would silently skip
                        // hydrating every pagination response after the first.
                        if (window.elemacyElementorLifecycle) {
                            window.elemacyElementorLifecycle.release($loopGrid[0]);
                            window.elemacyElementorLifecycle.hydrate($loopGrid[0]);
                        }

                        PageSwap.busy($targetContainer[0], false);
                        PageSwap.after($targetContainer[0]);

                    } else {
                        // Any unsuccessful answer (including a stale definition on
                        // a cached page) is recovered by loading the real link.
                        followLink(href);
                        if (elementorFrontend.isEditMode()) {
                            console.error('Elemacy Loop AJAX Error:', response.data);
                        } else {
                            console.error('Elemacy: loop pagination failed.');
                        }
                    }
                },
                error: function (xhr, status, error) {
                    // Replaced by a newer click, which shows its own page.
                    if (status === 'abort') {
                        return;
                    }

                    followLink(href);
                    if (elementorFrontend.isEditMode()) {
                        console.error('Elemacy Loop AJAX Request Failed:', error);
                    } else {
                        console.error('Elemacy: loop pagination request failed.');
                    }
                },
                complete: function () {
                    PageSwap.busy($targetContainer[0], false);
                }
            });
        });
    };

    window.elemacyLoop = window.elemacyLoop || {};
    window.elemacyLoop.ownContainer = ownContainer;
    window.elemacyLoop.pagination = WidgetLoopGridHandler;

    $(window).on('elementor/frontend/init', function () {
        elementorFrontend.hooks.addAction('frontend/element_ready/elemacy-loop-grid.default', WidgetLoopGridHandler);
    });
})(jQuery);
