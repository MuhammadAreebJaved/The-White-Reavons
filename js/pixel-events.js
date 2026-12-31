/*
 * The White Ravens — Centralized Meta (Facebook) Pixel & Event Tracking
 * ---------------------------------------------------------------------
 * SETUP:
 *   1. Paste your numeric Meta Pixel ID into META_PIXEL_ID below.
 *   2. Re-upload this file (js/pixel-events.js) to Hostinger.
 *   3. Test events anytime with ?pixel_debug=1 in the URL (check DevTools Console)
 *      or in Meta Events Manager -> Test Events.
 */
(function () {
    'use strict';

    // === PASTE YOUR META PIXEL ID HERE (digits only) ===
    var META_PIXEL_ID = '1180040837958811';

    var isValidId = /^\d{8,20}$/.test(String(META_PIXEL_ID || '').trim());
    var debugEnabled = false;
    try {
        if (window.location.search.indexOf('pixel_debug=1') !== -1) {
            window.localStorage.setItem('twr_pixel_debug', '1');
        } else if (window.location.search.indexOf('pixel_debug=0') !== -1) {
            window.localStorage.removeItem('twr_pixel_debug');
        }
        debugEnabled = window.localStorage.getItem('twr_pixel_debug') === '1';
    } catch (e) {}

    // Load official Meta Pixel base code only once a real numeric Pixel ID is configured
    if (isValidId && !window.fbq) {
        !function (f, b, e, v, n, t, s) {
            if (f.fbq) return; n = f.fbq = function () {
                n.callMethod ? n.callMethod.apply(n, arguments) : n.queue.push(arguments);
            };
            if (!f._fbq) f._fbq = n; n.push = n; n.loaded = !0; n.version = '2.0';
            n.queue = []; t = b.createElement(e); t.async = !0;
            t.src = v; s = b.getElementsByTagName(e)[0];
            s.parentNode.insertBefore(t, s);
        }(window, document, 'script', 'https://connect.facebook.net/en_US/fbevents.js');
        window.fbq('init', String(META_PIXEL_ID).trim());
    }

    function send(eventName, params, isStandard) {
        var payload = params && typeof params === 'object' ? params : {};
        if (debugEnabled && window.console && console.log) {
            console.log(
                '[TWR Pixel ' + (isStandard ? 'STANDARD' : 'CUSTOM') + '] ' + eventName,
                payload,
                isValidId ? '(SENT)' : '(DRY RUN — set META_PIXEL_ID in js/pixel-events.js)'
            );
        }
        if (isValidId && typeof window.fbq === 'function') {
            try {
                window.fbq(isStandard ? 'track' : 'trackCustom', eventName, payload);
            } catch (e) {}
        }
    }

    // Public helper used by funnel.html and js/contact.js
    window.twrTrack = function (eventName, params, isStandard) {
        send(eventName, params, Boolean(isStandard));
    };

    function getPagePath() {
        return (window.location.pathname || '/').replace(/\.html$/i, '') || '/';
    }

    function trackRouteView() {
        var p = getPagePath();
        send('PageView', { page_path: p, page_title: document.title }, true);

        if (/^\/(project-|performance-marketing)/i.test(p)) {
            send('ViewContent', {
                content_name: document.title.replace(/^The White Ravens\s*-\s*/i, ''),
                content_category: 'Portfolio Project',
                page_path: p
            }, true);
        }
    }

    // Track initial view
    var lastTrackedPath = getPagePath();
    trackRouteView();

    // Track ClaPat AJAX page transitions (history.pushState / popstate)
    var origPushState = window.history && window.history.pushState;
    if (origPushState && !window.__twrPushStateWrapped) {
        window.__twrPushStateWrapped = true;
        window.history.pushState = function () {
            var res = origPushState.apply(this, arguments);
            setTimeout(function () {
                var cur = getPagePath();
                if (cur !== lastTrackedPath) {
                    lastTrackedPath = cur;
                    trackRouteView();
                }
            }, 80);
            return res;
        };
    }
    window.addEventListener('popstate', function () {
        setTimeout(function () {
            var cur = getPagePath();
            if (cur !== lastTrackedPath) {
                lastTrackedPath = cur;
                trackRouteView();
            }
        }, 80);
    });

    // Determine CTA location label cleanly for analytics
    function getCtaLocation(el) {
        if (el.closest('.mobile-cta-item')) return 'mobile_menu';
        if (el.closest('.header-button') || el.classList.contains('header-button') || el.classList.contains('funnel-header-cta')) return 'header';
        if (el.closest('#hero')) return 'hero';
        if (el.closest('#project-nav')) return 'project_nav';
        var p = getPagePath();
        if (p === '/') return 'home_section';
        if (p === '/about') return 'about_section';
        if (/^\/(project-|performance-marketing)/i.test(p)) return 'project_end';
        return 'page_cta';
    }

    // Delegated click tracking (survives AJAX DOM replacements)
    document.addEventListener('click', function (e) {
        var target = e.target;
        if (!target || !target.closest) return;

        // 1. Get Started / Funnel CTA clicks
        var funnelLink = target.closest('a[href="funnel"], a[href="/funnel"], a[href="funnel.html"]');
        if (funnelLink) {
            send('GetStartedClick', {
                location: getCtaLocation(funnelLink),
                label: (funnelLink.textContent || '').trim().replace(/\s+/g, ' ').slice(0, 60),
                page_path: getPagePath()
            }, false);
            return;
        }

        // 2. Copy email button
        if (target.closest('#copy-email')) {
            send('Contact', { method: 'email_copy', page_path: getPagePath() }, true);
            send('ContactClick', { method: 'email_copy', page_path: getPagePath() }, false);
            return;
        }

        var link = target.closest('a[href]');
        if (!link) return;
        var href = (link.getAttribute('href') || '').trim();

        // 3. Phone / email / Instagram clicks
        if (/^tel:/i.test(href)) {
            send('Contact', { method: 'phone', page_path: getPagePath() }, true);
            send('ContactClick', { method: 'phone', page_path: getPagePath() }, false);
        } else if (/^mailto:/i.test(href)) {
            send('Contact', { method: 'email', page_path: getPagePath() }, true);
            send('ContactClick', { method: 'email', page_path: getPagePath() }, false);
        } else if (/instagram\.com/i.test(href)) {
            send('ContactClick', { method: 'instagram', page_path: getPagePath() }, false);
        }
    }, true);
})();
