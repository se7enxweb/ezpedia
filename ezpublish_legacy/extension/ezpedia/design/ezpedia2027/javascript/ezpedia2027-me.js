/* ezpedia2027: signed-in pages from the shared cache (2026-12-14).
 * The front cache gives a signed-in visitor most pages exactly as it keeps them for everybody (rendered for nobody),
 * so being signed in costs no page render. This fills the personal parts of such a page from one small request,
 * ezpediame::state: the account links, the "Create article" and "Current visitors" boxes, the forum's post buttons and
 * the Edit buttons of the visitor's own posts, and the language of the article's Edit link. Each part is a slot in the
 * page ([data-ezp-me]); the answer carries the same markup a page rendered for the visitor has.
 * No flicker (2026-12-14): while the is_logged_in cookie is there the anonymous account links never show (the
 * pre-paint guard keeps them a hidden placeholder of the same size). The last answer of this tab is kept in
 * sessionStorage (ezp-me, 5 minutes): the account links are painted from it before the first paint (ezpMePaint in
 * the pagelayout), the other page-wide parts here at once, and the answer is then refreshed in the background.
 * Signing out, or an answer that says "not signed in", drops it.
 * Nothing happens for an anonymous visitor (no is_logged_in cookie) or on a page rendered for the visitor
 * (body[data-ezp-me-live]). Vanilla, no library. */
(function (w, d) {
  'use strict';
  var h = d.documentElement, KEY = 'ezp-me', TTL = 300000;
  function done() { h.className = h.className.replace(/\s*ezp-me-pending/g, ''); }
  function store(r) {
    try {
      var html = r.html || {};
      w.sessionStorage.setItem(KEY, JSON.stringify({ t: Date.now(), u: r.user_id, a: html.account, c: html.create || '',
                                                     s: html.users || '', e: r.edit_suffix || '', l: r.list_limit || '' }));
    } catch (e) {}
  }
  function forget() { try { w.sessionStorage.removeItem(KEY); } catch (e) {} }
  function remembered() {
    try {
      var c = JSON.parse(w.sessionStorage.getItem(KEY) || 'null');
      return c && Date.now() - c.t < TTL ? c : null;
    } catch (e) { return null; }
  }
  // every sign-out link drops the remembered answer (the next page has no is_logged_in cookie and drops it too)
  d.addEventListener('click', function (ev) {
    var a = ev.target && ev.target.closest ? ev.target.closest('a[href*="/logout"]') : null;
    if (a) { forget(); }
  }, true);
  function start() {
    var b = d.body;
    if (!b || !/(^|;\s*)is_logged_in=true(;|$)/.test(d.cookie) || b.hasAttribute('data-ezp-me-live') || !b.getAttribute('data-ezp-me-url')) { done(); return; }
    var c = remembered();
    if (c) {
      apply({ logged_in: true, user_id: c.u, html: { account: c.a, create: c.c, users: c.s }, edit_suffix: c.e, list_limit: c.l });
      done();
    }
    var posts = [], slots = d.querySelectorAll('[data-ezp-me="post-edit"]');
    for (var i = 0; i < slots.length && posts.length < 200; i++) {
      var id = parseInt(slots[i].getAttribute('data-ezp-me-object'), 10);
      if (id > 0) { posts.push(id); }
    }
    var actions = [], aslots = d.querySelectorAll('[data-ezp-me="forum-actions"]');
    for (var j = 0; j < aslots.length && actions.length < 10; j++) {
      var n = parseInt(aslots[j].getAttribute('data-ezp-me-node'), 10), cl = aslots[j].getAttribute('data-ezp-me-class');
      if (n > 0 && /^forum_(topic|reply)$/.test(cl)) { actions.push(n + '-' + cl); }
    }
    var url = b.getAttribute('data-ezp-me-url') + '::' + (parseInt(b.getAttribute('data-ezp-me-node'), 10) || 0) +
              '::' + (posts.join('.') || '-') + '::' + (actions.join('.') || '-') + '?ContentType=json';
    var x = new XMLHttpRequest();
    x.open('GET', url, true);
    x.timeout = 15000;
    x.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
    x.onload = function () {
      var r = null;
      try { r = JSON.parse(x.responseText); r = r && r.content ? r.content : r; } catch (e) { r = null; }
      if (r && r.logged_in) { apply(r); store(r); }
      else if (r && r.logged_in === false) { forget(); }
      done();
    };
    x.onerror = x.ontimeout = done;
    x.send();
  }
  function fill(sel, html) {
    var el = d.querySelector(sel);
    if (el && typeof html === 'string') { el.innerHTML = html; }
  }
  function apply(r) {
    var html = r.html || {};
    fill('[data-ezp-me="account"]', html.account);
    var create = d.querySelectorAll('[data-ezp-me="create"]'), users = d.querySelectorAll('[data-ezp-me="users"]'), k;
    for (k = 0; k < create.length; k++) { create[k].innerHTML = html.create || ''; }
    for (k = 0; k < users.length; k++) { users[k].innerHTML = html.users || ''; }
    var edits = r.post_edit || {}, ps = d.querySelectorAll('[data-ezp-me="post-edit"]');
    for (k = 0; k < ps.length; k++) {
      var oid = ps[k].getAttribute('data-ezp-me-object');
      if (edits[oid]) { ps[k].innerHTML = edits[oid]; }
    }
    var acts = r.forum_actions || {}, as = d.querySelectorAll('[data-ezp-me="forum-actions"]');
    for (k = 0; k < as.length; k++) {
      var key = as[k].getAttribute('data-ezp-me-node') + '-' + as[k].getAttribute('data-ezp-me-class');
      if (typeof acts[key] === 'string') { as[k].outerHTML = acts[key]; }
    }
    if (r.edit_suffix) {
      // the link's own href is kept once, so the remembered answer and the fresh one never add the suffix twice
      var ls = d.querySelectorAll('a[data-ezp-me="edit-link"]');
      for (k = 0; k < ls.length; k++) {
        var base = ls[k].getAttribute('data-ezp-me-href') || ls[k].getAttribute('href');
        if (!ls[k].hasAttribute('data-ezp-me-href')) { ls[k].setAttribute('data-ezp-me-href', base); }
        if (base && base.indexOf('/f/') < 0) { ls[k].setAttribute('href', base + r.edit_suffix); }
      }
    }
    try { d.dispatchEvent(new CustomEvent('ezp:me', { detail: { user_id: r.user_id, list_limit: r.list_limit || '' } })); } catch (e) {}
  }
  if (d.readyState === 'loading') { d.addEventListener('DOMContentLoaded', start); } else { start(); }
})(window, document);
