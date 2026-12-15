/* ezpedia2027: the member directory's search (/users, 2026-12-13). The form sends the name as a view parameter,
   <directory>/(q)/<name> (keeping the chosen sort), never as a GET query. Vanilla, no library; does nothing on pages
   without the form. */
(function (d) {
    'use strict';
    var form = d.querySelector('form[data-ezp-users-form]');
    if (!form) { return; }
    form.addEventListener('submit', function (ev) {
        ev.preventDefault();
        var input = form.querySelector('input[name="q"]');
        var q = (input ? input.value : '').replace(/[\u0000-\u001f<>"'`\\\/]+/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 60);
        var base = form.getAttribute('data-ezp-users-form').replace(/\/+$/, '');
        window.location.href = q ? base + '/(q)/' + encodeURIComponent(q) : base;
    });
})(document);
