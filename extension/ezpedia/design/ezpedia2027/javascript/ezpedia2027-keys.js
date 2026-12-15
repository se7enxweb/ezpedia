/* ezpedia2027-keys: keyboard shortcuts for eZpedia (2026-12-13). Vanilla, no library.
   Documented at /help/keyboard_shortcuts_in_ezpedia_gui_ui (the "Keys" link in the header).
   Never active while typing in a field, or with Ctrl, Cmd or Alt held.

     ?        open the keyboard shortcuts page        /  or s   focus the search
     t        switch light / dark theme               m         open or close the menu
     j / k    next / previous article link            o or Enter  open the focused link (browser)
     h        this page's history                    e         edit this page (when you may)
     n        open or close the notifications        c         copy this page's link (exp_share)
     .        back to the top                         g then a key: go to a page —
        g h  home     g u  recently updated   g n  new articles   g t  tags      g d  discussions
        g e  Exp      g p  Platform           g l  learning       g s  solutions g k  shortcuts page
*/
(function () {
    'use strict';
    var d = document, w = window;
    function $(s, r) { return (r || d).querySelector(s); }
    function $$(s, r) { return Array.prototype.slice.call((r || d).querySelectorAll(s)); }

    /* the siteaccess prefix ("/en", "/de", ...) is read from the header's Keys link, so every route stays in language */
    var keysLink = $('a[href*="/help/keyboard_shortcuts_in_ezpedia_gui_ui"]');
    var prefix = keysLink ? keysLink.getAttribute('href').split('/help/keyboard_shortcuts_in_ezpedia_gui_ui')[0] : '';
    var routes = { h: '/', u: '/updated', n: '/new', t: '/tags', d: '/discussion', e: '/exp', p: '/platform',
                   l: '/learning', s: '/solution', k: '/help/keyboard_shortcuts_in_ezpedia_gui_ui' };
    function go(path) { w.location.href = (prefix + path).replace(/\/+$/, '') || '/'; }

    function typing(t) {
        var tag = t && t.tagName;
        return tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || (t && t.isContentEditable);
    }

    /* j / k walk the article links of the page body (lists, the home tab card, namespace pages) */
    function articleLinks() {
        var main = $('#maincontent') || d.body;
        return $$('li a[href], .ezp-recent-row a[href], h2 a[href], h3 a[href]', main).filter(function (a) {
            return a.offsetParent !== null && !a.closest('nav.ezp-toc');
        });
    }
    function step(dir) {
        var links = articleLinks();
        if (!links.length) { return; }
        var i = links.indexOf(d.activeElement);
        i = i < 0 ? (dir > 0 ? 0 : links.length - 1) : (i + dir + links.length) % links.length;
        links[i].focus();
        links[i].scrollIntoView({ block: 'nearest' });
    }
    function click(sel) { var el = $(sel); if (el) { el.click(); return true; } return false; }
    function follow(sel) { var a = $(sel); if (a && a.href) { w.location.href = a.href; return true; } return false; }

    var pendingG = 0;
    d.addEventListener('keydown', function (e) {
        if (e.defaultPrevented || e.ctrlKey || e.metaKey || e.altKey || typing(e.target)) { return; }
        var k = e.key;
        if (pendingG) {
            pendingG = 0;
            if (routes[k]) { e.preventDefault(); go(routes[k]); }
            return;
        }
        switch (k) {
            case 'g': pendingG = 1; setTimeout(function () { pendingG = 0; }, 1500); e.preventDefault(); return;
            case '?': e.preventDefault(); go(routes.k); return;
            case 's': { var s = $('#ezp-search-input') || $('#ezp-side-search-input');
                        if (s) { e.preventDefault(); s.focus(); s.select(); } return; }
            case 't': if (click('[data-ezp-theme]')) { e.preventDefault(); } return;
            case 'm': if (click('.ezp-menu-button')) { e.preventDefault(); } return;
            case 'n': if (click('[data-ezp-notify]')) { e.preventDefault(); } return;
            case 'c': if (w.expShare && w.expShare.copyLink) { e.preventDefault(); w.expShare.copyLink(); } return;
            case 'j': e.preventDefault(); step(1); return;
            case 'k': e.preventDefault(); step(-1); return;
            case 'o': if (d.activeElement && d.activeElement.href) { e.preventDefault(); w.location.href = d.activeElement.href; } return;
            case 'h': if (follow('a[href*="/content/history/"]')) { e.preventDefault(); } return;
            case 'e': if (follow('a[href*="/content/edit/"], a[href*="/content/action"][data-edit]')) { e.preventDefault(); } return;
            case '.': e.preventDefault(); w.scrollTo({ top: 0, behavior: 'smooth' }); var top = $('#maincontent'); if (top) { top.focus({ preventScroll: true }); } return;
        }
    });
})();
