{* ezpedia2027: a forum reply on its own (class forum_reply; reached from links and previews), owner 2026-12-13: the
   post as in its thread, with a link to it in the topic. Data: fetch( 'ezpedia', 'forum_thread' ) of the topic. *}
{def $r_thread=fetch( 'ezpedia', 'forum_thread', hash( 'node_id', $node.parent_node_id, 'offset', 0, 'limit', 100 ) )
     $r_post=false()
     $r_number=0}
{if $r_thread}{foreach $r_thread.replies as $i => $p}{if $p.node_id|eq( $node.node_id )}{set $r_post=$p $r_number=sum( $i, 1 )}{/if}{/foreach}{/if}
<div class="ezp-thread">
    <nav class="ezp-crumbs" aria-label="{'Breadcrumb'|i18n( 'design/ezpedia2027' )}"><a href={'/discussion'|ezurl}>{'Discussions'|i18n( 'design/ezpedia2027' )}</a><span aria-hidden="true">/</span><a href={$node.parent.url_alias|ezurl}>{$node.parent.name|wash}</a></nav>
    <header class="ezp-thread-head">
        <h1 class="ezp-thread-title">{$node.name|wash}</h1>
        <div class="ezp-thread-facts"><a class="ezp-btn ezp-btn-small" href={concat( $node.parent.url_alias, cond( $r_number|gt( 20 ), concat( '/(offset)/', mul( div( sub( $r_number, 1 ), 20 )|floor, 20 ) ), '' ), '#msg', $node.node_id )|ezurl}>{'Show in the topic'|i18n( 'design/ezpedia2027' )} &rarr;</a></div>
    </header>
    {if $r_post}{include uri='design:parts/forum_post.tpl' post=$r_post first=false() number=$r_number}
    {else}<article class="ezp-post"><div class="ezp-post-body"><p>{$node.data_map.message.content|simpletags|wordtoimage|autolink}</p></div></article>{/if}
</div>
{undef $r_thread $r_post $r_number}
