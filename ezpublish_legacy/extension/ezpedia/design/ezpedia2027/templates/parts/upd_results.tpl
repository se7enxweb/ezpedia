{* ezpedia2027 list pages (/updated and every namespace page, owner 2026-12-13): the results, one page of cards.
   Parameters: items (ezpediaRecentList items with namespace_key and namespace_name), count, offset, limit, page_uri,
   view_parameters, icons (hash key => the namespace's icon html, rendered once by the page), ns_active (the filter key
   or ''), label (' in Exp' style suffix for the count, may be ''), empty (text when there is nothing), kind (optional:
   'topics' for /discussion: ezpediaRecentList::fetchDiscussionPage items, the forum as chip, the reply count as badge,
   the newest post's excerpt, its author and time, a link to the latest reply).
   #ezp-upd-results is what the script swaps (filter, pager, live updates); the layout set "ezpupd" renders the same. *}
{def $r_version='Version'|i18n( 'design/ezpedia2027' )
     $r_history='History'|i18n( 'design/wiki/pagelayout' )
     $r_topics=and( is_set( $kind ), $kind|eq( 'topics' ) )
     $r_latest='Latest reply'|i18n( 'design/ezpedia2027' )
     $r_by='by'|i18n( 'design/ezpedia2027' )}
<div id="ezp-upd-results" class="ezp-upd-results" data-ezp-ns-active="{$ns_active|wash}" data-ezp-upd-offset="{$offset}" data-ezp-upd-total="{$count}" data-ezp-upd-newest="{if $items}{$items.0.version_modified}{else}0{/if}">
    <p class="ezp-upd-count" data-ezp-upd-count>{if $count|gt( 0 )}{sum( $offset, 1 )}&ndash;{min( sum( $offset, $limit ), $count )} {'of'|i18n( 'design/ezpedia2027' )} {$count}{$label|wash}{else}0{/if}</p>

    {include name=navigator uri='design:navigator/google.tpl' page_uri=$page_uri item_count=$count view_parameters=$view_parameters item_limit=$limit}

    {if $items}
    <ol class="ezp-upd-list" start="{sum( $offset, 1 )}">
    {foreach $items as $child}
        {if $r_topics}
        <li class="ezp-upd-card ezp-upd-topic ezp-nsi-discussion{if $child.reply_count|eq( 0 )} is-unanswered{/if}" data-ezp-node="{$child.node_id}" data-ezp-ver="{$child.last_node_id}">
            <p class="ezp-upd-top">
                <a class="ezp-chip ezp-nsi-discussion" href={$child.forum_url|ezurl}>{$icons.discussion}<span class="ezp-chip-label">{if $child.forum_url|eq( 'ez/discussions/discussion' )}{'eZpedia Exp Discussion Forums'|i18n( 'design/ezpedia2027' )}{else}{$child.forum_name|wash}{/if}</span></a>
                <span class="ezp-upd-version ezp-upd-replies" title="{$child.reply_count} {cond( $child.reply_count|eq( 1 ), 'reply'|i18n( 'design/ezpedia2027' ), 'replies'|i18n( 'design/ezpedia2027' ) )}"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M4 4.5h16a1.5 1.5 0 0 1 1.5 1.5v10a1.5 1.5 0 0 1-1.5 1.5H10l-4.5 3.5v-3.5H4A1.5 1.5 0 0 1 2.5 16V6A1.5 1.5 0 0 1 4 4.5z"/></svg>{$child.reply_count}<span class="ezp-sr"> {cond( $child.reply_count|eq( 1 ), 'reply'|i18n( 'design/ezpedia2027' ), 'replies'|i18n( 'design/ezpedia2027' ) )}</span></span>
            </p>
            <h2 class="ezp-upd-name"><a class="ezp-upd-link" href={$child.url|ezurl}>{$child.name|wash}</a></h2>
            {if $child.excerpt}<p class="ezp-upd-note">{$child.excerpt|wash}</p>{/if}
            <p class="ezp-recent-meta ezp-upd-meta">
                <time datetime="{$child.version_modified|datetime( 'custom', '%Y-%m-%dT%H:%i:%s' )}" data-ezp-ts="{$child.version_modified}" title="{$child.version_modified|datetime( 'custom', '%Y/%m/%d @ %H:%i:%s' )}">{$child.version_modified|datetime( 'custom', '%j %M %Y' )}</time>
                {if $child.creator_name}<span>{$r_by} <a href={$child.creator_url|ezurl}>{$child.creator_name|wash}</a></span>{/if}
                {if $child.last_is_reply}<a class="ezp-upd-history" href={concat( $child.url, '#msg', $child.last_node_id )|ezurl}>{$r_latest}</a>{/if}
            </p>
        </li>
        {else}
        <li class="ezp-upd-card ezp-nsi-{if $child.namespace_key}{$child.namespace_key|wash}{else}default{/if}" data-ezp-node="{$child.node_id}" data-ezp-ver="{$child.version}">
            <p class="ezp-upd-top">
                {if $child.namespace_key}<a class="ezp-chip ezp-nsi-{$child.namespace_key|wash}" href={$child.namespace_key|ezurl}>{$icons[$child.namespace_key]}<span class="ezp-chip-label">{$child.namespace_name|wash}</span></a>{/if}
                <span class="ezp-recent-version ezp-upd-version" title="{$r_version} {$child.version}">@{$child.version}</span>
            </p>
            <h2 class="ezp-upd-name"><a class="ezp-upd-link" href={$child.url|ezurl}>{$child.name|wash}</a></h2>
            {if $child.changelog}<p class="ezp-upd-note" title="{$child.changelog|wash}">{$child.changelog|wash}</p>{/if}
            <p class="ezp-recent-meta ezp-upd-meta">
                <time datetime="{$child.version_modified|datetime( 'custom', '%Y-%m-%dT%H:%i:%s' )}" data-ezp-ts="{$child.version_modified}" title="{$child.version_modified|datetime( 'custom', '%Y/%m/%d @ %H:%i:%s' )}">{$child.version_modified|datetime( 'custom', '%j %M %Y' )}</time>
                {if $child.creator_name}<a href={$child.creator_url|ezurl}>{$child.creator_name|wash}</a>{/if}
                <a class="ezp-upd-history" href={concat( '/content/history/', $child.object_id )|ezurl}>{$r_history}</a>
            </p>
        </li>
        {/if}
    {/foreach}
    </ol>
    {else}
    <p class="ezp-upd-none">{$empty}</p>
    {/if}

    <div class="ezp-upd-foot">
    {include name=navigator uri='design:navigator/google.tpl' page_uri=$page_uri item_count=$count view_parameters=$view_parameters item_limit=$limit}
    </div>
</div>
{undef $r_version $r_history $r_topics $r_latest $r_by}
