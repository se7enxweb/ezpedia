<div class="content-new">
<span class="rss-link"><a href="/rss/feed/all"><img src={'images/icons/feed/feed-icon-28x28.png'|ezdesign} alt="eZpedia new content RSS feed"/></a> <a class="atom-link" href="/rss/feed/all-atom" title="eZpedia new content Atom feed">Atom</a></span>


    <h1>{$node.name|wash}{* "Updated articles"|i18n("design/standard/content/newcontent") *}</h1>
{*    <p>{"Your last visit to this site was"|i18n("design/standard/content/newcontent")}: {$last_visit_timestamp|l10n(datetime)}</p> *}
<style>
{literal}
div.break {
clear: none;
}
{/literal}
</style>
    {* One page of the list as plain data: fetch( 'ezpedia', 'recent' ) reads it in a few grouped queries and keeps it
       until content changes (ezpediaRecentList, perf 2026-12-13). Item keys: node_id, object_id, name, url, modified,
       published, version, version_modified, parent_name, parent_url, creator_name, creator_url, changelog. *}
    {let page_limit=50
         recent=fetch( 'ezpedia', 'recent', hash( 'sort', 'published',
                                                  'offset', first_set( $view_parameters.offset, 0 ),
                                                  'limit', $page_limit ) )
         list_items=$recent.items
         list_count=$recent.count}
            {include name=navigator
                     uri='design:navigator/google.tpl'
                     page_uri='/new'
                     item_count=$list_count
                     view_parameters=$view_parameters
                     item_limit=$page_limit}

            {* <div class="content-view-children" style="position:relative; top:-20%"> *}
	    <div class="content-view-children" style="padding-left: 1.37%;">
	    <ol>
                {section var=child loop=$list_items show=$list_items sequence=array(bglight,bgdark)}
                    {* <div>{node_view_gui view=line content_node=$child}</div> *}
		    {* $child.object.versions.0|attribute(show,1)}{break *}
		    <li style="font-size: xx-small;"><a style="font-size: xx-small;" href={$child.parent_url|ezurl}>{$child.parent_name|wash}</a> : <a style="font-size: large" href={$child.url|ezurl}>{$child.name|wash}</a></li>
		    <ul style="list-style-type: none;"><li style="font-size: xx-small;"><span style="font-size: xx-small">{$child.published|datetime( 'custom', '%Y/%m/%d @ %H:%i:%s' )}</span> : <a style="font-size: xx-small;" href={$child.creator_url|ezurl}>{$child.creator_name|wash}</a>  {if $child.changelog}{$child.changelog|wash}{/if}</li></ul>
                {section-else}
                     <p>{"There is no new content since your last visit."|i18n("design/standard/content/newcontent")}</p>
                {/section}
		</ol>
            </div>

            {include name=navigator
                     uri='design:navigator/google.tpl'
                     page_uri='/new'
                     item_count=$list_count
                     view_parameters=$view_parameters
                     item_limit=$page_limit}
        {/let}
</div>
