/*
 * The "analytics" category of the cookie banner (exp-cookie-consent.js, row data-exp-cc-category="analytics" in eZpedia's ezpedia/cookie_consent.tpl, in exp2027's
 * parts/cookie_consent.tpl, label "Statistics (Google Analytics, Scarf)"), owner 2026-12-16.
 *
 * The pagelayout keeps both statistics tags inert until the visitor agrees:
 * - <template id="exp-deferred-gtag">: the script elements bc_ga_urchin() prints (Google's tag and the
 *   extension's gtag configuration with data-bc-ga-id);
 * - <template id="exp-scarf-pixel">: the Scarf usage pixel (one image request, no cookie).
 * A template's content is never requested, so nothing goes to Google or Scarf before a choice, after "Reject all"
 * or after a withdrawal.
 *
 * Accepted ("Accept all", the switch under Settings, or the stored choice on a later page): Consent Mode defaults
 * (statistics granted, advertising denied), then the scripts are copied in once, in order, and the pixel once.
 * Withdrawn (the footer's "Cookie settings"): Consent Mode denied, Google's opt-out switch set for every measurement
 * id, Google's cookies (_ga, _ga_<id>, _gid, _gat*) deleted; the next page loads neither.
 * window.expScarfPixelConsent() stays available for other banners.
 */
(function () {
    'use strict';

    var NAME = 'analytics';
    var GOOGLE_COOKIE = /^(_ga|_ga_[A-Za-z0-9_-]+|_gid|_gat[A-Za-z0-9_-]*)$/;
    var gtagHolder = document.getElementById('exp-deferred-gtag');
    var scarfHolder = document.getElementById('exp-scarf-pixel');
    if (!gtagHolder && !scarfHolder) {
        return;
    }

    var loaded = false;
    var scarfShown = false;
    var granted = false;
    var disabled = [];

    function gtag() {
        window.dataLayer.push(arguments);
    }

    function configuredIds() {
        var ids = [];
        if (gtagHolder && gtagHolder.content) {
            Array.prototype.forEach.call(gtagHolder.content.querySelectorAll('script'), function (script) {
                var id = script.getAttribute('data-bc-ga-id');
                var match = /[?&]id=([A-Za-z0-9-]+)/.exec(script.getAttribute('src') || '');
                if (id) { ids.push(id); }
                if (match) { ids.push(match[1]); }
            });
        }
        return ids;
    }

    function showScarfPixel() {
        if (scarfShown || !scarfHolder || !scarfHolder.content) {
            return;
        }
        scarfShown = true;
        document.body.appendChild(document.importNode(scarfHolder.content, true));
    }
    window.expScarfPixelConsent = showScarfPixel;

    function startGoogle() {
        if (!gtagHolder || !gtagHolder.content) {
            return;
        }
        window.dataLayer = window.dataLayer || [];
        gtag('consent', 'default', {
            analytics_storage: 'granted',
            ad_storage: 'denied',
            ad_user_data: 'denied',
            ad_personalization: 'denied'
        });
        Array.prototype.forEach.call(gtagHolder.content.querySelectorAll('script'), function (inert) {
            var script = document.createElement('script');
            Array.prototype.forEach.call(inert.attributes, function (a) { script.setAttribute(a.name, a.value); });
            if (!inert.hasAttribute('async')) { script.async = false; }
            if (inert.textContent) { script.textContent = inert.textContent; }
            document.body.appendChild(script);
        });
    }

    function load() {
        granted = true;
        disabled.splice(0).forEach(function (id) {
            window['ga-disable-' + id] = false;
        });
        showScarfPixel();
        if (loaded) {
            if (window.dataLayer) { gtag('consent', 'update', { analytics_storage: 'granted' }); }
            return;
        }
        loaded = true;
        startGoogle();
    }

    function cookieNames() {
        return (document.cookie || '').split(';').map(function (part) {
            return part.replace(/^\s+/, '').split('=')[0];
        });
    }

    /* Each cookie is expired on this host and on every parent domain, where gtag puts it (cookie_domain auto). */
    function dropGoogleCookies() {
        var names = cookieNames().filter(function (name) { return GOOGLE_COOKIE.test(name); });
        var labels = window.location.hostname.split('.');
        var domains = [''];
        for (var i = 0; i < labels.length - 1; i++) {
            domains.push('; Domain=.' + labels.slice(i).join('.'));
        }
        names.forEach(function (name) {
            domains.forEach(function (domain) {
                document.cookie = name + '=; Path=/; Max-Age=0; Expires=Thu, 01 Jan 1970 00:00:00 GMT' + domain;
            });
        });
    }

    function withdraw() {
        granted = false;
        if (loaded) {
            if (window.dataLayer) { gtag('consent', 'update', { analytics_storage: 'denied' }); }
            var fromCookies = cookieNames().filter(function (name) {
                return /^_ga_[A-Za-z0-9]+$/.test(name);
            }).map(function (name) {
                return 'G-' + name.substring(4);
            });
            configuredIds().concat(fromCookies).forEach(function (id) {
                window['ga-disable-' + id] = true;
                disabled.push(id);
            });
        }
        dropGoogleCookies();
    }

    var started = false;

    var handler = {
        isGranted: function () {
            if (!started) {
                return !!(window.ExpCookieConsent && window.ExpCookieConsent.has(NAME));
            }
            return granted;
        },
        apply: function (on) {
            if (on) {
                load();
            } else {
                withdraw();
            }
        }
    };

    if (window.ExpCookieConsent && typeof window.ExpCookieConsent.register === 'function') {
        window.ExpCookieConsent.register(NAME, handler);
    } else {
        window.expCookieConsentHandlers = window.expCookieConsentHandlers || {};
        window.expCookieConsentHandlers[NAME] = handler;
    }

    function start() {
        started = true;
        if (window.ExpCookieConsent && window.ExpCookieConsent.has(NAME)) {
            load();
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
}());
