{* The colored icon of a namespace in the namespaces menu (owner 2026-12-13), used by menubox/namespaces.tpl of both designs.
   Parameter: key, the namespace node's URL name ($n.url: updated, exp, platform ...). A key without its own icon gets the
   bookmark and the neutral color (class ezp-nsi-default), so a new namespace never shows a gap.
   Markup: a span tile (gradient, gloss and glow come from the stylesheet: ezpedia2027.css in 2027,
   ezpedia-namespace-icons-classic.css in Classic) around a 24x24 line icon drawn in currentColor.
   The icons were drawn for eZpedia (2026-12-13) and carry the license of this extension (GNU GPL v2 or later).
   Decorative: aria-hidden and focusable="false"; the namespace name next to it is what a screen reader reads. *}
{def $nsi_key=cond( is_set( $key ), $key|downcase, '' )
     $nsi_known=array( 'updated', 'exp', 'platform', 'discussion', 'learning', 'solution', 'snippet', 'snippets_for_ez_publish_3',
                       'project', 'ez', 'people', 'minutes', 'about', 'new', 'help', 'basic' )}
{if $nsi_known|contains( $nsi_key )|not}{set $nsi_key='default'}{/if}
<span class="ezp-nsi ezp-nsi-{$nsi_key}" aria-hidden="true"><svg class="ezp-nsi-glyph" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
{switch match=$nsi_key}
{case match='updated'}<path d="M20 11a8 8 0 0 0-14.4-4.6L4 8"/><path d="M4 3.5V8h4.5"/><path d="M4 13a8 8 0 0 0 14.4 4.6L20 16"/><path d="M20 20.5V16h-4.5"/>{/case}
{case match='exp'}<rect x="3" y="3" width="12" height="12" rx="1.5"/><rect class="ezp-nsi-fill" x="9" y="9" width="12" height="12" rx="1.5"/>{/case}
{case match='platform'}<path class="ezp-nsi-fill" d="m12 2.5 9 5-9 5-9-5z"/><path d="m3 12 9 5 9-5"/><path d="m3 16.5 9 5 9-5"/>{/case}
{case match='basic'}<path class="ezp-nsi-fill" d="m12 2.5 8.5 4.75L12 12 3.5 7.25z"/><path d="M3.5 7.25v9.5L12 21.5l8.5-4.75v-9.5"/><path d="M12 12v9.5"/>{/case}
{case match='discussion'}<path d="M4 3.5h10a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2H9l-3.5 3v-3H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2z"/><path class="ezp-nsi-fill" d="M19 8.5h1a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-1.5v3L15 17.5h-2a2 2 0 0 1-2-2v-1"/>{/case}
{case match='learning'}<path class="ezp-nsi-fill" d="M2 9l10-5 10 5-10 5z"/><path d="M6 11v5c0 1.7 2.7 3 6 3s6-1.3 6-3v-5"/><path d="M22 9v6"/>{/case}
{case match='solution'}<path class="ezp-nsi-fill" d="M12 2.5a6.5 6.5 0 0 0-3.9 11.7c.6.5.9 1.1.9 1.8v.5h6V16c0-.7.3-1.3.9-1.8A6.5 6.5 0 0 0 12 2.5z"/><path d="M9.5 19.5h5"/><path d="M10.5 22h3"/>{/case}
{case match='snippet'}<path d="m8 7-5 5 5 5"/><path d="m16 7 5 5-5 5"/><path d="m13.5 4-3 16"/>{/case}
{case match='snippets_for_ez_publish_3'}<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6"/><path d="m10 13-2 2 2 2"/><path d="m14 13 2 2-2 2"/>{/case}
{case match='project'}<path class="ezp-nsi-fill" d="M5.5 7.5H9a2 2 0 1 1 4 0h3.5V11a2 2 0 1 1 0 4v3.5H13a2 2 0 1 0-4 0H5.5V15a2 2 0 1 0 0-4z"/>{/case}
{case match='ez'}<path d="M2 5.5C4.5 4 8 4 12 6c4-2 7.5-2 10-.5V19c-2.5-1.5-6-1.5-10 .5-4-2-7.5-2-10-.5z"/><path d="M12 6v13.5"/>{/case}
{case match='people'}<circle class="ezp-nsi-fill" cx="9.5" cy="8" r="3.5"/><path d="M3 20v-1.5A3.5 3.5 0 0 1 6.5 15h6a3.5 3.5 0 0 1 3.5 3.5V20"/><path d="M15.5 4.6a3.5 3.5 0 0 1 0 6.8"/><path d="M21 20v-1.5a3.5 3.5 0 0 0-2.5-3.3"/>{/case}
{case match='minutes'}<path class="ezp-nsi-fill" d="M9 3h6v3.5H9z"/><path d="M15 5h2a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h2"/><path d="M9 12h6"/><path d="M9 16h4"/>{/case}
{case match='about'}<circle cx="12" cy="12" r="9"/><path d="M12 11v5.5"/><path d="M12 7.5h.01"/>{/case}
{case match='new'}<path class="ezp-nsi-fill" d="M11 3l1.8 5.2L18 10l-5.2 1.8L11 17l-1.8-5.2L4 10l5.2-1.8z"/><path d="M19 14.5l.7 1.8 1.8.7-1.8.7L19 19.5l-.7-1.8-1.8-.7 1.8-.7z"/>{/case}
{case match='help'}<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="3.5"/><path d="m5.6 5.6 3.9 3.9"/><path d="m14.5 14.5 3.9 3.9"/><path d="m18.4 5.6-3.9 3.9"/><path d="m9.5 14.5-3.9 3.9"/>{/case}
{case}<path class="ezp-nsi-fill" d="M6 3h12v18l-6-4-6 4z"/>{/case}
{/switch}
</svg></span>
{undef $nsi_key $nsi_known}
