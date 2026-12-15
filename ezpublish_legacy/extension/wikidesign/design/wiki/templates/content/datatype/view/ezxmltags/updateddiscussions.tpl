{* plain data from fetch( 'ezpedia', 'recent' ): the list is read in a few grouped queries and kept until content
   changes (ezpediaRecentList, perf 2026-12-13); item keys: see ezpedia/classes/ezpediarecentlist.php *}
{let $recent=fetch( 'ezpedia', 'recent', hash( 'sort', 'modified',
                                              'offset', first_set( $view_parameters.offset, 0 ),
                                              'limit', 5,
                                              'class_filter', array( 'forum_reply', 'forum_topic' ),
                                              'class_filter_type', 'include' ) )
     $list_items=$recent.items
     $list_count=$recent.count}
{*
     $langArray=cond(is_set( $langcode ), array( $langcode ), true(), false() )
     $articleCount=fetch( 'content', 'tree_count', hash(
    'parent_node_id', 2,
    'class_filter_type', 'include',
    'class_filter_array', array( 'wiki_article' ),
    'language', $langArray
    ))
{$articleCount} {$content|wash}
*}

  <div class="content-view-children" style="padding-left: 1.37%; padding-bottom: 10px;">
   <span class="rss-link"><a href="/rss/updated/discussion"><img src={'images/icons/feed/feed-icon-16x16.png'|ezdesign} alt="eZpedia discussions RSS feed"/></a> <a class="atom-link" href="/rss/updated/discussion/atom" title="eZpedia discussions Atom feed">Atom</a></span>

    {* <ul> *}
    {section var=child loop=$list_items show=$list_items sequence=array(bglight,bgdark)}
     {* <div>{node_view_gui view=line content_node=$child}</div> *}
     {* $child.object|attribute(show,1)}{break *}
     {if $child.class_identifier|eq('forum_topic')}
     <div style="list-style-type: none;font-size: xx-small; margin-top: 9px;">
     {* <a style="font-size: xx-small;" href={$child.parent.parent.url|ezurl}>{$child.parent.parent.name}</a> : *}
     <a style="font-size: medium" href={concat( $child.url, '#msg', $child.node_id )|ezurl}>{$child.name|wash}</a></div>

     {* <ul style="list-style-type: none;">*} <span style="font-size: xx-small;"> {* @{$child.version} | *} <span style="font-size: xx-small">{$child.version_modified|datetime( 'custom', '%Y/%m/%d @ %H:%i:%s' )}</span> : <a style="font-size: xx-small;" href={$child.creator_url|ezurl}>{$child.creator_name|wash}</a> {* : <a href={concat( '/content/history/', $child.object_id )|ezurl}>History</a>  {if $child.object.data_map.changelog.data_text|is_set}{$child.object.data_map.changelog.data_text}{/if *}</span>{* </ul> *}
     {/if}
     {if $child.class_identifier|eq('forum_reply')}
     <div style="list-style-type: none;font-size: xx-small; margin-top: 9px;"><a style="font-size: medium" href={concat( $child.ancestors.0.url, '#msg', $child.node_id )|ezurl}>{$child.ancestors.0.name|wash}</a></div>

     {* <ul style="list-style-type: none;">*} <span style="font-size: xx-small;"> {* @{$child.version} | *} <span style="font-size: xx-small">{$child.version_modified|datetime( 'custom', '%Y/%m/%d @ %H:%i:%s' )}</span> : <a style="font-size: xx-small;" href={$child.creator_url|ezurl}>{$child.creator_name|wash}</a> 
     : <a style="font-size: xx-small;" href={concat( $child.ancestors.0.url, '#msg', $child.node_id )|ezurl}>{$child.name|wash}</a>
     {* : <a href={concat( '/content/history/', $child.object_id )|ezurl}>History</a> 
    <a style="font-size: xx-small;" href={$child.ancestors.0.url|ezurl}>{$child.ancestors.0.name|wash}</a>
    {if $child.object.data_map.changelog.data_text|is_set}{$child.object.data_map.changelog.data_text}{/if *}</span>{* </ul> *}
     {/if}
     {section-else}
       <p>{"There is no new content since your last visit."|i18n("design/standard/content/newcontent")}</p>
     {/section}
    {* </ul> *}
   </div>
{/let}