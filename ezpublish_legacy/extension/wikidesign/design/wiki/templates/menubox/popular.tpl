{* Same for every visitor: one copy per siteaccess, renewed every 10 minutes (perf 2026-12-02) *}
{* The view counts (ezview_counter) come from the access logs of both nodes, counted every 15 minutes by the
   kernel's view counter (timers ezpedia-se7enx-com-viewcount-collect/-count, 2026-12-13); the front page is left out. *}
{cache-block keys=array( 'ezpedia-popular' ) expiry=600 ignore_content_expiry}
<div class="menubox">
    <div class="menubox-title">{'Most popular'|i18n('design/wiki/pagelayout')}</div>
     <div class="menubox-content">
        <ul>
        {def $popular_nodes=fetch( 'content', 'view_top_list',
                           hash( 'class_id', 17,
                                 'limit', 21,
                                 'offset', 0 ) )
             $popular_shown=0}
        {foreach $popular_nodes as $popular_node}
            {if or( $popular_node.node_id|eq( 4408 ), $popular_shown|ge( 20 ) )}{continue}{/if}
            {set $popular_shown=inc( $popular_shown )}
            <li><a href={$popular_node.url_alias|ezurl}>{$popular_node.name|wash}</a> [{$popular_node.view_count}]</li>
        {/foreach}

        {undef $popular_nodes $popular_shown}
        </ul>
    </div>
</div>

{def $popular_tags=fetch( 'tags', 'top', hash( 'limit', 12 ) )}
{if $popular_tags|count}
<div class="menubox">
    <div class="menubox-title"><a href={'/tags'|ezurl}>{'Top tags'|i18n( 'design/ezpedia/tags' )}</a></div>
    <div class="menubox-content">
        <ul class="ezp-tag-list">
        {foreach $popular_tags as $tag}
            <li><a class="ezp-tag-chip" rel="tag" href={concat( '/tags/tag/', $tag.slug )|ezurl}>{$tag.keyword|wash}</a></li>
        {/foreach}
        </ul>
    </div>
</div>
{/if}
{undef $popular_tags}

{/cache-block}
