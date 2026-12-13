/**
 * Loop Carousel and Post Carousel: one Elementor element handler per widget.
 *
 * The slider is always Elementor's own Swiper (elementorFrontend.utils.swiper,
 * declared by both widgets as the `swiper` script and `e-swiper` style), never
 * whatever copy another plugin put on the page. Per-device values switch at
 * the site's Elementor breakpoints, custom and additional ones included.
 * Elementor destroys a widget's previous handler when the editor re-renders
 * it, and the handler stops its slider then, so one slider runs per widget.
 */
(function ($) {
    'use strict';

    var WIDGETS = ['elemacy-loop-carousel', 'elemacy-post-carousel'];

    // Desktop values when a setting is empty; tablet and phone show fewer
    // slides unless set, as Elementor's own carousels do.
    var DESKTOP = { slidesPerView: 3, slidesPerGroup: 1, spaceBetween: 20 };

    function number(value) {
        var parsed = parseInt(value, 10);
        return isNaN(parsed) ? null : parsed;
    }

    /**
     * One device's slider values: the device's own setting, else the next
     * larger device's value (Elementor's responsive inheritance), except the
     * slide count, which falls back to `defaultSlides` when one is given.
     */
    function deviceValues(settings, suffix, larger, defaultSlides) {
        var gap = settings['space_between' + suffix];
        var gapSize = gap && typeof gap === 'object' ? number(gap.size) : null;

        return {
            slidesPerView: number(settings['slides_per_view' + suffix]) || defaultSlides || larger.slidesPerView,
            slidesPerGroup: number(settings['slides_to_scroll' + suffix]) || 1,
            spaceBetween: gapSize !== null ? gapSize : larger.spaceBetween
        };
    }

    /**
     * Swiper breakpoints are minimum widths; Elementor's devices up to
     * desktop are maximum widths. So each device starts one pixel above the
     * next smaller device's value, and desktop starts above the largest one
     * (with default breakpoints: phone 0, tablet 768, desktop 1025).
     */
    function breakpoints(settings) {
        var responsive = elementorFrontend.config.responsive || {};
        var active = responsive.activeBreakpoints || {};
        var desktop = deviceValues(settings, '', DESKTOP);
        var defaults = { mobile: 1, tablet: desktop.slidesPerView === 1 ? 1 : 2 };
        var devices = Object.keys(active).filter(function (name) {
            return active[name].direction === 'max';
        }).sort(function (a, b) {
            return active[b].value - active[a].value;
        });
        var result = {};
        var larger = desktop;

        result[devices.length ? active[devices[0]].value + 1 : 0] = desktop;

        devices.forEach(function (device, index) {
            var next = devices[index + 1];
            var values = deviceValues(settings, '_' + device, larger, defaults[device]);
            result[next ? active[next].value + 1 : 0] = values;
            larger = values;
        });

        if (active.widescreen && active.widescreen.direction === 'min') {
            result[active.widescreen.value] = deviceValues(settings, '_widescreen', desktop);
        }

        return { desktop: desktop, breakpoints: result };
    }

    function mostSlidesPerView(devices) {
        return Math.max.apply(null, Object.keys(devices.breakpoints).map(function (width) {
            return devices.breakpoints[width].slidesPerView;
        }));
    }

    function defineHandler() {
        return class LoopCarouselHandler extends elementorModules.frontend.handlers.Base {
            getDefaultSettings() {
                return {
                    selectors: {
                        carousel: '.elemacy-loop-carousel',
                        next: '.elemacy-swiper-button-next',
                        prev: '.elemacy-swiper-button-prev',
                        dots: '.swiper-pagination'
                    }
                };
            }

            getDefaultElements() {
                var selectors = this.getSettings('selectors');

                // findElement() skips a nested carousel inside one of the slides.
                return {
                    $carousel: this.findElement(selectors.carousel),
                    $next: this.findElement(selectors.next),
                    $prev: this.findElement(selectors.prev),
                    $dots: this.findElement(selectors.dots)
                };
            }

            slideCount() {
                // This carousel's own slides, not those of one nested inside a slide.
                return this.elements.$carousel
                    .children('.swiper-wrapper')
                    .children('.swiper-slide:not(.swiper-slide-duplicate)')
                    .length;
            }

            swiperOptions() {
                var settings = this.getElementSettings();
                var devices = breakpoints(settings);
                var options = {
                    slidesPerView: devices.desktop.slidesPerView,
                    slidesPerGroup: devices.desktop.slidesPerGroup,
                    spaceBetween: devices.desktop.spaceBetween,
                    // A loop fills the view with copies when there are too few slides.
                    loop: settings.loop === 'yes' && this.slideCount() > mostSlidesPerView(devices),
                    speed: number(settings.transition_speed) || 500,
                    breakpoints: devices.breakpoints
                };

                if (settings.autoplay === 'yes') {
                    options.autoplay = {
                        delay: number(settings.autoplay_speed) || 5000,
                        disableOnInteraction: false,
                        pauseOnMouseEnter: settings.pause_on_hover === 'yes'
                    };
                }

                if (this.elements.$next.length && this.elements.$prev.length) {
                    options.navigation = {
                        nextEl: this.elements.$next[0],
                        prevEl: this.elements.$prev[0]
                    };
                }

                if (this.elements.$dots.length) {
                    options.pagination = {
                        el: this.elements.$dots[0],
                        clickable: true,
                        type: 'bullets'
                    };
                }

                return options;
            }

            onInit() {
                super.onInit.apply(this, arguments);

                var $carousel = this.elements && this.elements.$carousel;
                if (!$carousel || !$carousel.length) {
                    return;
                }

                // A slider left on this node by an earlier run of the handler
                // (the same markup hydrated twice) is stopped first.
                var stale = $carousel[0].swiper;
                if (stale && !stale.destroyed) {
                    stale.destroy(true, true);
                }

                var self = this;
                new elementorFrontend.utils.swiper($carousel, this.swiperOptions()).then(function (swiper) {
                    // The editor re-rendered the widget while Swiper loaded.
                    if (self.isDestroyed) {
                        swiper.destroy(true, true);
                        return;
                    }
                    self.swiper = swiper;
                    $carousel.data('swiper', swiper);
                });
            }

            onDestroy() {
                super.onDestroy.apply(this, arguments);
                this.isDestroyed = true;

                if (this.swiper && !this.swiper.destroyed) {
                    this.swiper.destroy(true, true);
                }
                if (this.elements && this.elements.$carousel) {
                    this.elements.$carousel.removeData('swiper');
                }
                this.swiper = null;
            }
        };
    }

    $(window).on('elementor/frontend/init', function () {
        var Handler = defineHandler();

        WIDGETS.forEach(function (widget) {
            elementorFrontend.elementsHandler.attachHandler(widget, Handler);
        });
    });
})(jQuery);
