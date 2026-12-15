{* /tags: every tag of the articles, sized by how many articles carry it (2026-12-13). Data: fetch( 'tags', 'cloud' ). *}
{def $tags=fetch( 'tags', 'cloud' )}
<div class="ezp-tags">
<h1>{'Tags'|i18n( 'design/ezpedia/tags' )}</h1>
<p class="ezp-tags-intro">{'%count topics of the eZpedia articles. The larger the name, the more articles carry it.'|i18n( 'design/ezpedia/tags', '', hash( '%count', $tags|count ) )}</p>
{if $tags|count}
<ul class="ezp-tag-cloud">
{foreach $tags as $tag}
    <li><a class="ezp-tag-size-{$tag.size}" rel="tag" href={concat( '/tags/tag/', $tag.slug )|ezurl} title="{'%count articles'|i18n( 'design/ezpedia/tags', '', hash( '%count', $tag.count ) )|wash}">{$tag.keyword|wash}</a> <span class="ezp-tag-count">({$tag.count})</span></li>
{/foreach}
</ul>
{else}
<p>{'No article has tags yet.'|i18n( 'design/ezpedia/tags' )}</p>
{/if}
</div>
{undef $tags}
