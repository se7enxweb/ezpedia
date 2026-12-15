{* ezpedia2027: a forum topic and its replies (class forum_topic), owner 2026-12-13. A modern thread: a sticky head with
   the title, the reply count, "Jump to latest" and Reply; the opening post, then the replies oldest first, threaded on a
   quiet rail; authors with initials avatars; the posting buttons (parts/forum_actions.tpl) on top and below.
   Data: fetch( 'ezpedia', 'forum_thread' ), from the cached forum list (the authors' titles and signatures read once
   per thread), 20 replies a page with (offset). Classic keeps design/wiki full/forum_topic.tpl. *}
{def $t_limit=20
     $t_offset=first_set( $view_parameters.offset, 0 )
     $t=fetch( 'ezpedia', 'forum_thread', hash( 'node_id', $node.node_id, 'offset', $t_offset, 'limit', $t_limit ) )
     $t_forum=''
     $t_latest=''}
{if $t}
{set-block variable=t_forum}{include uri='design:parts/forum_name.tpl' url=$t.forum.url label=cond( $node.parent.name|downcase|eq( 'discussion' ), $node.parent.parent.name, $node.parent.name )}{/set-block}
{set $t_latest=concat( $node.url_alias, cond( $t.last_offset|gt( 0 ), concat( '/(offset)/', $t.last_offset ), '' ), '#msg', $t.last )}
<div class="ezp-thread">
    <nav class="ezp-crumbs" aria-label="{'Breadcrumb'|i18n( 'design/ezpedia2027' )}"><a href={'/discussion'|ezurl}>{'Discussions'|i18n( 'design/ezpedia2027' )}</a><span aria-hidden="true">/</span><a href={$t.forum.url|ezurl}>{$t_forum}</a></nav>
    <header class="ezp-thread-head">
        <h1 class="ezp-thread-title">{$node.name|wash}</h1>
        <div class="ezp-thread-facts">
            <span class="ezp-thread-count"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M4 4.5h16a1.5 1.5 0 0 1 1.5 1.5v10a1.5 1.5 0 0 1-1.5 1.5H10l-4.5 3.5v-3.5H4A1.5 1.5 0 0 1 2.5 16V6A1.5 1.5 0 0 1 4 4.5z"/></svg>{$t.count} {cond( $t.count|eq( 1 ), 'reply'|i18n( 'design/ezpedia2027' ), 'replies'|i18n( 'design/ezpedia2027' ) )}</span>
            {if $t.count|gt( 0 )}<a class="ezp-thread-latest" href={$t_latest|ezurl}>{'Jump to latest'|i18n( 'design/ezpedia2027' )} &darr;</a>{/if}
            <a class="ezp-btn ezp-btn-primary ezp-btn-small ezp-thread-reply" href="#ezp-thread-reply">{'Reply'|i18n( 'design/ezpedia2027' )}</a>
        </div>
    </header>

    {if $t_offset|eq( 0 )}{include uri='design:parts/forum_post.tpl' post=$t.topic first=true() number=0}{/if}

    {include name=navigator uri='design:navigator/google.tpl' page_uri=$node.url_alias item_count=$t.count view_parameters=$view_parameters item_limit=$t_limit}

    {if $t.replies}
    <ol class="ezp-replies" start="{sum( $t_offset, 1 )}">
    {foreach $t.replies as $i => $reply}
        <li>{include uri='design:parts/forum_post.tpl' post=$reply first=false() number=sum( $t_offset, $i, 1 )}</li>
    {/foreach}
    </ol>
    {elseif $t.count|eq( 0 )}
    <p class="ezp-thread-none">{'No replies yet. Be the first to answer.'|i18n( 'design/ezpedia2027' )}</p>
    {/if}

    {include name=navigator uri='design:navigator/google.tpl' page_uri=$node.url_alias item_count=$t.count view_parameters=$view_parameters item_limit=$t_limit}

    <div class="ezp-thread-reply" id="ezp-thread-reply">
        {if is_unset( $versionview_mode )}{include uri='design:parts/forum_actions.tpl' node=$node class='forum_reply' can_create=$node.object.can_create}{/if}
    </div>

    <nav class="ezp-thread-nav" aria-label="{'Other topics'|i18n( 'design/ezpedia2027' )}">
        {if $t.previous}<a class="ezp-thread-prev" href={$t.previous.url|ezurl}><span>&larr; {'Previous topic'|i18n( 'design/base' )}</span><strong>{$t.previous.name|wash}</strong></a>{else}<span></span>{/if}
        {if $t.next}<a class="ezp-thread-next" href={$t.next.url|ezurl}><span>{'Next topic'|i18n( 'design/base' )} &rarr;</span><strong>{$t.next.name|wash}</strong></a>{/if}
    </nav>
</div>
{else}
<h1>{$node.name|wash}</h1>
<p>{'This topic is not available.'|i18n( 'design/ezpedia2027' )}</p>
{/if}
{undef $t_limit $t_offset $t $t_forum $t_latest}
