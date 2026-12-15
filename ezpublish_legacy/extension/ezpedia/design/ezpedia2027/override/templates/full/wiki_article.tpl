{* Wiki article - Full view (ezpedia2027): the design/wiki template with classes instead of inline styles, a
   "last updated" line with a clear edit link, and the content marked for the automatic table of contents. *}
{default content_object=$node.object
         content_version=$node.contentobject_version_object
         node_name=$node.name|wash
         main_page_node_id=4408}
{def $previous_topic=fetch_alias( subtree, hash( parent_node_id, $node.parent_node_id,
                                                class_filter_type, include,
                                                class_filter_array, array( 'wiki_article' ),
                                                limit, 1,
                                                attribute_filter, array( and, array( 'name', '<', $node.name ) ),
                                                sort_by, array( array( 'name', false() ) ) ) )
     $next_topic=fetch_alias( subtree, hash( parent_node_id, $node.parent_node_id,
                                            class_filter_type, include,
                                            class_filter_array, array( 'wiki_article' ),
                                            limit, 1,
                                            attribute_filter, array( and, array( 'name', '>', $node.name ) ),
                                            sort_by, array( array( 'name', true() ) ) ) )
     $is_main=$node.node_id|eq( $main_page_node_id )}
<article class="class-wiki{if $is_main} ezp-main-page{/if}">
<header class="ezp-article-head">
{if $is_main}
<h1>Welcome to <a href={'/about/introduction'|ezurl}>eZpedia</a>!</h1>
{else}
<h1>{if $node.parent_node_id|ne(ezini('NamespaceSettings','DefaultNamespaceNodeID','wiki.ini'))}<a href={$node.parent.url|ezurl} class="class-namespace-link">{$node.parent.name|wash}</a>: {/if}<a href={$node.url_alias|ezurl} class="ezp-title-link">{$node_name}</a></h1>
{/if}
<p class="ezp-article-meta">
    <span>{'Last updated'|i18n( 'design/ezpedia2027' )} <time datetime="{$node.object.modified|datetime( 'custom', '%Y-%m-%dT%H:%i:%s' )}">{$node.object.modified|datetime( 'custom', '%F %j, %Y' )}</time></span>
    <a class="ezp-edit-link" href={concat( '/content/edit/', $node.contentobject_id )|ezurl}><svg aria-hidden="true" viewBox="0 0 24 24" width="16" height="16"><path d="M4 20h4L19 9l-4-4L4 16v4Z" /><path d="m13.5 6.5 4 4" /></svg>{'Edit this page'|i18n( 'design/ezpedia2027' )}</a>
    <a href={concat( '/content/history/', $node.contentobject_id )|ezurl}>{'History'|i18n( 'design/wiki/pagelayout' )}</a>
</p>
{include uri="design:parts/translation_tabs.tpl" node=$node}
</header>

{if $is_main|not}
<nav class="content-navigator" aria-label="{'Articles in this namespace'|i18n( 'design/ezpedia2027' )}">
    {if $previous_topic}
        <a class="content-navigator-previous" href={$previous_topic[0].url_alias|ezurl} title="{$previous_topic[0].name|wash}"><span aria-hidden="true">&larr;</span> {'Previous article'|i18n( 'design/base' )}</a>
    {else}
        <span class="content-navigator-previous-disabled"><span aria-hidden="true">&larr;</span> {'Previous article'|i18n( 'design/base' )}</span>
    {/if}
    <a class="content-navigator-forum-link" href={$node.parent.url_alias|ezurl}>{$node.parent.name|wash}</a>
    {if $next_topic}
        <a class="content-navigator-next" href={$next_topic[0].url_alias|ezurl} title="{$next_topic[0].name|wash}">{'Next article'|i18n( 'design/base' )} <span aria-hidden="true">&rarr;</span></a>
    {else}
        <span class="content-navigator-next-disabled">{'Next article'|i18n( 'design/base' )} <span aria-hidden="true">&rarr;</span></span>
    {/if}
</nav>
{/if}

{if and( $node.data_map.show_toc.data_int|eq(1), is_set( $node.data_map.content ) )}
<nav class="toc" aria-label="{'Table of contents'|i18n( 'design/ezpedia2027' )}">
<p>Table of contents:</p>
{eztoc( $node.data_map.content )}
</nav>
{/if}

<div class="attribute-long"{if and( $is_main|not, $node.data_map.show_toc.data_int|ne(1) )} data-ezp-toc{/if}>
    {attribute_view_gui attribute=$node.data_map.content}
</div>
{if is_set( $node.data_map.tags )}{include uri="design:parts/article_tags.tpl" attribute=$node.data_map.tags}{/if}
</article>
{undef $previous_topic $next_topic $is_main}
{/default}
