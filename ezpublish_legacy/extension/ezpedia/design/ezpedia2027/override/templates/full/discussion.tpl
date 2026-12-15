{* ezpedia2027: /discussion (the forums folder, object 56310), owner 2026-12-13: the forum topics as cards, with the
   same pieces as /updated (parts/upd_view_switch.tpl, parts/upd_results.tpl kind=topics, ezpedia2027-updated.css/js,
   the layout set "ezpupd" for the swapped results). Classic keeps design/wiki full/discussion.tpl.
   Data: fetch( 'ezpedia', 'discussion_list' ), the topics grouped once from the cached forum list (reply count, newest
   post, its author, time and excerpt; no query per topic). 24 a page with (offset).
   Filter: (filter)/unanswered or (filter)/f<forum node id>, links without script, swapped results with script.
   Live updates: ezjscore ezpediaupdated::discussions[::<filter>] (ETag, 304), a "N new posts" pill.
   At the top a link to the eZpedia Exp Discussion Forums (live, low traffic; owner 2026-12-13). *}
{def $d_limit=24
     $d_filter=cond( is_set( $view_parameters.filter ), $view_parameters.filter|downcase, '' )
     $d_view=cond( and( is_set( $view_parameters.view ), array( 'list', 'simple' )|contains( $view_parameters.view ) ), $view_parameters.view, '' )
     $d_offset=first_set( $view_parameters.offset, 0 )
     $d_list=fetch( 'ezpedia', 'discussion_list', hash( 'filter', $d_filter, 'offset', $d_offset, 'limit', $d_limit ) )
     $d_icon=''
     $d_active=''
     $d_viewsuffix=cond( $d_view, concat( '/(view)/', $d_view ), '' )}
{set-block variable=d_icon}{include uri='design:parts/namespace_icon.tpl' key='discussion'}{/set-block}
{foreach $d_list.forums as $f}{if $f.key|eq( $d_list.filter )}{set $d_active=concat( ' ', 'in'|i18n( 'design/ezpedia2027' ), ' ', cond( $f.url|eq( 'ez/discussions/discussion' ), 'eZpedia Exp Discussion Forums'|i18n( 'design/ezpedia2027' ), $f.name ) )}{/if}{/foreach}
{if $d_list.filter|eq( 'unanswered' )}{set $d_active=concat( ' ', 'unanswered'|i18n( 'design/ezpedia2027' ) )}{/if}
<section class="ezp-upd ezp-upd-disc" data-ezp-upd{if $d_view} data-density="{$d_view}" data-ezp-view-ssr="1"{/if} data-ezp-upd-param="filter" data-ezp-upd-new-one="{'1 new post'|i18n( 'design/ezpedia2027' )}" data-ezp-upd-new-many="{'%n new posts'|i18n( 'design/ezpedia2027' )}" data-ezp-upd-sig-url={'/ezjscore/call/ezpediaupdated::discussions'|ezurl} data-ezp-upd-page={'/discussion'|ezurl} data-ezp-upd-frag={'/layout/set/ezpupd/discussion'|ezurl} aria-labelledby="ezp-upd-title">
<script>{literal}(function(s){if(s.hasAttribute('data-ezp-view-ssr')){return;}try{var v=localStorage.getItem('ezpedia-list-view')||localStorage.getItem('ezpedia-updated-density');if(v==='list'||v==='simple'){s.setAttribute('data-density',v);}}catch(e){}})(document.currentScript.parentNode);{/literal}</script>
    <header class="ezp-upd-head">
        <h1 id="ezp-upd-title" class="ezp-upd-title">{$d_icon}<span>{$node.name|wash}</span></h1>
        <p class="ezp-upd-intro">{'The latest topics and replies of the eZpedia forums, newest activity first.'|i18n( 'design/ezpedia2027' )}</p>
        <a class="ezp-upd-forumlink" href={'/ez/discussions/ezpedia_exp_discussion_forums'|ezurl}><span class="ezp-upd-forumlink-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false"><rect x="3" y="4" width="18" height="4" rx="1"/><path d="M5 8v11a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8"/><path d="M10 12h4"/></svg></span><span class="ezp-upd-forumlink-text"><strong>{'eZpedia Exp Discussion Forums'|i18n( 'design/ezpedia2027' )}</strong><span>{'Ask questions and share answers with the community'|i18n( 'design/ezpedia2027' )}</span></span><span class="ezp-upd-forumlink-arrow" aria-hidden="true">&rarr;</span></a>
    </header>
    <div class="ezp-upd-bar">
        <div class="ezp-upd-tools">
            <p class="ezp-feedlinks ezp-upd-feeds"><a class="rss-link" href="/rss/updated/discussion" title="eZpedia discussions RSS feed"><img src={'images/icons/feed/feed-icon-16x16.png'|ezdesign} width="16" height="16" alt="" />RSS</a><a class="atom-link" href="/rss/updated/discussion/atom" title="eZpedia discussions Atom feed">Atom</a><a class="opml-link" href="/opml" title="{'All eZpedia feeds (OPML)'|i18n( 'design/ezpedia2027' )}">OPML</a></p>
            {include uri='design:parts/upd_view_switch.tpl' page_uri='/discussion' view_parameters=$view_parameters mode=cond( $d_view, $d_view, 'cards' )}
        </div>
        <nav class="ezp-upd-filter" aria-label="{'Filter topics'|i18n( 'design/ezpedia2027' )}">
            <a class="ezp-upd-fchip is-all" href={concat( '/discussion', $d_viewsuffix )|ezurl} role="button" data-ezp-ns="" aria-pressed="{cond( $d_list.filter|eq( '' ), 'true', 'false' )}">{'All topics'|i18n( 'design/ezpedia2027' )} <span class="ezp-upd-fcount">{$d_list.total}</span></a>
            {if $d_list.unanswered|gt( 0 )}<a class="ezp-upd-fchip is-state" href={concat( '/discussion/(filter)/unanswered', $d_viewsuffix )|ezurl} role="button" data-ezp-ns="unanswered" aria-pressed="{cond( $d_list.filter|eq( 'unanswered' ), 'true', 'false' )}">{'Unanswered'|i18n( 'design/ezpedia2027' )} <span class="ezp-upd-fcount">{$d_list.unanswered}</span></a>{/if}
            {foreach $d_list.forums as $f}<a class="ezp-upd-fchip ezp-nsi-discussion" href={concat( '/discussion/(filter)/', $f.key, $d_viewsuffix )|ezurl} role="button" data-ezp-ns="{$f.key|wash}" aria-pressed="{cond( $d_list.filter|eq( $f.key ), 'true', 'false' )}">{$d_icon}<span>{if $f.url|eq( 'ez/discussions/discussion' )}{'eZpedia Exp Discussion Forums'|i18n( 'design/ezpedia2027' )}{else}{$f.name|wash}{/if}</span> <span class="ezp-upd-fcount">{$f.count}</span></a>{/foreach}
        </nav>
        <p class="ezp-upd-pill-wrap"><button type="button" class="ezp-upd-pill" data-ezp-upd-pill hidden><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 19V5"/><path d="m5 12 7-7 7 7"/></svg><span data-ezp-upd-pill-text></span></button></p>
    </div>

    {include uri='design:parts/upd_results.tpl' kind='topics' items=$d_list.items count=$d_list.count offset=$d_offset limit=$d_limit
             page_uri='/discussion' view_parameters=$view_parameters icons=hash( 'discussion', $d_icon ) ns_active=$d_list.filter
             label=$d_active empty='No topics here yet.'|i18n( 'design/ezpedia2027' )|wash}
    <p class="ezp-sr" role="status" aria-live="polite" data-ezp-upd-status></p>
</section>
{undef $d_limit $d_filter $d_view $d_offset $d_list $d_icon $d_active $d_viewsuffix}
