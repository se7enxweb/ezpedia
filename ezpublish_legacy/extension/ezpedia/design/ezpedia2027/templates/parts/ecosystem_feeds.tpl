{* ezpedia2027: the main page's "Ecosystem" block (custom tag <ecosystemfeeds>, owner 2026-12-13): one card with tabs,
   the same tab component as the "Recent activity" card (parts/recent_tabs.tpl, ezpedia2027-tabs.js, its styles in
   ezpedia2027.css). "All" (selected, not remembered): the newest posts of every source merged, each with its source chip;
   then one tab per source: its newest posts, its home and its feed. Without script only "All" shows (the other panels
   carry hidden). Rows: parts/ecosystem_row.tpl. Data: fetch( 'ezpedia', 'ecosystem' | 'ecosystem_latest' ) read the
   file the cronjob part "ecosystemfeeds" writes every 20 minutes; the page never fetches a feed. Feed text is washed;
   links leave with rel="noopener". Own styles: ezpedia2027-ecosystem.css. *}
{def $latest=fetch( 'ezpedia', 'ecosystem_latest', hash( 'limit', 8 ) )
     $sources=fetch( 'ezpedia', 'ecosystem', hash( 'limit', 5 ) )
     $panels=array( hash( 'key', 'all', 'title', 'All'|i18n( 'design/ezpedia2027' ) ) )}
{foreach $sources as $source}{set $panels=$panels|append( hash( 'key', $source.key, 'title', $source.name ) )}{/foreach}
<section class="ezp-eco" data-ezp-tabs="" aria-label="{'Newest posts across the Exponential ecosystem'|i18n( 'design/ezpedia2027' )}">
    {include uri='design:parts/recent_tabs.tpl' panels=$panels prefix='ezp-eco' label='Ecosystem news and blogs'|i18n( 'design/ezpedia2027' )}
    <div class="ezp-recent-panel" role="tabpanel" id="ezp-eco-all" aria-labelledby="ezp-eco-tab-all" data-ezp-panel="all" tabindex="0">
        {if $latest}
        <ol class="ezp-recent-list">
        {foreach $latest as $item}{include uri='design:parts/ecosystem_row.tpl' item=$item chip=true()}{/foreach}
        </ol>
        {else}
        <p class="ezp-recent-empty">{"There is no new content since your last visit."|i18n("design/standard/content/newcontent")}</p>
        {/if}
    </div>
    {foreach $sources as $source}
    {def $kind=cond( $source.feed_type|eq( 'atom' ), 'Atom', 'RSS' )}
    <div class="ezp-recent-panel" role="tabpanel" id="ezp-eco-{$source.key|wash}" aria-labelledby="ezp-eco-tab-{$source.key|wash}" data-ezp-panel="{$source.key|wash}" tabindex="0" hidden>
        <header class="ezp-recent-head">
            <p class="ezp-recent-intro"><a href="{$source.home|wash}" rel="noopener">{$source.name|wash}</a></p>
            <p class="ezp-feedlinks">{if $kind|eq( 'Atom' )}<a class="atom-link" href="{$source.feed|wash}" rel="noopener" title="{$source.name|wash} {'Atom feed'|i18n( 'design/ezpedia2027' )}">Atom</a>{else}<a class="rss-link" href="{$source.feed|wash}" rel="noopener" title="{$source.name|wash} {'RSS feed'|i18n( 'design/ezpedia2027' )}"><img src={'images/icons/feed/feed-icon-16x16.png'|ezdesign} width="16" height="16" alt="" />RSS</a>{/if}</p>
        </header>
        {if $source.items}
        <ol class="ezp-recent-list">
        {foreach $source.items as $item}{include uri='design:parts/ecosystem_row.tpl' item=$item chip=false()}{/foreach}
        </ol>
        {else}
        <p class="ezp-recent-empty"><a href="{$source.home|wash}" rel="noopener">{'Read the latest posts'|i18n( 'design/ezpedia2027' )}</a></p>
        {/if}
    </div>
    {undef $kind}
    {/foreach}
</section>
{undef $latest $sources $panels}
