{* ezpedia2027: the footer's page tools (owner 2026-12-13): this page as Print, OPML and Outline, the kernel's layout
   sets (/layout/set/<set>/<this address>; settings/layout.ini [print], [opml], [outline]), then eZpedia's list of all
   its feeds (/opml, module view rss/opml). Built as the default design builds them (sevenx_themes_media
   pagelayout/footer/page_formats.tpl): the address as asked for, view parameters put back. The pagelayout is not
   view-cached, so the address is always this request's. Icons: printer and list-nested from Bootstrap Icons (MIT),
   the OPML tile from parts/feed_icon_opml.tpl. Styles: ezpedia2027-pagetools.css (tokens only). *}
{def $pt_here = cond( is_set( $requested_uri_string ), $requested_uri_string|trim( '/' ), '' )}
{if and( $pt_here|contains( '/(' )|not, is_set( $module_result.view_parameters ), is_array( $module_result.view_parameters ) )}
    {foreach $module_result.view_parameters as $pt_name => $pt_value}
        {if or( is_array( $pt_value ), is_object( $pt_value ), $pt_value|eq( false() ), $pt_value|eq( '' ), and( $pt_name|eq( 'offset' ), $pt_value|int|eq( 0 ) ) )}{continue}{/if}
        {set $pt_here = concat( $pt_here, '/(', $pt_name, ')/', $pt_value )}
    {/foreach}
{/if}
<nav class="ezp-pagetools" aria-label="{'This page in other formats'|i18n( 'design/ezpedia2027' )}">
    <ul class="ezp-pagetools-list">
        <li><a class="ezp-pagetool" href={concat( '/layout/set/print/', $pt_here )|ezurl} rel="nofollow" title="{'Print this page'|i18n( 'design/ezpedia2027' )}"><svg class="ezp-pagetool-icon" viewBox="0 0 16 16" width="16" height="16" aria-hidden="true" focusable="false"><path d="M2.5 8a.5.5 0 1 0 0-1 .5.5 0 0 0 0 1"/><path d="M5 1a2 2 0 0 0-2 2v2H2a2 2 0 0 0-2 2v3a2 2 0 0 0 2 2h1v1a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2v-1h1a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-1V3a2 2 0 0 0-2-2zM4 3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2H4zm1 5a2 2 0 0 0-2 2v1H2a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1h-1v-1a2 2 0 0 0-2-2zm7 2v3a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1v-3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1"/></svg><span>{'Print'|i18n( 'design/ezpedia2027' )}</span></a></li>
        <li><a class="ezp-pagetool" href={concat( '/layout/set/opml/', $pt_here )|ezurl} type="text/x-opml" rel="nofollow" title="{'This page as OPML'|i18n( 'design/ezpedia2027' )}">{include uri='design:parts/feed_icon_opml.tpl' class='ezp-pagetool-icon'}<span>OPML</span></a></li>
        <li><a class="ezp-pagetool" href={concat( '/layout/set/outline/', $pt_here )|ezurl} rel="nofollow" title="{'Outline of this page'|i18n( 'design/ezpedia2027' )}"><svg class="ezp-pagetool-icon" viewBox="0 0 16 16" width="16" height="16" aria-hidden="true" focusable="false"><path fill-rule="evenodd" d="M4.5 11.5A.5.5 0 0 1 5 11h10a.5.5 0 0 1 0 1H5a.5.5 0 0 1-.5-.5m-2-4A.5.5 0 0 1 3 7h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5m-2-4A.5.5 0 0 1 1 3h10a.5.5 0 0 1 0 1H1a.5.5 0 0 1-.5-.5"/></svg><span>{'Outline'|i18n( 'design/ezpedia2027' )}</span></a></li>
        <li class="ezp-pagetools-feeds"><a class="ezp-pagetool" href={'/opml'|ezurl} type="text/x-opml" title="{'Every eZpedia RSS and Atom feed in one OPML list'|i18n( 'design/ezpedia2027' )}">{include uri='design:parts/feed_icon_opml.tpl' class='ezp-pagetool-icon'}<span>{'All feeds (OPML)'|i18n( 'design/ezpedia2027' )}</span></a></li>
    </ul>
</nav>
{undef $pt_here}
