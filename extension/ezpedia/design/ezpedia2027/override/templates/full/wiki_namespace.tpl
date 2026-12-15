{* ezpedia2027: a namespace page (every wiki_namespace full view but /updated and /new: /exp, /platform, /ez ...), owner
   2026-12-13: the same cards, bar, view switch and script as /updated (parts/upd_view_switch.tpl, parts/upd_results.tpl,
   ezpedia2027-updated.css/js). Classic keeps design/wiki full/wiki_namespace.tpl.
   Data: fetch( 'ezpedia', 'namespace_list' ), the articles right under this namespace taken from the cached /updated
   list (no query per article, none at all when the list is cached), in the namespace's own sort order; 75 a page with
   (offset) (Simple view: all on one page).
   Order (owner 2026-12-13): "Recently updated" first and by default (this namespace's articles, newest change first),
   then "A–Z" with (sort)/name; both swap only the results with script (layout set "ezpupd", pushState) and are plain
   links without. Live updates: ezpediaupdated::nspage::<node id>. A second, separate row leads to /updated and the
   other namespace pages (swapped in whole with script). View: (view)/list or (view)/simple, else the remembered
   choice (localStorage ezpedia-list-view), Cards by default.
   Page size (owner 2026-12-14): (limit)/25|50|100|250|500, (limit)/0 for "All" (numeric, so the request shield's
   view parameter rules accept it; a word like "all" is refused there) (wiki.ini [NamespaceSettings] ListLimits, AllMax), else
   the default (75, Simple: 2000). "All" lists every article on one page. The choice is remembered by the script
   (localStorage ezpedia-list-limit, and ezpreference ezpedia_list_limit for signed-in users) and kept in every link of
   the page; the shared cache stays safe because the limit is only ever in the address. *}
{def $ns_view=cond( and( is_set( $view_parameters.view ), array( 'list', 'simple' )|contains( $view_parameters.view ) ), $view_parameters.view, '' )
     $ns_limits=ezini( 'NamespaceSettings', 'ListLimits', 'wiki.ini' )
     $ns_plimit=first_set( $view_parameters.limit, '' )
     $ns_limit=cond( $ns_view|eq( 'simple' ), 2000, 75 )
     $ns_limitsuffix=''
     $ns_offset=first_set( $view_parameters.offset, 0 )
     $ns_vpbase=''
     $ns_sort=cond( and( is_set( $view_parameters.sort ), $view_parameters.sort|eq( 'name' ) ), 'name', '' )
     $ns_list=false()
     $ns_url=$node.url|wash
     $ns_icons=hash()
     $ns_icon=''
     $ns_viewsuffix=cond( $ns_view, concat( '/(view)/', $ns_view ), '' )
     $ns_feeds_updated=array( 'ez', 'solution', 'project', 'historical', 'updated', 'changelog', 'about', 'discussion', 'snippet', 'learning' )
     $ns_feeds_none=array( 'minutes', 'help', 'people', 'f' )}
{if $ns_plimit|eq( '0' )}{set $ns_limit=ezini( 'NamespaceSettings', 'AllMax', 'wiki.ini' )|int}{elseif $ns_limits|contains( $ns_plimit )}{set $ns_limit=$ns_plimit|int}{else}{set $ns_plimit=''}{/if}
{if $ns_plimit|ne( '' )}{set $ns_limitsuffix=concat( '/(limit)/', $ns_plimit )}{/if}
{if $ns_sort}{set $ns_vpbase=concat( $ns_vpbase, '/(sort)/', $ns_sort )}{/if}{set $ns_vpbase=concat( $ns_vpbase, $ns_viewsuffix )}
{set $ns_list=fetch( 'ezpedia', 'namespace_list', hash( 'node_id', $node.node_id,
                                                         'sort_field', cond( $ns_sort, 'name', 'modified' ),
                                                         'sort_asc', cond( $ns_sort, true(), false() ),
                                                         'offset', $ns_offset,
                                                         'limit', $ns_limit ) )}
{foreach $ns_list.namespaces as $ns}{set-block variable=ns_icon}{include uri='design:parts/namespace_icon.tpl' key=$ns.key}{/set-block}{set $ns_icons=$ns_icons|merge( hash( $ns.key, $ns_icon ) )}{/foreach}
<section class="ezp-upd ezp-upd-ns" data-ezp-upd{if $ns_view} data-density="{$ns_view}" data-ezp-view-ssr="1"{/if} data-ezp-upd-param="sort" data-ezp-upd-sig-url={concat( '/ezjscore/call/ezpediaupdated::nspage::', $node.node_id )|ezurl} data-ezp-upd-page={concat( '/', $node.url )|ezurl} data-ezp-upd-frag={concat( '/layout/set/ezpupd/', $node.url )|ezurl} aria-labelledby="ezp-upd-title">
<script>{literal}(function(s){if(s.hasAttribute('data-ezp-view-ssr')){return;}try{var v=localStorage.getItem('ezpedia-list-view')||localStorage.getItem('ezpedia-updated-density');if(v==='list'||v==='simple'){s.setAttribute('data-density',v);}}catch(e){}})(document.currentScript.parentNode);{/literal}</script>
    <header class="ezp-upd-head">
        <h1 id="ezp-upd-title" class="ezp-upd-title">{include uri='design:parts/namespace_icon.tpl' key=$node.url}<span>{$node.name|wash}</span></h1>
        <p class="ezp-upd-intro">{if $ns_list.count|ne( 0 )}{$ns_list.count} {/if}{if $node.name|ne( 'People' )}{'articles in this namespace'|i18n( 'design/ezpedia2027' )}{else}{'people in this namespace. Create your own personal page on eZpedia!'|i18n( 'design/ezpedia2027' )}{/if}</p>
        {include uri='design:parts/translation_tabs.tpl' node=$node}
    </header>
    <div class="ezp-upd-bar">
        <div class="ezp-upd-tools">
            <p class="ezp-feedlinks ezp-upd-feeds">{if $ns_feeds_updated|contains( $ns_url )}<a class="rss-link" href="/rss/updated/{$ns_url}" title="eZpedia {$ns_url} content RSS feed"><img src={'images/icons/feed/feed-icon-16x16.png'|ezdesign} width="16" height="16" alt="" />RSS</a><a class="atom-link" href="/rss/updated/{$ns_url}/atom" title="eZpedia {$ns_url} content Atom feed">Atom</a>{elseif $ns_feeds_none|contains( $ns_url )|not}<a class="rss-link" href="/rss/feed/{$ns_url}" title="eZpedia {$ns_url} new article RSS feed"><img src={'images/icons/feed/feed-icon-16x16.png'|ezdesign} width="16" height="16" alt="" />RSS</a><a class="atom-link" href="/rss/feed/{$ns_url}-atom" title="eZpedia {$ns_url} new article Atom feed">Atom</a>{/if}<a class="opml-link" href="/opml" title="{'All eZpedia feeds (OPML)'|i18n( 'design/ezpedia2027' )}">OPML</a></p>
            {include uri='design:parts/upd_view_switch.tpl' page_uri=concat( '/', $node.url ) view_parameters=$view_parameters mode=cond( $ns_view, $ns_view, 'cards' )}
            <nav class="ezp-upd-psize" aria-labelledby="ezp-upd-psize-label" data-ezp-limit-nav data-ezp-limit-pref={'/user/preferences/set_and_exit/ezpedia_list_limit'|ezurl}>
                <span id="ezp-upd-psize-label" class="ezp-upd-psize-label">{'Per page'|i18n( 'design/ezpedia2027' )}</span>
                {foreach $ns_limits|append( '0' ) as $ns_l}<a class="ezp-upd-psize-btn" href={concat( '/', $node.url, $ns_vpbase, '/(limit)/', $ns_l )|ezurl} rel="nofollow" data-ezp-limit="{$ns_l|wash}"{if $ns_plimit|eq( $ns_l )} aria-current="true"{/if}>{if $ns_l|eq( '0' )}{'All'|i18n( 'design/ezpedia2027' )}{else}{$ns_l|wash}{/if}{if $ns_l|eq( '0' )}<span class="ezp-sr"> ({$ns_list.count})</span>{/if}</a>{/foreach}
            </nav>
        </div>
        <div class="ezp-upd-filter ezp-upd-sort" role="group" aria-label="{'Order'|i18n( 'design/ezpedia2027' )}">
            <a class="ezp-upd-fchip is-state" href={concat( '/', $node.url, $ns_viewsuffix, $ns_limitsuffix )|ezurl} role="button" data-ezp-ns="" aria-pressed="{cond( $ns_sort, 'false', 'true' )}"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/></svg><span>{'Recently updated'|i18n( 'design/ezpedia2027' )}</span></a>
            <a class="ezp-upd-fchip is-state" href={concat( '/', $node.url, '/(sort)/name', $ns_viewsuffix, $ns_limitsuffix )|ezurl} role="button" data-ezp-ns="name" aria-pressed="{cond( $ns_sort, 'true', 'false' )}"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M4 17 7.5 7 11 17"/><path d="M5.2 13.5h4.6"/><path d="M14 7h6l-6 10h6"/></svg><span>{'A–Z'|i18n( 'design/ezpedia2027' )}</span></a>
        </div>
        {if $ns_list.namespaces|count|gt( 1 )}
        <nav class="ezp-upd-filter ezp-upd-elsewhere" aria-label="{'Other pages'|i18n( 'design/ezpedia2027' )}">
            <span class="ezp-upd-elsewhere-label">{'Go to'|i18n( 'design/ezpedia2027' )}</span>
            <a class="ezp-upd-fchip is-all ezp-nsi-updated" href={concat( '/updated', $ns_viewsuffix )|ezurl} data-ezp-nav="page">{include uri='design:parts/namespace_icon.tpl' key='updated'}<span>{'Updated'|i18n( 'design/ezpedia2027' )}</span> <span class="ezp-upd-fcount">{$ns_list.total}</span></a>
            {foreach $ns_list.namespaces as $ns}<a class="ezp-upd-fchip ezp-nsi-{$ns.key|wash}" href={concat( '/', $ns.key, $ns_viewsuffix, $ns_limitsuffix )|ezurl} data-ezp-nav="page"{if $ns.key|eq( $ns_list.namespace )} aria-current="page"{/if}>{$ns_icons[$ns.key]}<span>{$ns.name|wash}</span> <span class="ezp-upd-fcount">{$ns.count}</span></a>{/foreach}
        </nav>
        {/if}
    </div>

    {include uri='design:parts/upd_results.tpl' items=$ns_list.items count=$ns_list.count offset=$ns_offset limit=$ns_limit
             page_uri=concat( '/', $node.url ) view_parameters=$view_parameters icons=$ns_icons ns_active=$ns_sort label=''
             empty='No articles in this namespace yet.'|i18n( 'design/ezpedia2027' )|wash}
    <p class="ezp-sr" role="status" aria-live="polite" data-ezp-upd-status></p>
</section>
{undef $ns_limits $ns_plimit $ns_limitsuffix $ns_vpbase $ns_view $ns_limit $ns_offset $ns_sort $ns_list $ns_url $ns_icons $ns_icon $ns_viewsuffix $ns_feeds_updated $ns_feeds_none}
