{* Classic: the namespaces menu of design/wiki (extension/wikidesign) with the colored namespace icons
   (parts/namespace_icon.tpl; owner 2026-12-13). Same list, same exclusions, same hourly cache block; the two inline
   styles of the wiki copy (title link color, 1.4em item size) moved to ezpedia-namespace-icons-classic.css. *}
{cache-block keys=array( 'ezpedia-namespaces-icons' ) expiry=3600}
<div class="menubox menubox-namespaces">
    <div class="menubox-title"><a class="ezp-nsc-title" href={"/about/namespaces"|ezurl}>{'Namespaces'|i18n('design/wiki/content/edit')}</a></div>
    <div class="menubox-content">
    {def $namespaces=fetch( 'content', 'list', hash( 'parent_node_id', 2, 'class_id', 16, 'sort_by', array( 'priority', true() ) ) )}
    <ul class="ezp-nsc-list">
    {foreach $namespaces as $n}
    {if and( array( 'spotlight', 'template', 'snippets_for_ez_publish_3', 'historical', 'test_notifications' )|contains( $n.url )|not, $n.object.published )}
        <li><a href={$n.url|ezurl}>{include uri='design:parts/namespace_icon.tpl' key=$n.url}<span class="ezp-nsi-label">{$n.name|wash}</span></a></li>
    {/if}
    {/foreach}
    </ul>
    {undef $namespaces}
    </div>
</div>
{/cache-block}
