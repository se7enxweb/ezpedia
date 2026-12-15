{* ezpedia2027: a list page of recently changed articles as cards (owner 2026-12-13), shared by full/updated.tpl
   (/updated, newest change first) and full/new.tpl (/new, newest first published), with the pieces
   parts/upd_view_switch.tpl and parts/upd_results.tpl, ezpedia2027-updated.css and ezpedia2027-updated.js.
   Parameters: node, view_parameters, sort ('modified' or 'published'), class_filter, class_filter_type, limit,
   page_uri ('/updated'), icon_key, intro, rss, atom, feed_title, sig_method (ezjscore ezpediaupdated::<method>).
   Data: one page of the cached fetch( 'ezpedia', 'recent' ) list (ezpediaRecentList, no other query), the offset as
   a view parameter; the namespace filter (namespace)/<url name> filters the cached list (cached per namespace) and the
   buttons are links (without script) or swap only #ezp-upd-results (with script, layout set "ezpupd", pushState).
   View: (view)/list or (view)/simple, else the remembered choice (localStorage ezpedia-list-view, applied by the
   inline line before the first paint). Live updates: the signature ezpediaupdated::<sig_method>[::<namespace>]
   (ETag, 304) polled while the tab is visible; see ezpedia2027-updated.js. *}
{def $page_limit=$limit
     $upd_ns=cond( is_set( $view_parameters.namespace ), $view_parameters.namespace|downcase, '' )
     $upd_view=cond( and( is_set( $view_parameters.view ), array( 'list', 'simple' )|contains( $view_parameters.view ) ), $view_parameters.view, '' )
     $upd_offset=first_set( $view_parameters.offset, 0 )
     $recent=fetch( 'ezpedia', 'recent', hash( 'sort', $sort,
                                               'offset', $upd_offset,
                                               'limit', $page_limit,
                                               'class_filter', $class_filter,
                                               'class_filter_type', $class_filter_type,
                                               'namespace', $upd_ns,
                                               'with_namespaces', true() ) )
     $upd_total=first_set( $recent.total, $recent.count )
     $upd_active=''
     $upd_icons=hash()
     $upd_icon=''
     $upd_viewsuffix=cond( $upd_view, concat( '/(view)/', $upd_view ), '' )}
{* each namespace's icon is rendered once and reused by the filter and every card (perf: no include per row) *}
{foreach $recent.namespaces as $ns}{if $ns.key|eq( $recent.namespace )}{set $upd_active=$ns.name}{/if}{set-block variable=upd_icon}{include uri='design:parts/namespace_icon.tpl' key=$ns.key}{/set-block}{set $upd_icons=$upd_icons|merge( hash( $ns.key, $upd_icon ) )}{/foreach}
<section class="ezp-upd" data-ezp-upd{if $upd_view} data-density="{$upd_view}" data-ezp-view-ssr="1"{/if} data-ezp-upd-sig-url={concat( '/ezjscore/call/ezpediaupdated::', $sig_method )|ezurl} data-ezp-upd-page={$page_uri|ezurl} data-ezp-upd-frag={concat( '/layout/set/ezpupd', $page_uri )|ezurl} aria-labelledby="ezp-upd-title">
<script>{literal}(function(s){if(s.hasAttribute('data-ezp-view-ssr')){return;}try{var v=localStorage.getItem('ezpedia-list-view')||localStorage.getItem('ezpedia-updated-density');if(v==='list'||v==='simple'){s.setAttribute('data-density',v);}}catch(e){}})(document.currentScript.parentNode);{/literal}</script>
    <header class="ezp-upd-head">
        <h1 id="ezp-upd-title" class="ezp-upd-title">{include uri='design:parts/namespace_icon.tpl' key=$icon_key}<span>{$node.name|wash}</span></h1>
        <p class="ezp-upd-intro">{$intro|wash}</p>
    </header>
    <div class="ezp-upd-bar">
        <div class="ezp-upd-tools">
            <p class="ezp-feedlinks ezp-upd-feeds"><a class="rss-link" href="{$rss|wash}" title="{$feed_title|wash} RSS feed"><img src={'images/icons/feed/feed-icon-16x16.png'|ezdesign} width="16" height="16" alt="" />RSS</a><a class="atom-link" href="{$atom|wash}" title="{$feed_title|wash} Atom feed">Atom</a><a class="opml-link" href="/opml" title="{'All eZpedia feeds (OPML)'|i18n( 'design/ezpedia2027' )}">OPML</a></p>
            {include uri='design:parts/upd_view_switch.tpl' page_uri=$page_uri view_parameters=$view_parameters mode=cond( $upd_view, $upd_view, 'cards' )}
        </div>
        {if $recent.namespaces|count|gt( 1 )}
        <nav class="ezp-upd-filter" aria-label="{'Filter by namespace'|i18n( 'design/ezpedia2027' )}">
            {* the unfiltered list; on /updated it is the "Updated" chip (owner 2026-12-13), elsewhere "All", and /new also
               offers "Updated" as a link to /updated (its whole list, swapped in with script) *}
            {if $page_uri|eq( '/updated' )}
            <a class="ezp-upd-fchip is-all ezp-nsi-updated" href={concat( '/updated', $upd_viewsuffix )|ezurl} role="button" data-ezp-ns="" aria-pressed="{cond( $recent.namespace|eq( '' ), 'true', 'false' )}">{include uri='design:parts/namespace_icon.tpl' key='updated'}<span>{'Updated'|i18n( 'design/ezpedia2027' )}</span> <span class="ezp-upd-fcount">{$upd_total}</span></a>
            {else}
            <a class="ezp-upd-fchip is-all" href={concat( $page_uri, $upd_viewsuffix )|ezurl} role="button" data-ezp-ns="" aria-pressed="{cond( $recent.namespace|eq( '' ), 'true', 'false' )}">{'All'|i18n( 'design/ezpedia2027' )} <span class="ezp-upd-fcount">{$upd_total}</span></a>
            <a class="ezp-upd-fchip ezp-nsi-updated" href={concat( '/updated', $upd_viewsuffix )|ezurl} data-ezp-nav="page">{include uri='design:parts/namespace_icon.tpl' key='updated'}<span>{'Updated'|i18n( 'design/ezpedia2027' )}</span> <span class="ezp-upd-fcount">{fetch( 'ezpedia', 'recent', hash( 'sort', 'modified', 'offset', 0, 'limit', 1, 'class_filter', array( 'forum_topic', 'forum_reply' ), 'class_filter_type', 'exclude' ) ).count}</span></a>
            {/if}
            {foreach $recent.namespaces as $ns}<a class="ezp-upd-fchip ezp-nsi-{$ns.key|wash}" href={concat( $page_uri, '/(namespace)/', $ns.key, $upd_viewsuffix )|ezurl} role="button" data-ezp-ns="{$ns.key|wash}" aria-pressed="{cond( $recent.namespace|eq( $ns.key ), 'true', 'false' )}">{$upd_icons[$ns.key]}<span>{$ns.name|wash}</span> <span class="ezp-upd-fcount">{$ns.count}</span></a>{/foreach}
        </nav>
        {/if}
        <p class="ezp-upd-pill-wrap"><button type="button" class="ezp-upd-pill" data-ezp-upd-pill hidden><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 19V5"/><path d="m5 12 7-7 7 7"/></svg><span data-ezp-upd-pill-text></span></button></p>
    </div>

    {include uri='design:parts/upd_results.tpl' items=$recent.items count=$recent.count offset=$upd_offset limit=$page_limit
             page_uri=$page_uri view_parameters=$view_parameters icons=$upd_icons ns_active=$recent.namespace
             label=cond( $upd_active, concat( ' ', 'in'|i18n( 'design/ezpedia2027' ), ' ', $upd_active ), '' )
             empty=cond( $upd_ns, concat( 'No recently updated article in this namespace.'|i18n( 'design/ezpedia2027' )|wash, ' <a href=', $page_uri|ezurl, '>', 'Show all'|i18n( 'design/ezpedia2027' )|wash, '</a>' ), "There is no new content since your last visit."|i18n( "design/standard/content/newcontent" )|wash )}
    <p class="ezp-sr" role="status" aria-live="polite" data-ezp-upd-status></p>
</section>
{undef $page_limit $upd_ns $upd_view $upd_offset $recent $upd_total $upd_active $upd_icons $upd_icon $upd_viewsuffix}
