{* Needed variables:
   - $object
   The site language box (2026-12-13): every site language of wiki.ini [RegionalSettings] LanguageMenu[], in that
   order, with its flag and its native name (the LanguageName of its locale file), linking to the same page on that
   language's siteaccess (SiteURLList[<locale>]). An article without a translation in that language shows there in
   English (the siteaccess falls back to eng-US). The language of the current siteaccess is marked;
   languages the page is translated into carry a dot. Both designs (ezpedia2027 and Classic) use this template.
*}
{def $languageMenu=ezini('RegionalSettings','LanguageMenu','wiki.ini')
     $languageFlags=ezini('RegionalSettings','LanguageMenuFlag','wiki.ini')
     $flagURL=''
     $localSiteURLList=ezini('RegionalSettings','SiteURLList','wiki.ini')
     $siteLocale=ezini('RegionalSettings','ContentObjectLocale')
     $pagePath=''
     $translated=array()
     $menuLocale=false()
     $localSiteURL=''}
{if and( $object, $object.main_node )}
    {set $pagePath=$object.main_node.url_alias}
    {* every translation the object has (its language mask; $object.languages is filtered by this siteaccess's
       SiteLanguageList), from the ezpedia operator the translation tabs use (2026-12-13) *}
    {foreach ezpedia_translation_urls( $object.main_node ) as $translation}{set $translated=$translated|append($translation.locale)}{/foreach}
{/if}
{if $languageMenu|count|gt(0)}
<div class="menubox menubox-languages">
    <div class="menubox-title">{'Languages'|i18n('design/wiki/pagelayout')}</div>
    <div class="menubox-content">
        <ul class="languages">
        {foreach $languageMenu as $menuLocaleCode}
            {if is_set( $localSiteURLList[$menuLocaleCode] )|not}{continue}{/if}
            {set $menuLocale=fetch( 'content', 'locale', hash( 'locale_code', $menuLocaleCode ) )}
            {* the kernel's switchlanguage module turns this page's alias into its alias in the target language and redirects there (a URL alias differs per language: /de/ez/startseite is /sw/ez/main_page), so visitors always land on a nice URL *}{* host-relative (2026-12-13): the visitor stays on the host they came by; SiteURLList's host is never used *}{set $localSiteURL=cond( $pagePath|ne( '' ), concat( '/switchlanguage/to/', $localSiteURLList[$menuLocaleCode]|explode( '/' )|extract_left( 4 )|extract_right( 1 )|implode( '' ), '/', $pagePath )|ezurl( 'no' ), concat( '/', $localSiteURLList[$menuLocaleCode]|explode( '/' )|extract_left( 4 )|extract_right( 1 )|implode( '' ), '/' ) )}
            <li{if $menuLocaleCode|eq( $siteLocale )} class="current"{/if}>
            {if is_set( $languageFlags[$menuLocaleCode] )}{set $flagURL=$languageFlags[$menuLocaleCode]|ezimage( no )}{else}{set $flagURL=$menuLocaleCode|flag_icon}{/if}
            <img src="{$flagURL}" width="18" height="12" alt="" />&nbsp;<a href="{$localSiteURL|wash}" hreflang="{$menuLocale.http_locale_code|wash}" lang="{$menuLocale.http_locale_code|wash}" dir="{$menuLocale.text_direction|wash}"{if $menuLocaleCode|eq( $siteLocale )} aria-current="true"{/if} title="{$menuLocale.intl_language_name|wash}">{$menuLocale.language_name|wash}</a>{if and( $translated|contains( $menuLocaleCode ), $menuLocaleCode|ne( $siteLocale ) )} <span class="language-translated" title="{'View translation'|i18n( 'design/wiki/pagelayout' )}">&#8226;</span>{/if}
            </li>
        {/foreach}
        </ul>
    </div>
</div>
{/if}
{undef $languageMenu $languageFlags $flagURL $localSiteURLList $siteLocale $pagePath $translated $menuLocale $localSiteURL}
