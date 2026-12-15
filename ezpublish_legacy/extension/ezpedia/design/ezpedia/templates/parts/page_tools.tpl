{* Classic: the footer's page tools (owner 2026-12-13): this page as Print, OPML and Outline, the kernel's layout sets
   (/layout/set/<set>/<this address>; settings/layout.ini [print], [opml], [outline]), then eZpedia's list of all its
   feeds (/opml). Same links as the 2027 design (design/ezpedia2027/templates/parts/page_tools.tpl), drawn as the classic
   footer's small centered link line. Styles: ezpedia-pagetools-classic.css. *}
{def $pt_here = cond( is_set( $requested_uri_string ), $requested_uri_string|trim( '/' ), '' )}
{if and( $pt_here|contains( '/(' )|not, is_set( $module_result.view_parameters ), is_array( $module_result.view_parameters ) )}
    {foreach $module_result.view_parameters as $pt_name => $pt_value}
        {if or( is_array( $pt_value ), is_object( $pt_value ), $pt_value|eq( false() ), $pt_value|eq( '' ), and( $pt_name|eq( 'offset' ), $pt_value|int|eq( 0 ) ) )}{continue}{/if}
        {set $pt_here = concat( $pt_here, '/(', $pt_name, ')/', $pt_value )}
    {/foreach}
{/if}
<ul class="ezp-classic-pagetools" aria-label="{'This page in other formats'|i18n( 'design/ezpedia' )}">
    <li><a href={concat( '/layout/set/print/', $pt_here )|ezurl} rel="nofollow" title="{'Print this page'|i18n( 'design/ezpedia' )}"><svg class="ezp-classic-pagetool-icon" viewBox="0 0 16 16" width="14" height="14" aria-hidden="true" focusable="false"><path d="M2.5 8a.5.5 0 1 0 0-1 .5.5 0 0 0 0 1"/><path d="M5 1a2 2 0 0 0-2 2v2H2a2 2 0 0 0-2 2v3a2 2 0 0 0 2 2h1v1a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2v-1h1a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-1V3a2 2 0 0 0-2-2zM4 3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2H4zm1 5a2 2 0 0 0-2 2v1H2a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1h-1v-1a2 2 0 0 0-2-2zm7 2v3a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1v-3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1"/></svg>{'Print'|i18n( 'design/ezpedia' )}</a></li>
    <li><a href={concat( '/layout/set/opml/', $pt_here )|ezurl} type="text/x-opml" rel="nofollow" title="{'This page as OPML'|i18n( 'design/ezpedia' )}">{include uri='design:parts/feed_icon_opml.tpl' class='ezp-classic-pagetool-icon' size=14}OPML</a></li>
    <li><a href={concat( '/layout/set/outline/', $pt_here )|ezurl} rel="nofollow" title="{'Outline of this page'|i18n( 'design/ezpedia' )}"><svg class="ezp-classic-pagetool-icon" viewBox="0 0 16 16" width="14" height="14" aria-hidden="true" focusable="false"><path fill-rule="evenodd" d="M4.5 11.5A.5.5 0 0 1 5 11h10a.5.5 0 0 1 0 1H5a.5.5 0 0 1-.5-.5m-2-4A.5.5 0 0 1 3 7h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5m-2-4A.5.5 0 0 1 1 3h10a.5.5 0 0 1 0 1H1a.5.5 0 0 1-.5-.5"/></svg>{'Outline'|i18n( 'design/ezpedia' )}</a></li>
    <li><a href={'/opml'|ezurl} type="text/x-opml" title="{'Every eZpedia RSS and Atom feed in one OPML list'|i18n( 'design/ezpedia' )}">{include uri='design:parts/feed_icon_opml.tpl' class='ezp-classic-pagetool-icon' size=14}{'All feeds (OPML)'|i18n( 'design/ezpedia' )}</a></li>
</ul>
{undef $pt_here}
