{* /tags/tag/<slug>: the articles of one tag, the newest change first (2026-12-13).
   Variables from the view: $tag (keyword, slug, count, size), $offset, $limit, $view_parameters. *}
{def $page=fetch( 'tags', 'articles', hash( 'slug', $tag.slug, 'offset', $offset, 'limit', $limit ) )}
<div class="ezp-tags">
<h1>{'Articles tagged “%tag”'|i18n( 'design/ezpedia/tags', '', hash( '%tag', $tag.keyword ) )|wash}</h1>
<p class="ezp-tags-intro">{'%count articles, the most recently updated first.'|i18n( 'design/ezpedia/tags', '', hash( '%count', $tag.count ) )} <a href={'/tags'|ezurl}>{'All tags'|i18n( 'design/ezpedia/tags' )}</a></p>
<ul class="ezp-tag-articles">
{foreach $page.items as $item}
    <li>
        <a class="ezp-tag-article-title" href={$item.url|ezurl}>{$item.name|wash}</a>
        <span class="ezp-tag-article-meta">{if $item.parent_name}<a href={$item.parent_url|ezurl}>{$item.parent_name|wash}</a> · {/if}{'Updated'|i18n( 'design/ezpedia/tags' )} <time datetime="{$item.modified|datetime( 'custom', '%Y-%m-%d' )}">{$item.modified|datetime( 'custom', '%F %j, %Y' )}</time>{def $others=array()}{foreach $item.tags as $o}{if $o.slug|ne( $tag.slug )}{set $others=$others|append( $o )}{/if}{/foreach}{if $others|count} · {foreach $others as $o}<a rel="tag" href={concat( '/tags/tag/', $o.slug )|ezurl}>{$o.keyword|wash}</a>{delimiter}, {/delimiter}{/foreach}{/if}{undef $others}</span>
    </li>
{/foreach}
</ul>
{include name=navigator uri='design:navigator/google.tpl' page_uri=concat( '/tags/tag/', $tag.slug ) item_count=$tag.count view_parameters=$view_parameters item_limit=$limit}
</div>
{undef $page}
