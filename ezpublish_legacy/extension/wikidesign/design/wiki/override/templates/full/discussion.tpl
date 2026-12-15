<div class="content-new">
<span class="rss-link"><a href="/rss/updated/discussion"><img src={'images/icons/feed/feed-icon-28x28.png'|ezdesign} alt="eZpedia discussions RSS feed"/></a> <a class="atom-link" href="/rss/updated/discussion/atom" title="eZpedia discussions Atom feed">Atom</a></span>
 
   <h1>{$node.name|wash}{* "Updated articles"|i18n("design/standard/content/newcontent") *}</h1>
{*    <p>{"Your last visit to this site was"|i18n("design/standard/content/newcontent")}: {$last_visit_timestamp|l10n(datetime)}</p> *}
<style>
{literal}
div.break {
clear: none;
}
{/literal}
</style>
    {* One page of the forum items as plain data: fetch( 'ezpedia', 'recent' ) reads the list in a few grouped queries and
       keeps it until content changes (ezpediaRecentList, perf 2026-12-13). Item keys: see ezpedia/classes/ezpediarecentlist.php. *}
    {let page_limit=10
         recent=fetch( 'ezpedia', 'recent', hash( 'sort', 'modified',
                                                  'offset', first_set( $view_parameters.offset, 0 ),
                                                  'limit', $page_limit,
                                                  'class_filter', array( 'forum', 'forum_reply', 'forum_topic' ) ) )
         list_items=$recent.items
         list_count=$recent.count}
            {include name=navigator
                     uri='design:navigator/google.tpl'
                     page_uri='/discussion'
                     item_count=$list_count
                     view_parameters=$view_parameters
                     item_limit=$page_limit}

            {* <div class="content-view-children" style="position:relative; top:-20%"> *}
	    <div class="content-view-children" style="padding-left: 1.37%;">
	    <ol>
                {section var=child loop=$list_items show=$list_items sequence=array(bglight,bgdark)}
                    {* <div>{node_view_gui view=line content_node=$child}</div> *}
		    {* $child.object|attribute(show,1)}{break *}
		    <li style="font-size: xx-small;">
{if $child.class_identifier|eq( 'forum_reply' )}
		    <a style="font-size: large" href={concat( $child.ancestors.0.url, '#msg', $child.node_id )|ezurl}>{$child.ancestors.0.name|wash}</a> : 
		    <a style="font-size: large" href={concat( $child.ancestors.0.url, '#msg', $child.node_id )|ezurl}>{$child.name|wash}</a>
{elseif $child.class_identifier|eq( 'forum_topic' )}
		    <a style="font-size: large" href={concat( $child.url, '#msg', $child.node_id )|ezurl}>{$child.name|wash}</a>
{elseif $child.class_identifier|eq( 'forum' )}
		    <a style="font-size: large" href={concat( $child.url, '' )|ezurl}>{$child.name|wash}</a>
{/if}
</li>

{* 		    <a style="font-size: large" href={concat( $child.ancestors.0.url, '' )|ezurl}>{$child.name|wash}</a></li> *}
{*		    <a style="font-size: large" href={concat( $child.ancestors.0.url, '#msg', $child.object_id )|ezurl}>{$child.name|wash}</a></li> *}
		    <ul style="list-style-type: none;">
{if $child.class_identifier|eq( 'forum_reply' )}
		    <li style="font-size: xx-small;"> @ <a style="font-size: xx-small;" href={$child.ancestors.3.url|ezurl}>{$child.ancestors.3.name|wash}</a> : <a style="font-size: xx-small;" href={$child.ancestors.2.url|ezurl}>{$child.ancestors.2.name|wash}</a> : <a style="font-size: xx-small;" href={$child.ancestors.1.url|ezurl}>{$child.ancestors.1.name|wash}</a> : <a style="font-size: xx-small;" href={$child.ancestors.0.url|ezurl}>{$child.ancestors.0.name|wash}</a></li>
{elseif $child.class_identifier|eq( 'forum_topic' )}
		    <li style="font-size: xx-small;"> @ <a style="font-size: xx-small;" href={$child.ancestors.2.url|ezurl}>{$child.ancestors.2.name|wash}</a> : <a style="font-size: xx-small;" href={$child.ancestors.1.url|ezurl}>{$child.ancestors.1.name|wash}</a> : <a style="font-size: xx-small;" href={$child.ancestors.0.url|ezurl}>{$child.ancestors.0.name|wash}</a></li>
{elseif $child.class_identifier|eq( 'forum' )}
		    <li style="font-size: xx-small;"> @ <a style="font-size: xx-small;" href={$child.ancestors.2.url|ezurl}>{$child.ancestors.2.name|wash}</a> : <a style="font-size: xx-small;" href={$child.ancestors.1.url|ezurl}>{$child.ancestors.1.name|wash}</a> : <a style="font-size: xx-small;" href={$child.ancestors.0.url|ezurl}>{$child.ancestors.0.name|wash}</a></li>
{/if}
		    <li style="font-size: xx-small;"> @{$child.version} | <span style="font-size: xx-small">{$child.version_modified|datetime( 'custom', '%Y/%m/%d @ %H:%i:%s' )}</span> : <a style="font-size: xx-small;" href={$child.creator_url|ezurl}>{$child.creator_name|wash}</a> {* : <a href={concat( '/content/history/', $child.object.id )|ezurl}>History</a> *}</li>

		    {* <p>Message</p> *}{* <p>{$child.object.data_map.message.data_text}</p></li> *}{* <p>{attribute_view_gui attribute=$child.object.data_map.message}</p></li> *}

		    {if $child.message|ne( '' )}<li>
		    <table class=forumReplyBtn border=0><tr>
		    {* <td>{$child.object|attribute(show,1)}</td> *}

		    {if $child.class_identifier|eq( 'forum_reply' )}
		       {section show=$child.parent_can_create}{* $child.name}<br /> *}
		       <td>
		       <form name="reply{$child.parent_object_id}" method="post" action={"content/action/"|ezurl}>
		       <input class="button forum-new-reply" type="submit" name="NewButton" value="{'New reply'|i18n( 'design/base' )}" />
                       <input type="hidden" name="ClassIdentifier" value="forum_reply" />
	               <input type="hidden" name="ContentObjectID" value="{$child.parent_object_id}" />
                       <input type="hidden" name="ContentNodeID" value="{$child.parent_node_id}" />
                       <input type="hidden" name="NodeID" value="{$child.parent_node_id}" />
                       <br /><input class="button forum-keep-me-updated" type="submit" name="ActionAddToNotification" value="{'Keep me updated'|i18n( 'design/base' )}" />
		       <input name="ContentObjectLanguageCode" value="eng-US" type="hidden" />

            	       </form>
	    	       </td>
  	 	       <td><p>{$child.message|simpletags|wordtoimage|autolink}</p></td>
		       {/section}
	{elseif $child.class_identifier|eq( 'forum_topic' )}
            {section show=$child.can_create}{* $child.name}<br /> *}
	    <td>
            <form name="reply{$child.object_id}" method="post" action={"content/action/"|ezurl}>
                <input class="button forum-new-reply" type="submit" name="NewButton" value="{'New reply'|i18n( 'design/base' )}" />
                <input type="hidden" name="ClassIdentifier" value="forum_reply" />
	        <input type="hidden" name="ContentObjectID" value="{$child.object_id}" />
                <input type="hidden" name="ContentNodeID" value="{$child.node_id}" />
                <input type="hidden" name="NodeID" value="{$child.node_id}" />
                <br /><input class="button forum-keep-me-updated" type="submit" name="ActionAddToNotification" value="{'Keep me updated'|i18n( 'design/base' )}" />
                <input name="ContentObjectLanguageCode" value="eng-US" type="hidden" />

            </form>
	    </td>
   	    <td><p>{$child.message|simpletags|wordtoimage|autolink}</p></td>
            {/section}
	{/if}

	</tr></table> </li>{/if}

		    </ul>
                {section-else}
                     <p>{"There is no additional new content available. Apologies."|i18n("design/standard/content/newcontent")}</p>
                {/section}
		</ol>
            </div>

            {include name=navigator
                     uri='design:navigator/google.tpl'
                     page_uri='/discussion'
                     item_count=$list_count
                     view_parameters=$view_parameters
                     item_limit=$page_limit}
        {/let}
</div>
