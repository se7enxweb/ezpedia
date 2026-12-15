{* ezpedia2027 list pages (/updated and every namespace page, owner 2026-12-13): the view switch Cards | List | Simple.
   Parameters: page_uri (the page's address, e.g. '/updated' or '/exp'), view_parameters, mode (the view the server
   rendered: cards, list or simple). Each button is a link to the same page with (view)/<mode>, so it works without
   script and can be shared; with script (ezpedia2027-updated.js) a click switches at once and is remembered
   (localStorage ezpedia-list-view). aria-pressed marks the view shown. *}
{def $vs_text='' $vs_modes=array( hash( 'key', 'cards', 'label', 'Cards'|i18n( 'design/ezpedia2027' ), 'icon', '<rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.5"/>' ),
                                   hash( 'key', 'list', 'label', 'List'|i18n( 'design/ezpedia2027' ), 'icon', '<path d="M4 6h16"/><path d="M4 12h16"/><path d="M4 18h16"/>' ),
                                   hash( 'key', 'simple', 'label', 'Simple'|i18n( 'design/ezpedia2027' ), 'icon', '<circle cx="5" cy="6" r="1"/><circle cx="5" cy="12" r="1"/><circle cx="5" cy="18" r="1"/><path d="M9 6h11"/><path d="M9 12h11"/><path d="M9 18h11"/>' ) )}
{foreach $view_parameters as $vs_key => $vs_value}{if and( $vs_key|ne( 'view' ), $vs_value|ne( '' ) )}{set $vs_text=concat( $vs_text, '/(', $vs_key, ')/', $vs_value )}{/if}{/foreach}
<div class="ezp-upd-density" role="group" aria-label="{'View'|i18n( 'design/ezpedia2027' )}">
{foreach $vs_modes as $vs}<a class="ezp-upd-dbtn" role="button" href={concat( $page_uri, $vs_text, cond( $vs.key|eq( 'cards' ), '', concat( '/(view)/', $vs.key ) ) )|ezurl} rel="nofollow" data-ezp-density="{$vs.key}" aria-pressed="{cond( $mode|eq( $vs.key ), 'true', 'false' )}" title="{$vs.label|wash}"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">{$vs.icon}</svg><span class="ezp-upd-dlabel">{$vs.label|wash}</span></a>{/foreach}
</div>
{undef $vs_text $vs_modes}
