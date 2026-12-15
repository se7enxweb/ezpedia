/* ezpedia2027: the "Updated" page (override/templates/full/updated.tpl), owner 2026-12-13. Runs only where
   [data-ezp-upd] is on the page. No library. Without script the page works as plain links.
   - Relative dates: each <time data-ezp-ts> shows "3 days ago" (the full time stays in its title, the date in datetime).
   - Filter and pager without reloading: the namespace buttons and the pager are links to real addresses
     (/updated/(namespace)/exp/(offset)/75). A click loads the same address through the layout set "ezpupd" (only the
     view, no page layout: /layout/set/ezpupd/updated/...), swaps only #ezp-upd-results, updates the address
     (pushState; back and forward work), marks the active button (aria-pressed) and announces the count politely.
     The old results stay, dimmed, until the new ones arrive; on any error the browser follows the link.
   - Live updates: while the tab is visible, every 45 s a tiny signature of the shown list is asked for
     (ezjscore ezpediaupdated::signature[::<namespace>], ETag, an unchanged answer is a 304). When it changes:
     on page 1 with the reader at the top of the list, the results are merged in place (new cards on top with a short
     highlight, changed cards refreshed, counts and pager updated; scroll position and focus kept); otherwise a small
     "N new updates" pill offers to show them. Errors back off up to 5 minutes; hidden tabs do not poll.
   - View: Cards, List or Simple (links with (view)/<mode> without script), remembered in localStorage ezpedia-list-view
     (applied before paint by the template); also on the namespace pages (full/wiki_namespace.tpl), where the chips are
     plain links to the other namespaces (data-ezp-nav) and only the pager is swapped.
   Everything works the same in both densities: the density is only an attribute on the section. */
(function () {
    'use strict';
    var d = document, w = window, current = null;
    if (!d.querySelector('[data-ezp-upd]')) { return; }

    // one list page's behaviour; boot() again after another list page was swapped in (see swapPage)
    function boot(root) {
    var KEY = 'ezpedia-list-view', POLL = 45000, MAX_BACKOFF = 300000,
        each = function (list, fn) { Array.prototype.forEach.call(list, fn); },
        status = root.querySelector('[data-ezp-upd-status]'),
        pill = root.querySelector('[data-ezp-upd-pill]'),
        pillText = root.querySelector('[data-ezp-upd-pill-text]'),
        pageBase = root.getAttribute('data-ezp-upd-page') || '',
        fragBase = root.getAttribute('data-ezp-upd-frag') || '',
        sigBase = root.getAttribute('data-ezp-upd-sig-url') || '',
        // the filter's view parameter (namespace on /updated, filter on /discussion) and the pill's words
        param = root.getAttribute('data-ezp-upd-param') || 'namespace',
        newOne = root.getAttribute('data-ezp-upd-new-one') || '1 new update',
        newMany = root.getAttribute('data-ezp-upd-new-many') || '%n new updates';
    function newText(n) { return n === 1 ? newOne : newMany.replace('%n', n); }

    /* ---- relative dates ---- */
    var rtf = w.Intl && Intl.RelativeTimeFormat ? new Intl.RelativeTimeFormat(d.documentElement.lang || undefined, { numeric: 'auto' }) : null,
        units = [[60, 'second', 1], [3600, 'minute', 60], [86400, 'hour', 3600], [604800, 'day', 86400], [2629800, 'week', 604800], [31557600, 'month', 2629800], [Infinity, 'year', 31557600]];
    function relDates(scope) {
        if (!rtf) { return; }
        var now = Date.now() / 1000;
        each(scope.querySelectorAll('time[data-ezp-ts]'), function (t) {
            var ts = parseInt(t.getAttribute('data-ezp-ts'), 10), diff = ts - now, abs = Math.abs(diff);
            if (!ts) { return; }
            for (var i = 0; i < units.length; i++) {
                if (abs < units[i][0]) { t.textContent = rtf.format(Math.round(diff / units[i][2]), units[i][1]); break; }
            }
        });
    }
    relDates(root);

    /* ---- density ---- */
    function setDensity(v, remember) {
        v = v === 'list' || v === 'simple' ? v : 'cards';
        if (v !== 'cards') { root.setAttribute('data-density', v); } else { root.removeAttribute('data-density'); }
        each(root.querySelectorAll('[data-ezp-density]'), function (b) {
            b.setAttribute('aria-pressed', b.getAttribute('data-ezp-density') === v ? 'true' : 'false');
        });
        if (remember) {
            try { localStorage.setItem(KEY, v); } catch (e) {}
            // the address keeps (view) only when it had one, so a shared link still opens the view it showed
            if (/\/\(view\)\/[a-z]+/.test(location.pathname) && history.replaceState) {
                var path = location.pathname.replace(/\/\(view\)\/[a-z]+/, '') + (v === 'cards' ? '' : '/(view)/' + v);
                history.replaceState(history.state, '', path + location.search + location.hash);
            }
        }
    }
    setDensity(root.getAttribute('data-density'), false);

    /* ---- helpers ---- */
    function results() { return d.getElementById('ezp-upd-results'); }
    function bar() { return root.querySelector('.ezp-upd-bar'); }
    function activeNs() { var r = results(); return (r && r.getAttribute('data-ezp-ns-active')) || ''; }
    function offset() { var r = results(); return parseInt((r && r.getAttribute('data-ezp-upd-offset')) || '0', 10) || 0; }
    function announce(text) { if (status) { status.textContent = ''; w.setTimeout(function () { status.textContent = text; }, 30); } }
    function countText(box) { var c = box.querySelector('[data-ezp-upd-count]'); return c ? c.textContent.replace(/\s+/g, ' ').trim() : ''; }
    function fragUrl(url) {
        var a = d.createElement('a'); a.href = url;
        if (!fragBase || a.origin !== location.origin || a.pathname.indexOf(pageBase) !== 0) { return url; }
        return fragBase + a.pathname.slice(pageBase.length) + a.search;
    }
    function pageUrl(ns, off) { return pageBase + (off ? '/(offset)/' + off : '') + (ns ? '/(' + param + ')/' + ns : ''); }
    function getFresh(url) {
        return fetch(fragUrl(url), { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.text(); })
            .then(function (html) {
                var fresh = new DOMParser().parseFromString(html, 'text/html').getElementById('ezp-upd-results');
                if (!fresh) { throw new Error('no results'); }
                fresh = d.importNode(fresh, true);
                // the fragment's own links carry the layout set (/en/layout/set/ezpupd/...): back to the page's addresses
                var cut = fragBase.indexOf('/layout/set/ezpupd'), from = fragBase.slice(0, cut + 18), to = fragBase.slice(0, cut);
                if (cut >= 0) {
                    each(fresh.querySelectorAll('a[href]'), function (a) {
                        var h = a.getAttribute('href');
                        if (h.indexOf(from + '/') === 0) { a.setAttribute('href', to + h.slice(from.length)); }
                    });
                }
                return fresh;
            });
    }
    function markActive(ns) {
        each(root.querySelectorAll('.ezp-upd-fchip[data-ezp-ns]'), function (a) {
            a.setAttribute('aria-pressed', a.getAttribute('data-ezp-ns') === ns ? 'true' : 'false');
        });
        var on = root.querySelector('.ezp-upd-fchip[aria-pressed="true"]'), p = on && on.parentNode;
        if (p && p.scrollWidth > p.clientWidth) {
            var left = on.offsetLeft - p.offsetLeft;
            if (left < p.scrollLeft || left + on.offsetWidth > p.scrollLeft + p.clientWidth) { p.scrollLeft = left - 16; }
        }
    }
    function scrollToResults() {
        var box = results(), b = bar();
        if (!box) { return; }
        var top = box.getBoundingClientRect().top - (b ? b.offsetHeight : 0) - 8;
        if (top < 0) { w.scrollBy(0, top); }
    }

    /* ---- filter and pager ---- */
    var loading = 0;
    function load(url, push, scroll) {
        var box = results();
        if (!box || !w.fetch || !w.DOMParser) { location.href = url; return; }
        var mine = ++loading;
        box.setAttribute('aria-busy', 'true');
        getFresh(url).then(function (fresh) {
            if (mine !== loading) { return; }
            box = results();
            box.parentNode.replaceChild(fresh, box);
            relDates(fresh);
            markActive(fresh.getAttribute('data-ezp-ns-active') || '');
            if (push) { history.pushState({ ezpUpd: 1 }, '', url); }
            announce(countText(fresh));
            hidePill(); sig = null; schedule(POLL);
            if (scroll) { scrollToResults(); }
        }).catch(function () { if (mine === loading) { location.href = url; } });
    }

    root.addEventListener('click', function (e) {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) { return; }
        var t = e.target.closest ? e.target.closest('button, a') : null;
        if (!t || !root.contains(t)) { return; }
        if (t.hasAttribute('data-ezp-density')) { e.preventDefault(); setDensity(t.getAttribute('data-ezp-density'), true); return; }
        if (t === pill) { showUpdates(); return; }
        if (t.hasAttribute('data-ezp-nav')) {
            if (t.tagName === 'A' && t.origin === location.origin && pageFrag(t.href)) { e.preventDefault(); swapPage(t.href, true); }
            return;
        }
        var inFilter = t.classList.contains('ezp-upd-fchip'), inPager = !!t.closest('.pagenavigator');
        if (t.tagName !== 'A' || !(inFilter || inPager) || t.origin !== location.origin) { return; }
        e.preventDefault();
        if (inFilter) { markActive(t.getAttribute('data-ezp-ns')); }
        load(t.href, true, true);
    });
    // the filter links are buttons for assistive technology: Space presses them too
    root.addEventListener('keydown', function (e) {
        var c = e.target.classList;
        if ((e.key === ' ' || e.key === 'Spacebar') && c && ((c.contains('ezp-upd-fchip') && !e.target.hasAttribute('data-ezp-nav')) || c.contains('ezp-upd-dbtn'))) {
            e.preventDefault(); e.target.click();
        }
    });
    if (history.replaceState) { history.replaceState({ ezpUpd: 1 }, '', location.href); }

    /* ---- live updates ---- */
    var sig = null, timer = null, delay = POLL;
    function hidePill() { if (pill) { pill.hidden = true; } }
    function schedule(ms) { w.clearTimeout(timer); timer = d.hidden ? null : w.setTimeout(poll, ms); }
    function rendered() {
        var box = results();
        return { count: parseInt(box.getAttribute('data-ezp-upd-total') || '0', 10), newest: parseInt(box.getAttribute('data-ezp-upd-newest') || '0', 10) };
    }
    function poll() {
        if (!w.fetch || !sigBase || !results()) { return; }
        var ns = activeNs();
        fetch(sigBase + (ns ? '::' + encodeURIComponent(ns) : '') + '?ContentType=json', { credentials: 'same-origin', cache: 'no-cache', headers: { 'Accept': 'application/json' } })
            .then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.json(); })
            .then(function (j) {
                var s = j && j.content ? j.content : j;
                if (s && s.sig && (s.namespace || '') === activeNs()) {
                    var shown = rendered();
                    if (sig === null) {
                        sig = s.sig;
                        // the page itself may be older than the list (a cached copy): page 1 knows its newest item
                        if (offset() === 0 && shown.newest && (s.newest !== shown.newest || s.count !== shown.count)) { changed(s, shown); }
                    } else if (s.sig !== sig) {
                        sig = s.sig;
                        changed(s, shown);
                    }
                }
                delay = POLL; schedule(delay);
            })
            .catch(function () { delay = Math.min(delay * 2, MAX_BACKOFF); schedule(delay); });
    }
    function atTop() {
        var box = results(), b = bar(), list = box && box.querySelector('.ezp-upd-list');
        if (!list) { return true; }
        if (box.contains(d.activeElement) && d.activeElement !== d.body) { return false; }
        return list.getBoundingClientRect().top >= (b ? b.offsetHeight : 0) - 40;
    }
    function changed(s, shown) {
        var n = Math.max(0, s.count - shown.count);
        if (offset() === 0 && atTop()) { merge(); return; }
        if (pill && pillText) {
            pillText.textContent = n > 0 ? newText(n) + ' — show' : 'New activity — show';
            pill.hidden = false;
        }
        announce(n > 0 ? newText(n) + ' available' : 'New activity available');
    }
    function showUpdates() {
        hidePill();
        if (offset() !== 0) { load(pageUrl(activeNs(), 0), true, true); return; }
        merge().then(scrollToResults);
    }
    // merge the current page 1 into the shown one: cards kept by node, new ones on top, changed ones replaced
    // (a card holding the focus is kept as it is), counts and pager from the fresh copy
    function merge() {
        var ns = activeNs();
        return getFresh(location.href).then(function (fresh) {
            var box = results();
            if (!box || (fresh.getAttribute('data-ezp-ns-active') || '') !== ns) { return; }
            var list = box.querySelector('.ezp-upd-list'), freshList = fresh.querySelector('.ezp-upd-list');
            if (!list || !freshList) { box.parentNode.replaceChild(fresh, box); relDates(fresh); return; }
            var old = {}, added = 0, frag = d.createDocumentFragment();
            each(list.children, function (li) { old[li.getAttribute('data-ezp-node')] = li; });
            each(Array.prototype.slice.call(freshList.children), function (li) {
                var prev = old[li.getAttribute('data-ezp-node')];
                if (prev && (prev.getAttribute('data-ezp-ver') === li.getAttribute('data-ezp-ver') || prev.contains(d.activeElement))) { frag.appendChild(prev); return; }
                if (!prev) { added++; }
                li.classList.add('is-fresh');
                relDates(li);
                frag.appendChild(li);
            });
            list.textContent = '';
            list.appendChild(frag);
            var a = box.querySelector('[data-ezp-upd-count]'), b = fresh.querySelector('[data-ezp-upd-count]');
            if (a && b) { a.innerHTML = b.innerHTML; }
            var fp = fresh.querySelectorAll('.pagenavigator');
            each(box.querySelectorAll('.pagenavigator'), function (p, i) { if (fp[i]) { p.innerHTML = fp[i].innerHTML; } });
            each(['data-ezp-upd-total', 'data-ezp-upd-newest'], function (n) { box.setAttribute(n, fresh.getAttribute(n) || ''); });
            refreshCounts();
            announce(added ? newText(added) : 'List refreshed');
        }).catch(function () {});
    }
    // the namespace buttons' counts, from the unfiltered first page (the fragment is cached like any page)
    function refreshCounts() {
        fetch(fragUrl(pageUrl('', 0)), { credentials: 'same-origin' }).then(function (r) { return r.ok ? r.text() : ''; }).then(function (html) {
            if (!html) { return; }
            each(new DOMParser().parseFromString(html, 'text/html').querySelectorAll('.ezp-upd-fchip'), function (f) {
                var mine = root.querySelector('.ezp-upd-fchip[data-ezp-ns="' + (f.getAttribute('data-ezp-ns') || '') + '"] .ezp-upd-fcount'), c = f.querySelector('.ezp-upd-fcount');
                if (mine && c) { mine.textContent = c.textContent; }
            });
        }).catch(function () {});
    }
    function onVisible() { if (d.hidden) { w.clearTimeout(timer); timer = null; } else { schedule(1500); } }
    d.addEventListener('visibilitychange', onVisible);
    schedule(POLL);
    return {
        root: root,
        // an address of this page (any filter, offset or view): swap the results only
        owns: function (url) { var a = d.createElement('a'); a.href = url; return a.pathname === pageBase || a.pathname.indexOf(pageBase + '/(') === 0; },
        load: load,
        stop: function () { w.clearTimeout(timer); timer = null; d.removeEventListener('visibilitychange', onVisible); }
    };
    }

    // another list page (a namespace chip, "All updates"): its view through the layout set "ezpupd", the whole section
    // swapped in, the address and title updated; any failure follows the link
    function pageFrag(url) {
        var cur = current && current.root, fb = cur && cur.getAttribute('data-ezp-upd-frag'), cut = fb ? fb.indexOf('/layout/set/ezpupd') : -1;
        if (cut < 0) { return ''; }
        var lang = fb.slice(0, cut), a = d.createElement('a'); a.href = url;
        if (a.origin !== location.origin || (lang && a.pathname.indexOf(lang + '/') !== 0)) { return ''; }
        return lang + '/layout/set/ezpupd' + a.pathname.slice(lang.length) + a.search;
    }
    function swapPage(url, push) {
        var frag = pageFrag(url), old = current && current.root;
        if (!frag || !old || !w.fetch || !w.DOMParser) { location.href = url; return; }
        old.setAttribute('aria-busy', 'true');
        fetch(frag, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.text(); })
            .then(function (html) {
                var fresh = new DOMParser().parseFromString(html, 'text/html').querySelector('[data-ezp-upd]');
                if (!fresh) { throw new Error('no list page'); }
                fresh = d.importNode(fresh, true);
                var cut = (fresh.getAttribute('data-ezp-upd-frag') || '').indexOf('/layout/set/ezpupd'), fb = fresh.getAttribute('data-ezp-upd-frag') || '',
                    from = fb.slice(0, cut + 18), to = fb.slice(0, cut);
                Array.prototype.forEach.call(fresh.querySelectorAll('a[href]'), function (a) {
                    var h = a.getAttribute('href');
                    if (cut >= 0 && h.indexOf(from + '/') === 0) { a.setAttribute('href', to + h.slice(from.length)); }
                });
                ['data-ezp-upd-page', 'data-ezp-upd-frag', 'data-ezp-upd-sig-url'].forEach(function (n) {
                    var v = fresh.getAttribute(n); if (v && cut >= 0 && v.indexOf(from + '/') === 0 && n !== 'data-ezp-upd-frag') { fresh.setAttribute(n, to + v.slice(from.length)); }
                });
                // the remembered view, as the inline line of a full page would apply it
                if (!fresh.hasAttribute('data-ezp-view-ssr')) {
                    try { var v = localStorage.getItem('ezpedia-list-view'); if (v === 'list' || v === 'simple') { fresh.setAttribute('data-density', v); } } catch (e) {}
                }
                current.stop();
                old.parentNode.replaceChild(fresh, old);
                current = boot(fresh);
                if (push) { history.pushState({ ezpUpd: 1 }, '', url); }
                var h1 = fresh.querySelector('h1');
                if (h1) { d.title = d.title.replace(/^[^|\u2013\u2014-]*/, h1.textContent.trim() + ' '); }
                var top = fresh.getBoundingClientRect().top;
                if (top < 0) { w.scrollBy(0, top - 8); }
            })
            .catch(function () { location.href = url; });
    }
    w.addEventListener('popstate', function (e) {
        if (!e.state || !e.state.ezpUpd || !current) { return; }
        if (current.owns(location.href)) { current.load(location.href, false, false); } else { swapPage(location.href, false); }
    });
    current = boot(d.querySelector('[data-ezp-upd]'));
})();

/* ezpedia2027 namespace pages: the page size (owner 2026-12-14). The "Per page" links ([data-ezp-limit], view parameter
   (limit)/<n>, (limit)/0 = All) work without script. A click is remembered: localStorage ezpedia-list-limit for everybody,
   and for a signed-in visitor also the ezpreference ezpedia_list_limit (user/preferences, so it follows the account to
   other browsers: read back from the page (body data-ezp-list-limit) or from ezpediame::state (event ezp:me)).
   On load, a remembered size and an address without (limit) switch once to the address with it (location.replace;
   the new address carries (limit), so it never loops). The shared cache only ever sees the size in the address. */
(function (w, d) {
    'use strict';
    var KEY = 'ezpedia-list-limit', OK = /^(25|50|100|250|500|0)$/;
    function nav() { return d.querySelector('[data-ezp-limit-nav]'); }
    if (!nav()) { return; }
    function signedIn() { return /(^|;\s*)is_logged_in=true(;|$)/.test(d.cookie); }
    function stored() { try { var v = localStorage.getItem(KEY); return v !== null && OK.test(v) ? v : ''; } catch (e) { return ''; } }
    function keep(v) { try { localStorage.setItem(KEY, v); } catch (e) {} }
    function go(v) {
        v = String(v);
        if (!OK.test(v) || /\/\(limit\)\//.test(location.pathname)) { return; }
        // an (offset) counted in the old page size starts over at the top
        var p = location.pathname.replace(/\/\(offset\)\/\d+/, '').replace(/\/+$/, '');
        location.replace(p + '/(limit)/' + v + location.search + location.hash);
    }
    d.addEventListener('click', function (e) {
        var t = e.target.closest ? e.target.closest('a[data-ezp-limit]') : null, v = t && t.getAttribute('data-ezp-limit'), n = nav(),
            u = n && n.getAttribute('data-ezp-limit-pref');
        if (!v || !OK.test(v)) { return; }
        keep(v);
        if (signedIn() && u && w.fetch) {
            try { fetch(u + '/' + v, { credentials: 'same-origin', redirect: 'manual', keepalive: true }).catch(function () {}); } catch (err) {}
        }
    }, true);
    var v = stored();
    if (v) { go(v); return; }
    if (!signedIn()) { return; }
    var b = d.body && d.body.getAttribute('data-ezp-list-limit');
    if (b && OK.test(b)) { keep(b); go(b); return; }
    d.addEventListener('ezp:me', function (e) {
        var l = e.detail && e.detail.list_limit ? String(e.detail.list_limit) : '';
        if (OK.test(l) && !stored()) { keep(l); go(l); }
    });
})(window, document);
