{* ezpedia2027: one address per page for search engines. Every page answers under several (with and without /en, on
   other host names, and in the languages it has no translation for). The canonical link names the one that counts:
   the translation of this language site, else the English one, else the first; English without /en, as sitemap.xml
   lists it. The alternate links name the other translations. Full views only, no further pages of a list.
   The main page is / in English and /de, /fr ... in the other languages.
   The host is wiki.ini [MainAddress] Host, at whichever name the page is read; empty: site.ini SiteURL.
   Parameters: node_id. *}
{def $cn_host=ezini( 'MainAddress', 'Host', 'wiki.ini' )
     $cn_base=concat( 'https://', cond( $cn_host, $cn_host, ezini( 'SiteSettings', 'SiteURL' ) ) )
     $cn_node=fetch( 'content', 'node', hash( 'node_id', $node_id ) )
     $cn_links=array()
     $cn_url=''
     $cn_this=''
     $cn_eng=''
     $cn_first=''}
{if $cn_node}
{foreach ezpedia_translation_urls( $cn_node ) as $cn_tab}{if $cn_tab.direct}
{set $cn_url=concat( $cn_base, cond( eq( $cn_tab.locale, 'eng-US' ), $cn_tab.url|extract( 3 ), $cn_tab.url ) )}
{if eq( $node_id, 4408 )}{set $cn_url=concat( $cn_base, '/', cond( eq( $cn_tab.locale, 'eng-US' ), '', $cn_tab.url|explode( '/' ).1 ) )}{/if}
{set $cn_links=$cn_links|append( hash( 'lang', $cn_tab.http_locale, 'url', $cn_url ) )}
{if $cn_tab.current}{set $cn_this=$cn_url}{/if}
{if eq( $cn_tab.locale, 'eng-US' )}{set $cn_eng=$cn_url}{/if}
{if $cn_first|not}{set $cn_first=$cn_url}{/if}
{/if}{/foreach}
{if $cn_first}
<link rel="canonical" href="{cond( $cn_this, $cn_this, $cn_eng, $cn_eng, $cn_first )|wash}" />
{if $cn_links|count|gt( 1 )}
{foreach $cn_links as $cn_link}
<link rel="alternate" hreflang="{$cn_link.lang|wash}" href="{$cn_link.url|wash}" />
{/foreach}
{if $cn_eng}<link rel="alternate" hreflang="x-default" href="{$cn_eng|wash}" />{/if}
{/if}
{/if}
{/if}
{undef $cn_host $cn_base $cn_node $cn_links $cn_url $cn_this $cn_eng $cn_first}
