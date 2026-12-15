{* ezpedia2027: the translation tabs under "Last updated" (owner 2026-12-13): one tab per translation this page has,
   each a direct link to that translation's own nice URL on its language site (ezpedia_translation_urls( $node ):
   SiteURLList + the node's alias in that language; the switchlanguage address only when there is no alias), with
   its flag and native name; the language of this site is marked (aria-current). Shown only with more than one
   translation. Up to 8 tabs in the row (the current one always among them), the rest behind "+N more" (a details
   element: no script needed). Styles: ezpedia2027-trtabs.css. Parameters: node. *}
{def $tt_tabs=ezpedia_translation_urls( $node )
     $tt_main=array()
     $tt_rest=array()
     $tt_max=8}
{if $tt_tabs|count|gt( 1 )}
{foreach $tt_tabs as $tt}{if or( $tt.current, $tt_main|count|lt( sub( $tt_max, 1 ) ), and( $tt_main|count|lt( $tt_max ), $tt_tabs|count|le( $tt_max ) ) )}{set $tt_main=$tt_main|append( $tt )}{else}{set $tt_rest=$tt_rest|append( $tt )}{/if}{/foreach}
<nav class="ezp-trtabs" aria-label="{'Translations of this page'|i18n( 'design/ezpedia2027' )}">
    <ul class="ezp-trtabs-list">
    {foreach $tt_main as $tt}{include uri='design:parts/translation_tab.tpl' tab=$tt}{/foreach}
    {if $tt_rest}
        <li class="ezp-trtabs-moreitem"><details class="ezp-trtabs-more">
            <summary><span aria-hidden="true">+</span>{$tt_rest|count}<span class="ezp-sr"> {'more translations'|i18n( 'design/ezpedia2027' )}</span><span class="ezp-trtabs-more-word" aria-hidden="true"> {'more'|i18n( 'design/ezpedia2027' )}</span></summary>
            <ul class="ezp-trtabs-list">{foreach $tt_rest as $tt}{include uri='design:parts/translation_tab.tpl' tab=$tt}{/foreach}</ul>
        </details></li>
    {/if}
    </ul>
</nav>
{/if}
{undef $tt_tabs $tt_main $tt_rest $tt_max}
