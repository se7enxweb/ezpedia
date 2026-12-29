{* ezpedia2027: the site language box (owner 2026-12-13, perf): the language of this site, then "Languages (45)", a
   disclosure with every site language of wiki.ini [RegionalSettings] LanguageMenu[] in that order, flag (a data URI
   from ezpedia2027-flags.css, no image request) and native name, each linking host-relative to this page on that
   language's siteaccess (switchlanguage finds the alias there). Languages this page is translated into carry a dot
   (from ezpedia_translation_urls: every translation the object has). Classic keeps design/wiki's template.
   Needed variables: $object. *}
{def $languageMenu=ezini('RegionalSettings','LanguageMenu','wiki.ini')
     $localSiteURLList=ezini('RegionalSettings','SiteURLList','wiki.ini')
     $siteLocale=ezini('RegionalSettings','ContentObjectLocale')
     $pagePath=''
     $translated=array()
     $menuLocale=false()
     $localSiteURL=''
     $lm_count=0
     $lm_here=fetch( 'content', 'locale', hash( 'locale_code', $siteLocale ) )}
{if and( $object, $object.main_node )}
    {set $pagePath=$object.main_node.url_alias}
    {foreach ezpedia_translation_urls( $object.main_node ) as $translation}{set $translated=$translated|append($translation.locale)}{/foreach}
{/if}
{foreach $languageMenu as $code}{if is_set( $localSiteURLList[$code] )}{set $lm_count=$lm_count|inc}{/if}{/foreach}
{if $lm_count|gt(0)}
<div class="menubox menubox-languages">
    <div class="menubox-title">{'Languages'|i18n('design/wiki/pagelayout')}</div>
    <div class="menubox-content">
        <p class="ezp-lang-here"><span class="ezp-flag ezp-flag-{$siteLocale|wash}" aria-hidden="true"></span> <span lang="{$lm_here.http_locale_code|wash}">{$lm_here.language_name|wash}</span></p>
        <details class="ezp-lang-more">
            <summary>{'Languages'|i18n('design/wiki/pagelayout')} ({$lm_count})</summary>
            <ul class="languages">
            {foreach $languageMenu as $menuLocaleCode}
                {if is_set( $localSiteURLList[$menuLocaleCode] )|not}{continue}{/if}
                {set $menuLocale=fetch( 'content', 'locale', hash( 'locale_code', $menuLocaleCode ) )}
                {set $localSiteURL=cond( $pagePath|ne( '' ), concat( '/switchlanguage/to/', $localSiteURLList[$menuLocaleCode]|explode( '/' )|extract_left( 4 )|extract_right( 1 )|implode( '' ), '/', $pagePath )|ezurl( 'no' ), concat( '/', $localSiteURLList[$menuLocaleCode]|explode( '/' )|extract_left( 4 )|extract_right( 1 )|implode( '' ), '/' ) )}
                <li{if $menuLocaleCode|eq( $siteLocale )} class="current"{/if}><span class="ezp-flag ezp-flag-{$menuLocaleCode|wash}" aria-hidden="true"></span> <a href="{$localSiteURL|wash}"{if $pagePath|ne( '' )} rel="nofollow"{/if} hreflang="{$menuLocale.http_locale_code|wash}" lang="{$menuLocale.http_locale_code|wash}" dir="{$menuLocale.text_direction|wash}"{if $menuLocaleCode|eq( $siteLocale )} aria-current="true"{/if} title="{$menuLocale.intl_language_name|wash}">{$menuLocale.language_name|wash}</a>{if and( $translated|contains( $menuLocaleCode ), $menuLocaleCode|ne( $siteLocale ) )} <span class="language-translated" title="{'View translation'|i18n( 'design/wiki/pagelayout' )}">&#8226;</span>{/if}</li>
            {/foreach}
            </ul>
        </details>
    </div>
</div>
{/if}
{undef $languageMenu $localSiteURLList $siteLocale $pagePath $translated $menuLocale $localSiteURL $lm_count $lm_here}
