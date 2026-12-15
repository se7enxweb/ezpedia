{* ezpedia2027: a forum (class forum), owner 2026-12-13: the topics as cards with the /updated pieces (parts/upd_view_switch,
   parts/upd_results kind=topics, ezpedia2027-updated.css/js), the posting buttons on top (parts/forum_actions.tpl).
   Data: fetch( 'ezpedia', 'discussion_list' ) with forum=<this node>, grouped once from the cached forum list (no query
   per topic); 24 a page with (offset); (filter)/unanswered. Classic keeps design/wiki full/forum.tpl. *}
{def $f_limit=24
     $f_filter=cond( and( is_set( $view_parameters.filter ), $view_parameters.filter|eq( 'unanswered' ) ), 'unanswered', '' )
     $f_view=cond( and( is_set( $view_parameters.view ), array( 'list', 'simple' )|contains( $view_parameters.view ) ), $view_parameters.view, '' )
     $f_offset=first_set( $view_parameters.offset, 0 )
     $f_list=fetch( 'ezpedia', 'discussion_list', hash( 'filter', $f_filter, 'offset', $f_offset, 'limit', $f_limit, 'forum', $node.node_id ) )
     $f_all=fetch( 'ezpedia', 'discussion_list', hash( 'filter', '', 'offset', 0, 'limit', 1, 'forum', $node.node_id ) )
     $f_icon=''
     $f_name=''
     $f_viewsuffix=cond( $f_view, concat( '/(view)/', $f_view ), '' )}
{set-block variable=f_icon}{include uri='design:parts/namespace_icon.tpl' key='discussion'}{/set-block}
{set-block variable=f_name}{include uri='design:parts/forum_name.tpl' url=$node.url_alias label=cond( $node.name|downcase|eq( 'discussion' ), $node.parent.name, $node.name )}{/set-block}
<section class="ezp-upd ezp-upd-disc ezp-forum" data-ezp-upd{if $f_view} data-density="{$f_view}" data-ezp-view-ssr="1"{/if} data-ezp-upd-param="filter" data-ezp-upd-page={concat( '/', $node.url_alias )|ezurl} data-ezp-upd-frag={concat( '/layout/set/ezpupd/', $node.url_alias )|ezurl} aria-labelledby="ezp-upd-title">
<script>{literal}(function(s){if(s.hasAttribute('data-ezp-view-ssr')){return;}try{var v=localStorage.getItem('ezpedia-list-view')||localStorage.getItem('ezpedia-updated-density');if(v==='list'||v==='simple'){s.setAttribute('data-density',v);}}catch(e){}})(document.currentScript.parentNode);{/literal}</script>
    <header class="ezp-upd-head">
        <nav class="ezp-crumbs" aria-label="{'Breadcrumb'|i18n( 'design/ezpedia2027' )}"><a href={'/discussion'|ezurl}>{'Discussions'|i18n( 'design/ezpedia2027' )}</a><span aria-hidden="true">/</span><span aria-current="page">{$f_name}</span></nav>
        <h1 id="ezp-upd-title" class="ezp-upd-title">{$f_icon}<span>{$f_name}</span></h1>
        {if $node.data_map.description.has_content}<div class="ezp-upd-intro ezp-forum-desc">{attribute_view_gui attribute=$node.data_map.description}</div>{/if}
        {include uri='design:parts/forum_actions.tpl' node=$node class='forum_topic' can_create=$node.object.can_create}
    </header>
    <div class="ezp-upd-bar">
        <div class="ezp-upd-tools">
            <p class="ezp-feedlinks ezp-upd-feeds"><a class="rss-link" href="/rss/updated/discussion" title="eZpedia discussions RSS feed"><img src={'images/icons/feed/feed-icon-16x16.png'|ezdesign} width="16" height="16" alt="" />RSS</a><a class="atom-link" href="/rss/updated/discussion/atom" title="eZpedia discussions Atom feed">Atom</a><a class="opml-link" href="/opml" title="{'All eZpedia feeds (OPML)'|i18n( 'design/ezpedia2027' )}">OPML</a></p>
            {include uri='design:parts/upd_view_switch.tpl' page_uri=concat( '/', $node.url_alias ) view_parameters=$view_parameters mode=cond( $f_view, $f_view, 'cards' )}
        </div>
        <nav class="ezp-upd-filter" aria-label="{'Filter topics'|i18n( 'design/ezpedia2027' )}">
            <a class="ezp-upd-fchip is-all" href={concat( '/', $node.url_alias, $f_viewsuffix )|ezurl} role="button" data-ezp-ns="" aria-pressed="{cond( $f_filter|eq( '' ), 'true', 'false' )}">{'All topics'|i18n( 'design/ezpedia2027' )} <span class="ezp-upd-fcount">{$f_all.count}</span></a>
            <a class="ezp-upd-fchip is-state" href={concat( '/', $node.url_alias, '/(filter)/unanswered', $f_viewsuffix )|ezurl} role="button" data-ezp-ns="unanswered" aria-pressed="{cond( $f_filter|eq( 'unanswered' ), 'true', 'false' )}">{'Unanswered'|i18n( 'design/ezpedia2027' )} <span class="ezp-upd-fcount">{$f_all.unanswered}</span></a>
        </nav>
    </div>
    {include uri='design:parts/upd_results.tpl' kind='topics' items=$f_list.items count=$f_list.count offset=$f_offset limit=$f_limit
             page_uri=concat( '/', $node.url_alias ) view_parameters=$view_parameters icons=hash( 'discussion', $f_icon ) ns_active=$f_filter
             label=cond( $f_filter, concat( ' ', 'unanswered'|i18n( 'design/ezpedia2027' ) ), '' ) empty='No topics here yet. Start the first one!'|i18n( 'design/ezpedia2027' )|wash}
    <p class="ezp-sr" role="status" aria-live="polite" data-ezp-upd-status></p>
</section>
{undef $f_limit $f_filter $f_view $f_offset $f_list $f_all $f_icon $f_name $f_viewsuffix}
