{* Classic: the main page's "Ecosystem" block (custom tag <ecosystemfeeds>, owner 2026-12-13): the newest posts of every
   source merged, each with its source chip (2027 adds a tab per source: design/ezpedia2027/templates/parts/
   ecosystem_feeds.tpl). Rows: parts/ecosystem_row.tpl. Styles: ezpedia-ecosystem-classic.css. *}
{def $latest=fetch( 'ezpedia', 'ecosystem_latest', hash( 'limit', 8 ) )}
<section class="ezp-eco" aria-label="{'Newest posts across the Exponential ecosystem'|i18n( 'design/ezpedia2027' )}">
    {if $latest}
    <ol class="ezp-recent-list">
    {foreach $latest as $item}{include uri='design:parts/ecosystem_row.tpl' item=$item chip=true()}{/foreach}
    </ol>
    {/if}
</section>
{undef $latest}
