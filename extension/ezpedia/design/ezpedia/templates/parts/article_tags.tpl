{* The tags of an article, each a link to its list (/tags/tag/<slug>); nothing when it has none (2026-12-13).
   Parameters: attribute (the article's "tags" ezkeyword attribute). *}
{if and( is_set( $attribute ), $attribute.has_content )}
<nav class="ezp-article-tags" aria-label="{'Tags'|i18n( 'design/ezpedia/tags' )}">
    <span class="ezp-article-tags-label">{'Tags'|i18n( 'design/ezpedia/tags' )}:</span>
    <ul class="ezp-tag-list">
    {foreach $attribute.content.keywords as $keyword}
        <li><a class="ezp-tag-chip" rel="tag" href={concat( '/tags/tag/', tag_slug( $keyword ) )|ezurl}>{$keyword|wash}</a></li>
    {/foreach}
    </ul>
</nav>
{/if}
