{* ezpedia2027: the namespaces menu of design/wiki without inline styles; same list, same cache block.
   Each namespace has its colored icon (parts/namespace_icon.tpl, keyed by the node's URL name; owner 2026-12-13). *}
{cache-block keys=array( 'ezpedia-namespaces-2027-icons' ) expiry=3600}
<div class="menubox menubox-namespaces">
    <div class="menubox-title"><a href={"/about/namespaces"|ezurl}>{'Namespaces'|i18n('design/wiki/content/edit')}</a></div>
    <div class="menubox-content">
    {def $namespaces=fetch( 'content', 'list', hash( 'parent_node_id', 2, 'class_id', 16, 'sort_by', array( 'priority', true() ) ) )}
    <ul>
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
