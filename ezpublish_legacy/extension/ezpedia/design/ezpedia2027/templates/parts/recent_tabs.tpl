{* ezpedia2027: a tab list for a card of panels (parts/recent_activity.tpl). Parameters: panels (hashes with key and
   title, in tab order; the first is selected), prefix (id prefix: tab <prefix>-tab-<key>, panel <prefix>-<key>),
   label (optional, the tab list's name; "Recent activity" if not given; the "Ecosystem" block passes its own).
   Shown only with script (html.js); the script (ezpedia2027-tabs.js) does the switching and the keyboard. *}
<div class="ezp-tabs" role="tablist" aria-label="{first_set( $label, 'Recent activity'|i18n( 'design/ezpedia2027' ) )|wash}">
{foreach $panels as $i => $panel}
    <button type="button" class="ezp-tab" role="tab" id="{$prefix}-tab-{$panel.key}" data-ezp-tab="{$panel.key}" aria-controls="{$prefix}-{$panel.key}" aria-selected="{if $i|eq(0)}true{else}false{/if}" tabindex="{if $i|eq(0)}0{else}-1{/if}">{$panel.title|wash}</button>
{/foreach}
</div>
