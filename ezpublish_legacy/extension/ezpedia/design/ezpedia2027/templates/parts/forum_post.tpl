{* ezpedia2027 forums: one post (a topic's opening post or a reply), owner 2026-12-13. Parameters: post (from
   fetch( 'ezpedia', 'forum_thread' ): node_id, object_id, name, published, author, author_url, initials, tone,
   author_title, signature, message, can_edit), first (true for the opening post), number (its place in the thread).
   The message is plain text through the forums' operators (simpletags: <code>, <literal>, <strong>, <emphasize>;
   wordtoimage; autolink), escaped as before. Long words wrap, code scrolls inside its own box (ezpedia2027-forum.css). *}
<article class="ezp-post{if $first} is-first{/if}" id="msg{$post.node_id}" aria-labelledby="ezp-post-{$post.node_id}-by">
    <header class="ezp-post-head">
        <span class="ezp-avatar ezp-av-{$post.tone}" aria-hidden="true">{$post.initials|wash}</span>
        <p class="ezp-post-by" id="ezp-post-{$post.node_id}-by">
            {if $post.author_url}<a class="ezp-post-author" href={$post.author_url|ezurl}>{$post.author|wash}</a>{else}<span class="ezp-post-author">{$post.author|wash}</span>{/if}
            {if $post.author_title}<span class="ezp-post-role">{$post.author_title|wash}</span>{/if}
        </p>
        <p class="ezp-post-when">
            <a class="ezp-post-anchor" href="#msg{$post.node_id}" title="{'Link to this post'|i18n( 'design/ezpedia2027' )}">{if $first}{'started'|i18n( 'design/ezpedia2027' )}{else}#{$number}{/if}</a>
            <time datetime="{$post.published|datetime( 'custom', '%Y-%m-%dT%H:%i:%s' )}" data-ezp-ts="{$post.published}" title="{$post.published|datetime( 'custom', '%Y/%m/%d @ %H:%i:%s' )}">{$post.published|datetime( 'custom', '%j %M %Y' )}</time>
        </p>
        <div class="ezp-me-slot" data-ezp-me="post-edit" data-ezp-me-object="{$post.object_id}">{if $post.can_edit}{include uri='design:parts/forum_post_edit.tpl' object_id=$post.object_id}{/if}</div>
    </header>
    {if and( $first|not, $post.name|ne( '' ) )}<h3 class="ezp-post-subject">{$post.name|wash}</h3>{/if}
    <div class="ezp-post-body">{if $post.message|ne( '' )}<p>{$post.message|simpletags|wordtoimage|autolink}</p>{else}<p class="ezp-post-empty">{'(no text)'|i18n( 'design/ezpedia2027' )}</p>{/if}</div>
    {if $post.signature}<footer class="ezp-post-sig">{$post.signature|simpletags|autolink}</footer>{/if}
</article>
