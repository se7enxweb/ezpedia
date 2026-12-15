/* ezpedia2027: the small script of the eZpedia design. No framework.
   Theme toggle (remembered), slide-out wiki menu, "/" focuses the search,
   automatic table of contents on long articles, a copy button on every code block. */
(function () {
    'use strict';
    var d = document, h = d.documentElement;
    function store(k, v) { try { if (v === null) { localStorage.removeItem(k); } else { localStorage.setItem(k, v); } } catch (e) {} }
    function $(s, r) { return (r || d).querySelector(s); }
    function $$(s, r) { return Array.prototype.slice.call((r || d).querySelectorAll(s)); }

    /* theme: auto from the system until the visitor chooses; the choice is remembered */
    var mq = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
    function isDark() { var t = h.getAttribute('data-theme'); return t ? t === 'dark' : !!(mq && mq.matches); }
    function syncToggle() {
        var b = $('[data-ezp-theme]');
        if (!b) { return; }
        var dark = isDark();
        b.setAttribute('aria-pressed', dark ? 'true' : 'false');
        b.setAttribute('title', dark ? 'Switch to light mode' : 'Switch to dark mode');
    }
    var tb = $('[data-ezp-theme]');
    if (tb) {
        tb.addEventListener('click', function () {
            var next = isDark() ? 'light' : 'dark';
            h.setAttribute('data-theme', next);
            store('ezpedia-theme', next);
            syncToggle();
        });
        if (mq && mq.addEventListener) { mq.addEventListener('change', syncToggle); }
        syncToggle();
    }

    /* the wiki menu slides in on small screens */
    var menu = $('#leftmenu'), mb = $('[data-ezp-menu]'), scrim = $('[data-ezp-scrim]');
    function setMenu(open) {
        if (!menu || !mb) { return; }
        h.classList.toggle('ezp-menu-open', open);
        mb.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (scrim) { scrim.hidden = !open; }
        if (open) { var f = $('a, button, input', menu); if (f) { f.focus(); } } else { mb.focus(); }
    }
    if (menu && mb) {
        mb.addEventListener('click', function () { setMenu(!h.classList.contains('ezp-menu-open')); });
        var mc = $('[data-ezp-menu-close]');
        if (mc) { mc.addEventListener('click', function () { setMenu(false); }); }
        if (scrim) { scrim.addEventListener('click', function () { setMenu(false); }); }
    } else if (mb) {
        mb.hidden = true;
    }

    /* the sidebar handle (wide screens): hide the wiki column to the window edge and back, remembered */
    var sh = $('[data-ezp-sidebar]');
    function syncSidebar() {
        if (!sh) { return; }
        var collapsed = h.classList.contains('ezp-sidebar-collapsed');
        var label = collapsed ? sh.getAttribute('data-label-show') : sh.getAttribute('data-label-hide');
        sh.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
        sh.setAttribute('title', label);
        var sr = $('.ezp-sr', sh); if (sr) { sr.textContent = label; }
    }
    if (sh) {
        sh.addEventListener('click', function () {
            var collapsed = !h.classList.contains('ezp-sidebar-collapsed');
            h.classList.toggle('ezp-sidebar-collapsed', collapsed);
            store('ezpedia-sidebar', collapsed ? 'collapsed' : 'open');
            syncSidebar();
        });
        syncSidebar();
    }

    /* the former one-time banner is a notification now: ezpedia2027-notify.js */

    /* search suggestions: an ARIA 1.2 combobox over ezpediasearch::suggest (debounced, stale answers dropped) */
    /* every search box with data-ezp-suggest-url gets suggestions: header, sidebar, mobile menu (2026-12-13).
       Each has its own list (data-ezp-suggest-list, default #ezp-suggest) and may cap its rows (data-ezp-suggest-max). */
    $$('[data-ezp-suggest-url]').forEach(function (input) {
        var list = d.getElementById(input.getAttribute('data-ezp-suggest-list') || 'ezp-suggest');
        if (!list || !window.fetch) { return; }
        var max = parseInt(input.getAttribute('data-ezp-suggest-max') || '0', 10) || 0, pfx = list.id + '-';
        var base = input.getAttribute('data-ezp-suggest-url') || '', timer = null, ctrl = null, active = -1, items = [], last = '';
        function close() { list.hidden = true; input.setAttribute('aria-expanded', 'false'); input.removeAttribute('aria-activedescendant'); active = -1; }
        function mark(text, q) {
            var i = text.toLowerCase().indexOf(q.toLowerCase()), frag = d.createDocumentFragment();
            if (i < 0) { frag.appendChild(d.createTextNode(text)); return frag; }
            frag.appendChild(d.createTextNode(text.slice(0, i)));
            var m = d.createElement('mark'); m.textContent = text.slice(i, i + q.length); frag.appendChild(m);
            frag.appendChild(d.createTextNode(text.slice(i + q.length)));
            return frag;
        }
        function render(q, data) {
            items = (data && data.items) || [];
            if (max) { items = items.slice(0, max); }
            list.textContent = '';
            if (!items.length) { close(); return; }
            items.forEach(function (it, i) {
                var li = d.createElement('li'), a = d.createElement('a'), t = d.createElement('span');
                li.id = pfx + i; li.setAttribute('role', 'option'); li.setAttribute('aria-selected', 'false');
                a.href = it.url; a.tabIndex = -1;
                t.appendChild(mark(it.title, q)); a.appendChild(t);
                if (it.namespace) { var ns = d.createElement('span'); ns.className = 'ezp-suggest-ns'; ns.textContent = it.namespace; a.appendChild(ns); }
                li.appendChild(a); list.appendChild(li);
            });
            list.hidden = false; input.setAttribute('aria-expanded', 'true'); active = -1;
        }
        function select(i) {
            var opts = $$('[role=option]', list);
            if (!opts.length) { return; }
            active = (i + opts.length) % opts.length;
            opts.forEach(function (o, k) { o.setAttribute('aria-selected', k === active ? 'true' : 'false'); });
            input.setAttribute('aria-activedescendant', opts[active].id);
            opts[active].scrollIntoView({ block: 'nearest' });
        }
        function lookup() {
            var q = input.value.trim();
            if (q === last) { return; }
            last = q;
            if (ctrl) { ctrl.abort(); }
            if (q.length < 2) { close(); return; }
            ctrl = window.AbortController ? new AbortController() : null;
            fetch(base + encodeURIComponent(q) + '?ContentType=json', { credentials: 'same-origin', headers: { 'Accept': 'application/json' }, signal: ctrl ? ctrl.signal : undefined })
                .then(function (r) { return r.ok ? r.json() : null; })
                .then(function (j) { if (j && input.value.trim() === q) { render(q, j.content); } })
                .catch(function () {});
        }
        input.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(lookup, 150); });
        input.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowDown') { e.preventDefault(); if (list.hidden) { last = ''; lookup(); } else { select(active + 1); } }
            else if (e.key === 'ArrowUp') { if (!list.hidden) { e.preventDefault(); select(active - 1); } }
            else if (e.key === 'Enter') { if (!list.hidden && active >= 0) { e.preventDefault(); window.location.href = items[active].url; } }
            else if (e.key === 'Escape') { if (!list.hidden) { e.preventDefault(); e.stopPropagation(); close(); } }
        });
        input.addEventListener('blur', function () { setTimeout(close, 150); });
        list.addEventListener('mousedown', function (e) { e.preventDefault(); });
    });

    /* keys: "/" focuses the search, Escape closes the menu */
    var search = $('#ezp-search-input');
    d.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && h.classList.contains('ezp-menu-open')) { setMenu(false); return; }
        if (e.key !== '/' || e.ctrlKey || e.metaKey || e.altKey || !search) { return; }
        var t = e.target, tag = t && t.tagName;
        if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || (t && t.isContentEditable)) { return; }
        e.preventDefault();
        search.focus();
        search.select();
    });

    /* automatic table of contents for long articles (four or more headings) */
    var body = $('[data-ezp-toc]');
    if (body) {
        var hs = $$('h2, h3', body).filter(function (x) { return x.textContent.trim() !== ''; });
        if (hs.length >= 4) {
            var nav = d.createElement('nav'), title = d.createElement('p'), list = d.createElement('ol'), sub = null, used = {};
            nav.className = 'ezp-toc';
            nav.setAttribute('aria-labelledby', 'ezp-toc-title');
            title.className = 'ezp-toc-title';
            title.id = 'ezp-toc-title';
            title.textContent = 'On this page';
            hs.forEach(function (x, i) {
                if (!x.id) {
                    var base = x.textContent.trim().toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') || 'section';
                    var id = base, n = 2;
                    while (used[id] || d.getElementById(id)) { id = base + '-' + n++; }
                    x.id = id;
                }
                used[x.id] = true;
                var li = d.createElement('li'), a = d.createElement('a');
                a.href = '#' + x.id;
                a.textContent = x.textContent.trim();
                li.appendChild(a);
                if (x.tagName === 'H3' && list.lastChild) {
                    if (!sub || sub.parentNode !== list.lastChild) { sub = d.createElement('ol'); sub.className = 'ezp-toc-sub'; list.lastChild.appendChild(sub); }
                    sub.appendChild(li);
                } else {
                    list.appendChild(li);
                    sub = null;
                }
            });
            nav.appendChild(title);
            nav.appendChild(list);
            var wrap = d.createElement('div');
            wrap.className = 'ezp-has-toc';
            body.parentNode.insertBefore(wrap, body);
            wrap.appendChild(nav);
            wrap.appendChild(body);
            body.classList.add('ezp-toc-body');
        }
    }

    /* copy buttons on code blocks */
    var canCopy = !!(navigator.clipboard && window.isSecureContext);
    $$('.ezp-main pre').forEach(function (pre) {
        if (!canCopy || pre.closest('.ezp-feed') || pre.textContent.trim().length < 2) { return; }
        var box = d.createElement('div'), b = d.createElement('button');
        box.className = 'ezp-code';
        b.type = 'button';
        b.className = 'ezp-copy';
        b.textContent = 'Copy';
        b.setAttribute('aria-label', 'Copy code to the clipboard');
        pre.parentNode.insertBefore(box, pre);
        box.appendChild(pre);
        box.appendChild(b);
        b.addEventListener('click', function () {
            navigator.clipboard.writeText(pre.innerText.replace(/\n$/, '')).then(function () {
                b.textContent = 'Copied';
                b.setAttribute('data-state', 'done');
                setTimeout(function () { b.textContent = 'Copy'; b.removeAttribute('data-state'); }, 2000);
            });
        });
    });
})();
