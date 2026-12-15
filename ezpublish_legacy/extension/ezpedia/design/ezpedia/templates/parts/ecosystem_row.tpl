{* ezpedia2027 and Classic: one post of the "Ecosystem" block. Parameters: item (title, link, date; with chip also name,
   initial, home, source), chip (show the source chip, for the merged list). Same row classes as "Recent activity". *}
<li class="ezp-recent-row ezp-eco-row">
    <a class="ezp-recent-link" href="{$item.link|wash}" rel="noopener">{$item.title|wash}</a>
    <p class="ezp-recent-meta">
        {if $chip}<a class="ezp-chip ezp-eco-chip ezp-eco-c-{$item.source|wash}" href="{$item.home|wash}" rel="noopener"><span class="ezp-eco-initial" aria-hidden="true">{$item.initial|wash}</span><span class="ezp-chip-label">{$item.name|wash}</span></a>{/if}
        {if $item.date|gt( 0 )}<time datetime="{$item.date|datetime( 'custom', '%Y-%m-%d' )}">{$item.date|datetime( 'custom', '%j %M %Y' )}</time>{/if}
    </p>
</li>
