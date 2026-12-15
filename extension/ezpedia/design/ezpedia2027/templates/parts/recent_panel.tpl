{* ezpedia2027: one panel of the "Recent activity" card. Parameters: panel (key, title, intro, intro_link, intro_url,
   outro, feed, atom (has an /atom twin), feed_title, items, list_tag ol|ul), prefix. The feed links: RSS, Atom (if any), and OPML (every eZpedia feed in one list). The heading is for the page without script; with the tab
   list shown it is folded away (the tab names the panel through aria-labelledby). *}
<div class="ezp-recent-panel" role="tabpanel" id="{$prefix}-{$panel.key}" aria-labelledby="{$prefix}-tab-{$panel.key}" data-ezp-panel="{$panel.key}" tabindex="0">
    <header class="ezp-recent-head">
        <h3 class="ezp-recent-title">{$panel.title|wash}</h3>
        <p class="ezp-recent-intro">{$panel.intro|wash} <a href={$panel.intro_url|ezurl}>{$panel.intro_link|wash}</a>{if $panel.outro} {$panel.outro|wash}{/if}</p>
        <p class="ezp-feedlinks"><a class="rss-link" href="{$panel.feed}" title="{$panel.feed_title|wash} RSS feed"><img src={'images/icons/feed/feed-icon-16x16.png'|ezdesign} width="16" height="16" alt="" />RSS</a>{if $panel.atom}<a class="atom-link" href="{$panel.feed}/atom" title="{$panel.feed_title|wash} Atom feed">Atom</a>{/if}<a class="opml-link" href="/opml" title="{'All eZpedia feeds (OPML)'|i18n( 'design/ezpedia2027' )}">OPML</a></p>
        {if and( $panel.key|eq( 'git' ), $panel.items )}<p class="ezp-recent-updated">{'Last updated'|i18n( 'design/ezpedia2027' )} <time datetime="{$panel.items.0.updated|wash}">{$panel.items.0.updated|extract_left( 10 )|wash}</time></p>{/if}
    </header>
    {if $panel.items}
    <{$panel.list_tag} class="ezp-recent-list">
    {foreach $panel.items as $item max cond( $panel.key|eq( 'git' ), 20, 100 )}
        {if is_set( $panel.merged )}{include uri='design:parts/recent_row.tpl' item=$item.item kind=$item.kind show_kind=true()}{else}{include uri='design:parts/recent_row.tpl' item=$item kind=$panel.key}{/if}
    {/foreach}
    </{$panel.list_tag}>
    {else}
    <p class="ezp-recent-empty">{"There is no new content since your last visit."|i18n("design/standard/content/newcontent")}</p>
    {/if}
</div>
