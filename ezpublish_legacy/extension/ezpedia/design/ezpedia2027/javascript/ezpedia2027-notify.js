/* ezpedia2027-notify: eZpedia's notifications (2026-12-13). Vanilla, no library.

   One list, two views:
   - the bell in the header (button [data-ezp-notify], panel #ezp-notify-panel) lists every current notification with
     an unread badge, "Mark all read", Escape to close, arrow keys between the entries; a bottom sheet on phones;
   - a popup after the page has loaded shows at most one notification the visitor has not seen yet, in the design of
     the former one-time banner (.ezp-banner), highest priority first.
   The list comes from ezpedianotify::list (ezjscore), fetched once the page is idle and kept five minutes in the
   tab's sessionStorage. What the visitor has read or seen is remembered in localStorage by stable ids.
   Popups: one per page view, at most config.maxPerDay a day, only the kinds in config.popupKinds, never on edit
   pages, never while the panel is open. The toast pattern (polite live region, no focus taken, waits while the
   pointer or the focus is on it, Escape closes a focused one) follows admin4's a4Toast. */
(function () {
    'use strict';
    var d = document, w = window, h = d.documentElement;
    function $(s, r) { return (r || d).querySelector(s); }
    function $$(s, r) { return Array.prototype.slice.call((r || d).querySelectorAll(s)); }
    function get(k, area) { try { return (area || w.localStorage).getItem(k); } catch (e) { return null; } }
    function put(k, v, area) { try { (area || w.localStorage).setItem(k, v); } catch (e) {} }
    function list(k) { try { var v = JSON.parse(get(k) || '[]'); return Array.isArray(v) ? v : []; } catch (e) { return []; } }

    var btn = $('[data-ezp-notify]'), panel = $('#ezp-notify-panel');
    if (!btn || !panel || !w.fetch) { return; }
    var listEl = $('[data-ezp-notify-list]', panel), emptyEl = $('[data-ezp-notify-empty]', panel),
        badge = $('[data-ezp-notify-badge]', btn), label = $('[data-ezp-notify-label]', btn),
        scrim = $('[data-ezp-notify-scrim]'), region = $('[data-ezp-notify-popup]');
    var READ = 'ezpedia-notify-read', SEEN = 'ezpedia-notify-seen', CAP = 'ezpedia-notify-cap', CACHE = 'ezpedia-notify-cache';
    var KEEP = 300, CACHE_MS = 300000;
    var T = function (k, f) { return panel.getAttribute('data-text-' + k) || f; };
    var url = btn.getAttribute('data-ezp-notify-url') + '?ContentType=json';
    var data = null, loading = null, popupShown = false;

    /* the former one-time banner: a visitor who closed it has read its announcement */
    if (get('ezpedia-banner-2027') === 'off') { remember(READ, ['announce-fresh-look-2027']); try { w.localStorage.removeItem('ezpedia-banner-2027'); } catch (e) {} }

    function remember(k, ids) {
        var have = list(k);
        ids.forEach(function (id) { if (have.indexOf(id) < 0) { have.push(id); } });
        put(k, JSON.stringify(have.slice(-KEEP)));
    }
    function isRead(id) { return list(READ).indexOf(id) >= 0; }
    function items() { return (data && data.items) || []; }

    /* ---- data ---- */
    function load() {
        if (data) { return Promise.resolve(data); }
        if (loading) { return loading; }
        try {
            var c = JSON.parse(get(CACHE, w.sessionStorage) || 'null');
            if (c && c.url === url && Date.now() - c.t < CACHE_MS && c.data && c.data.items) { data = c.data; return Promise.resolve(data); }
        } catch (e) {}
        loading = fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
            .then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.json(); })
            .then(function (j) {
                /* ezjscore wraps the answer: { error_text, content } */
                var c = j && j.content && typeof j.content === 'object' ? j.content : j;
                data = c && Array.isArray(c.items) ? c : { items: [], config: {} };
                put(CACHE, JSON.stringify({ url: url, t: Date.now(), data: data }), w.sessionStorage);
                return data;
            })
            .catch(function () { data = { items: [], config: {} }; return data; });
        return loading;
    }

    /* ---- the bell's badge and list ---- */
    function syncBadge() {
        var n = items().filter(function (it) { return !isRead(it.id); }).length;
        badge.textContent = n > 9 ? '9+' : String(n);
        badge.hidden = n === 0;
        var base = T('notifications', 'Notifications');
        label.textContent = n ? base + ', ' + T('unread', '%n unread').replace('%n', n) : base;
        btn.classList.toggle('has-unread', n > 0);
    }
    var rtf = w.Intl && Intl.RelativeTimeFormat ? new Intl.RelativeTimeFormat(h.lang || 'en', { numeric: 'auto' }) : null;
    function when(ts) {
        if (!ts) { return ''; }
        var days = Math.round((ts * 1000 - Date.now()) / 86400000);
        if (rtf) { return Math.abs(days) < 1 ? rtf.format(0, 'day') : rtf.format(days, 'day'); }
        return new Date(ts * 1000).toLocaleDateString();
    }
    function kindLabel(kind) { return T('kind-' + kind, kind); }
    function render() {
        listEl.textContent = '';
        var all = items();
        emptyEl.hidden = all.length > 0;
        emptyEl.textContent = data ? T('empty', 'You are all caught up.') : T('loading', 'Loading…');
        if (!data) { emptyEl.hidden = false; }
        all.forEach(function (it) {
            var li = d.createElement('li'), a = d.createElement('a'), unread = !isRead(it.id);
            li.className = 'ezp-notify-item is-' + it.kind + (unread ? ' is-unread' : '');
            a.href = it.url || '#'; a.setAttribute('data-id', it.id);
            if (/^https?:/.test(it.url) && it.url.indexOf(location.host) < 0) { a.rel = 'noopener'; }
            var k = d.createElement('span'); k.className = 'ezp-notify-kind'; k.textContent = kindLabel(it.kind);
            var t = d.createElement('span'); t.className = 'ezp-notify-title'; t.textContent = it.title;
            var x = d.createElement('span'); x.className = 'ezp-notify-text'; x.textContent = it.text;
            var tm = d.createElement('time'); tm.className = 'ezp-notify-date';
            if (it.date) { tm.dateTime = new Date(it.date * 1000).toISOString(); tm.textContent = when(it.date); }
            a.appendChild(k); a.appendChild(t); if (it.text) { a.appendChild(x); } a.appendChild(tm);
            if (unread) { var u = d.createElement('span'); u.className = 'ezp-sr'; u.textContent = T('unread-one', 'Unread'); a.appendChild(u); }
            li.appendChild(a); listEl.appendChild(li);
        });
        var mark = $('[data-ezp-notify-markall]', panel);
        if (mark) { mark.disabled = !all.some(function (it) { return !isRead(it.id); }); }
    }

    /* ---- the panel ---- */
    function isOpen() { return !panel.hidden; }
    function open() {
        closePopup(false);
        panel.hidden = false; btn.setAttribute('aria-expanded', 'true');
        h.classList.add('ezp-notify-open');
        if (scrim) { scrim.hidden = false; }
        render();
        var title = $('#ezp-notify-title', panel); if (title) { title.focus(); }
        load().then(function () { if (isOpen()) { render(); syncBadge(); } });
    }
    function close(focusButton) {
        if (!isOpen()) { return; }
        panel.hidden = true; btn.setAttribute('aria-expanded', 'false');
        h.classList.remove('ezp-notify-open');
        if (scrim) { scrim.hidden = true; }
        if (focusButton) { btn.focus(); }
    }
    btn.addEventListener('click', function () { if (isOpen()) { close(true); } else { open(); } });
    if (scrim) { scrim.addEventListener('click', function () { close(true); }); }
    var closeBtn = $('[data-ezp-notify-close]', panel);
    if (closeBtn) { closeBtn.addEventListener('click', function () { close(true); }); }
    var markAll = $('[data-ezp-notify-markall]', panel);
    if (markAll) {
        markAll.addEventListener('click', function () {
            remember(READ, items().map(function (it) { return it.id; }));
            render(); syncBadge();
            var title = $('#ezp-notify-title', panel); if (title) { title.focus(); }
        });
    }
    listEl.addEventListener('click', function (e) {
        var a = e.target.closest ? e.target.closest('a[data-id]') : null;
        if (a) { remember(READ, [a.getAttribute('data-id')]); }
    });
    panel.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); close(true); return; }
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp' || e.key === 'Home' || e.key === 'End') {
            var links = $$('a[data-id]', listEl);
            if (!links.length) { return; }
            var i = links.indexOf(d.activeElement);
            i = e.key === 'Home' ? 0 : e.key === 'End' ? links.length - 1
              : e.key === 'ArrowDown' ? (i + 1) % links.length : (i <= 0 ? links.length - 1 : i - 1);
            e.preventDefault(); links[i].focus();
        }
    });
    /* a click or the focus outside the panel and the bell closes it */
    d.addEventListener('click', function (e) {
        if (isOpen() && !panel.contains(e.target) && !btn.contains(e.target)) { close(false); }
    });
    panel.addEventListener('focusout', function (e) {
        var to = e.relatedTarget;
        if (to && !panel.contains(to) && to !== btn) { close(false); }
    });

    /* ---- the popup ---- */
    var popup = null;
    function closePopup(read) {
        if (!popup) { return; }
        var had = popup.contains(d.activeElement);
        if (read) { remember(READ, [popup.getAttribute('data-id')]); syncBadge(); }
        var p = popup; popup = null;
        p.classList.add('is-leaving');
        setTimeout(function () { if (p.parentNode) { p.parentNode.removeChild(p); } }, 200);
        if (had) { btn.focus(); }
    }
    function quiet() {
        return !region || d.body.classList.contains('ezp-editing') || isOpen() || d.visibilityState === 'hidden' ||
               /\/(content\/edit|content\/action|user\/(login|register|password|forgotpassword))/.test(location.pathname);
    }
    function today() { var n = new Date(); return n.getFullYear() + '-' + (n.getMonth() + 1) + '-' + n.getDate(); }
    function showPopup() {
        if (popupShown || quiet()) { return; }
        var cfg = (data && data.config) || {}, kinds = cfg.popupKinds || [], max = typeof cfg.maxPerDay === 'number' ? cfg.maxPerDay : 3;
        var cap = {}; try { cap = JSON.parse(get(CAP) || '{}') || {}; } catch (e) {}
        if (cap.day !== today()) { cap = { day: today(), n: 0 }; }
        if (cap.n >= max) { return; }
        var seen = list(SEEN), read = list(READ);
        var it = items().filter(function (x) {
            return kinds.indexOf(x.kind) >= 0 && seen.indexOf(x.id) < 0 && read.indexOf(x.id) < 0;
        })[0];
        if (!it) { return; }
        popupShown = true;
        cap.n += 1; put(CAP, JSON.stringify(cap));
        remember(SEEN, [it.id]);

        var box = d.createElement('div');
        box.className = 'ezp-banner ezp-notify-popup is-' + it.kind;
        box.setAttribute('role', 'group');
        box.setAttribute('aria-label', kindLabel(it.kind));
        box.setAttribute('data-id', it.id);
        var body = d.createElement('div'); body.className = 'ezp-notify-popup-body';
        var k = d.createElement('span'); k.className = 'ezp-notify-kind'; k.textContent = kindLabel(it.kind);
        var p = d.createElement('p');
        var strong = d.createElement('strong'); strong.className = 'ezp-notify-popup-title'; strong.textContent = it.title;
        p.appendChild(strong);
        if (it.text && it.text !== it.title) { p.appendChild(d.createTextNode(' ' + it.text + ' ')); } else { p.appendChild(d.createTextNode(' ')); }
        if (it.url) {
            var a = d.createElement('a'); a.href = it.url; a.textContent = it.link_text || T('more', 'Read more');
            var arrow = d.createElement('span'); arrow.setAttribute('aria-hidden', 'true'); arrow.textContent = ' →';
            a.appendChild(arrow);
            a.addEventListener('click', function () { remember(READ, [it.id]); });
            p.appendChild(a);
        }
        body.appendChild(k); body.appendChild(p);
        var x = d.createElement('button'); x.type = 'button'; x.className = 'ezp-banner-close';
        x.innerHTML = '<svg aria-hidden="true" viewBox="0 0 24 24" width="18" height="18"><path d="M6 6l12 12M18 6 6 18" /></svg>';
        var xs = d.createElement('span'); xs.className = 'ezp-sr'; xs.textContent = T('dismiss', 'Dismiss this message'); x.appendChild(xs);
        x.addEventListener('click', function () { closePopup(true); });
        box.addEventListener('keydown', function (e) { if (e.key === 'Escape') { e.preventDefault(); closePopup(true); } });
        box.appendChild(body); box.appendChild(x);
        region.appendChild(box);
        popup = box;
    }

    /* ---- start once the page is idle: never in the way of the first render ---- */
    function start() {
        load().then(function () {
            syncBadge();
            if (isOpen()) { render(); }
            var delay = ((data.config && data.config.delay) || 0) * 1000;
            setTimeout(showPopup, delay);
        });
    }
    function idle() { if (w.requestIdleCallback) { w.requestIdleCallback(start, { timeout: 3000 }); } else { setTimeout(start, 600); } }
    if (d.readyState === 'complete') { idle(); } else { w.addEventListener('load', idle); }
    /* another tab read something: follow it */
    w.addEventListener('storage', function (e) { if (e.key === READ) { syncBadge(); if (isOpen()) { render(); } } });
})();
