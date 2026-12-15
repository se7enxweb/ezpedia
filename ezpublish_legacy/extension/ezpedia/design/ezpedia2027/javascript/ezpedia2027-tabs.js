/* ezpedia2027: tabs for a card of panels (the main page's "Recent activity", parts/recent_activity.tpl), owner 2026-12-13.
   Markup: [data-ezp-tabs="<storage key>"] holding [role=tablist] > [role=tab][data-ezp-tab] and [data-ezp-panel] panels.
   Without script all panels show; html.js lets the stylesheet show the tab list and the selected panel before this runs
   (the inline head script adds html.ezp-recent-tab-<key> for a remembered choice), so switching here moves nothing.
   Keyboard (WAI-ARIA tabs, automatic activation): Left/Right, Home/End. No other library. */
(function () {
    'use strict';
    var d = document;
    function get(k) { try { return localStorage.getItem(k); } catch (e) { return null; } }
    function set(k, v) { try { localStorage.setItem(k, v); } catch (e) {} }

    function init(card) {
        var store = card.getAttribute('data-ezp-tabs');
        var tabs = Array.prototype.slice.call(card.querySelectorAll('[role="tab"][data-ezp-tab]'));
        if (!tabs.length) { return; }
        function panelOf(tab) { return d.getElementById(tab.getAttribute('aria-controls')); }
        function select(tab, focus, remember) {
            tabs.forEach(function (t) {
                var on = t === tab, p = panelOf(t);
                t.setAttribute('aria-selected', on ? 'true' : 'false');
                t.tabIndex = on ? 0 : -1;
                if (p) { p.hidden = !on; }
            });
            if (focus) { tab.focus(); }
            if (remember && store) { set(store, tab.getAttribute('data-ezp-tab')); }
        }
        var saved = store && get(store), start = tabs[0];
        tabs.forEach(function (t) { if (t.getAttribute('data-ezp-tab') === saved) { start = t; } });
        select(start, false, false);
        card.classList.add('is-ready');

        tabs.forEach(function (t, i) {
            t.addEventListener('click', function () { select(t, false, true); });
            t.addEventListener('keydown', function (e) {
                var n = null;
                if (e.key === 'ArrowRight') { n = tabs[(i + 1) % tabs.length]; }
                else if (e.key === 'ArrowLeft') { n = tabs[(i - 1 + tabs.length) % tabs.length]; }
                else if (e.key === 'Home') { n = tabs[0]; }
                else if (e.key === 'End') { n = tabs[tabs.length - 1]; }
                if (n) { e.preventDefault(); select(n, true, true); }
            });
        });
    }

    function run() { Array.prototype.forEach.call(d.querySelectorAll('[data-ezp-tabs]'), init); }
    if (d.readyState === 'loading') { d.addEventListener('DOMContentLoaded', run); } else { run(); }
})();
