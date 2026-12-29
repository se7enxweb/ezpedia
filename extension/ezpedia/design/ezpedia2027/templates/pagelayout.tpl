{* ezpedia2027: the 2027 design layer of eZpedia. Same layout and includes as design/ezpedia/pagelayout.tpl
   (account strip, left column with the wiki menus, main content, footer), modern markup, one stylesheet from
   [StylesheetSettings] Ezpedia2027CSSFileList and one small script from [JavaScriptSettings] Ezpedia2027JavaScriptList
   (design.ini of extension/ezpedia). Switch back with [DesignSettings] SiteDesign=ezpedia. *}
{def $rssUpdateInclusions=array( 'ez','solution','project','historical','updated', 'changelog', 'about', 'discussion', 'snippet', 'learning' )
     $rssExclusions=array('main')
     $ezp_edit_mode=and( eq( $ui_component, 'content' ), eq( $ui_context, 'edit' ), array( 'edit' )|contains( $module_params.function_name ), $module_result.path.0.text|ne( 'History' ) )}
<!DOCTYPE html>
<html lang="{$site.http_equiv.Content-language|wash}" dir="{$site.text_direction|wash}" class="no-js"{if and( eq( ezini( 'MemberSettings', 'Enabled', 'exp_sso.ini' ), 'enabled' ), eq( ezini( 'SsoSettings', 'FrameCheck', 'wiki.ini' ), 'enabled' ) )} data-ezp-sso-check="{'/expsso/check'|ezurl( 'no' )}" data-ezp-sso-issuer="{ezini( 'MemberSettings', 'Issuer', 'exp_sso.ini' )|wash}" data-ezp-sso-return="{'images/logo/ezpedia-mark.svg'|ezdesign( 'no' )}"{/if}>
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<meta name="color-scheme" content="light dark" />
<meta name="theme-color" content="#ebebeb" media="(prefers-color-scheme: light)" />
<meta name="theme-color" content="#16181c" media="(prefers-color-scheme: dark)" />
{* Pre-paint guard (the one inline script, on purpose): applies the remembered theme and sidebar before
   the first paint, so nothing flashes. No CSS here; everything visual lives in the stylesheet.
   Signed in (is_logged_in cookie, 2026-12-14): the account links stay a hidden placeholder of the same size
   (ezp-me-pending) and the anonymous links never show; ezpMePaint() (called right after the account nav) paints
   the last ezpediame::state answer of this tab from sessionStorage (ezp-me, 5 min) at once, ezpedia2027-me.js
   then refreshes it. Not signed in: the stored answer is dropped, and with wiki.ini [SsoSettings] FrameCheck the
   silent sign-in check runs once per 10 minutes, also on pages the front cache serves (where no PHP runs), in a
   hidden frame 1 s after the page has loaded: /expsso/check -> the login site -> /expsso/accept -> a static image.
   The page reloads only when the frame signed the visitor in (is_logged_in cookie). Before 2026-12-14 the page
   itself went through /expsso/check with location.replace() before the first paint: a blank (black in dark mode)
   screen for 1.5-5 s on the first visit and on every reload more than 10 minutes after the last check. *}
<script>{literal}(function(d,w){var h=d.documentElement;h.className=h.className.replace('no-js','js');try{var t=localStorage.getItem('ezpedia-theme');if(t==='dark'||t==='light'){h.setAttribute('data-theme',t);}if(localStorage.getItem('ezpedia-sidebar')==='collapsed'){h.className+=' ezp-sidebar-collapsed';}var r=localStorage.getItem('ezpedia-recent-tab');if(r==='articles'||r==='git'||r==='discussions'){h.className+=' ezp-recent-tab-'+r;}}catch(e){}
function un(){h.className=h.className.replace(/\s*ezp-me-pending/g,'');}
if(/(^|;\s*)is_logged_in=true(;|$)/.test(d.cookie)){h.className+=' ezp-me-pending';setTimeout(un,30000);
w.ezpMePaint=function(){var b=d.body;if(b&&b.hasAttribute('data-ezp-me-live')){un();return null;}try{var c=JSON.parse(sessionStorage.getItem('ezp-me')||'null');if(!c||!(Date.now()-c.t<300000)){return null;}var a=d.querySelector('[data-ezp-me="account"]');if(a&&typeof c.a==='string'){a.innerHTML=c.a;un();}return c;}catch(e){return null;}};}
else{try{sessionStorage.removeItem('ezp-me');}catch(e){}
var u=h.getAttribute('data-ezp-sso-check'),s=h.getAttribute('data-ezp-sso-issuer')||'',p=location.pathname,f='';try{f=d.referrer?new URL(d.referrer).hostname:'';}catch(e){}
if(u&&!/bot|crawl|spider|slurp|headless|lighthouse|preview/i.test(navigator.userAgent||'')&&!/\/(user|expsso|ezjscore|layout|content\/download|content\/edit)(\/|$)/.test(p)){try{var k='ezp-sso-checked',n=Date.now();if(s&&f===s){localStorage.setItem(k,n);}else if(w.top===w&&!(n-(+localStorage.getItem(k)||0)<600000)){localStorage.setItem(k,n);if(+localStorage.getItem(k)===n){w.addEventListener('load',function(){setTimeout(function(){var i=d.createElement('iframe');i.hidden=true;i.tabIndex=-1;i.title='';i.setAttribute('aria-hidden','true');i.onload=function(){if(/(^|;\s*)is_logged_in=true(;|$)/.test(d.cookie)){location.reload();}else if(i.parentNode){i.parentNode.removeChild(i);}};i.src=u+'?r='+encodeURIComponent(h.getAttribute('data-ezp-sso-return')||'/');d.body.appendChild(i);},1000);});}}}catch(e){}}}
})(document,window);{/literal}</script>

{include uri="design:page_head.tpl"}
{* the one address of this page for search engines (parts/canonical.tpl); not on the main page, on further pages of
   a list and on other views *}
{if and( is_set( $module_result.node_id ), is_set( $module_result.content_info.viewmode ), $module_result.node_id|ne( 4408 ) )}
{if and( $module_result.content_info.viewmode|eq( 'full' ), first_set( $module_result.view_parameters.offset, 0 )|not )}
{include uri="design:parts/canonical.tpl" node_id=$module_result.node_id}
{/if}
{/if}

{ezcss_load( ezini( 'StylesheetSettings', 'Ezpedia2027CSSFileList', 'design.ini' ) )}
<link rel="icon" href={'images/logo/ezpedia-mark.svg'|ezdesign} type="image/svg+xml" />

{def $openSearchDescriptions=ezini('OpenSearchSettings','DescriptionList','opensearch.ini')}
{foreach $openSearchDescriptions as $searchIdentifier}
{def $blockName=concat('OpenSearch_', $searchIdentifier)
     $url=ezini($blockName, 'URL', 'opensearch.ini')
     $title=ezini($blockName, 'Title', 'opensearch.ini')}
<link rel="search" type="application/opensearchdescription+xml" title="{$title|wash}" href="{$url}" />
{undef $url $title $blockName}
{/foreach}
{undef $openSearchDescriptions}

{cache-block keys=array( 'ezpedia-rss-links' ) expiry=3600}
{* Atom next to every RSS feed (2026-12-13): rss/updated/<feed>/atom, and the kernel Atom export <name>-atom *}
{def $rssList=fetch('rss','list')
     $atomFeeds=array()}
{foreach $rssList as $rss}{if eq( $rss.rss_version, 'ATOM' )}{set $atomFeeds=$atomFeeds|append( $rss.access_url )}{/if}{/foreach}
{foreach $rssList as $rss}
{if eq( $rss.rss_version, 'ATOM' )}
{elseif and( $rssUpdateInclusions|contains( $rss.access_url ), $rssExclusions|contains( $rss.access_url )|not )}
<link rel="alternate" type="application/rss+xml" title="{$rss.title|wash}" href={concat("/rss/updated/",$rss.access_url)|ezurl} />
<link rel="alternate" type="application/atom+xml" title="{$rss.title|wash} (Atom)" href={concat("/rss/updated/",$rss.access_url,"/atom")|ezurl} />
{elseif $rssExclusions|contains( $rss.access_url )|not}
<link rel="alternate" type="application/rss+xml" title="{$rss.title|wash}" href={concat("/rss/feed/",$rss.access_url)|ezurl} />
{if $atomFeeds|contains( concat( $rss.access_url, '-atom' ) )}<link rel="alternate" type="application/atom+xml" title="{$rss.title|wash} (Atom)" href={concat("/rss/feed/",$rss.access_url,"-atom")|ezurl} />{/if}
{/if}
{/foreach}
{undef $rssList $atomFeeds}
{/cache-block}
{* every eZpedia feed in one OPML list (rss/opml, 2026-12-13) *}
<link rel="outline" type="text/x-opml" title="eZpedia feeds (OPML)" href={'/opml'|ezurl} />

<meta name="verify-v1" content="uOqfIe9V7lA3f6J2IBorxWguZry2qShFFUVs4fVxOiU=" />
</head>
{* signed-in pages from the shared cache (2026-12-14): a signed-in visitor gets most pages as the front cache keeps them
   for everybody; ezpedia2027-me.js then fills the account links and the few other personal parts (the [data-ezp-me]
   slots) from ezpediame::state. A page rendered for the visitor (data-ezp-me-live) needs nothing. *}
{def $ezp_me_user=fetch( 'user', 'current_user' )}
<body class="ezp{if $ezp_edit_mode} ezp-editing{/if}" data-ezp-me-url={'/ezjscore/call/ezpediame::state'|ezurl} data-ezp-me-node="{if is_set( $module_result.node_id )}{$module_result.node_id|int}{else}0{/if}"{if $ezp_me_user.is_logged_in} data-ezp-me-live="1" data-ezp-list-limit="{ezpreference( 'ezpedia_list_limit' )|wash}"{/if}>
{undef $ezp_me_user}
<a class="ezp-skip" href="#maincontent">{'Skip to content'|i18n( 'design/ezpedia2027' )}</a>

<div id="allcontent">


    <header class="ezp-header">
        <button class="ezp-menu-button" type="button" aria-controls="leftmenu" aria-expanded="false" data-ezp-menu>
            <svg aria-hidden="true" viewBox="0 0 24 24" width="22" height="22"><path d="M3 6h18M3 12h18M3 18h18" /></svg>
            <span class="ezp-sr">{'Menu'|i18n( 'design/ezpedia2027' )}</span>
        </button>
        <div class="ezp-brand">{include uri="design:page_logo.tpl"}</div>
        <div id="topmenu">
            <nav class="ezp-account" data-ezp-me="account" aria-label="{'Account'|i18n( 'design/ezpedia2027' )}">
            {include uri="design:page_top.tpl"}
            </nav>
            {* signed in: paint the remembered account links before the first paint (see the pre-paint guard) *}
            <script>{literal}window.ezpMePaint&&window.ezpMePaint();{/literal}</script>
        </div>
        <div class="ezp-header-tools">
            {* notifications (2026-12-13): the bell and its panel; ezpedia2027-notify.js fills them from ezpedianotify::list *}
            <div class="ezp-notify">
                <button class="ezp-notify-button" type="button" data-ezp-notify data-ezp-notify-url={'/ezjscore/call/ezpedianotify::list'|ezurl} aria-expanded="false" aria-controls="ezp-notify-panel" aria-keyshortcuts="n" title="{'Notifications (n)'|i18n( 'design/ezpedia2027' )}">
                    <svg aria-hidden="true" viewBox="0 0 24 24" width="20" height="20"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9" /><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0" /></svg>
                    <span class="ezp-notify-badge" data-ezp-notify-badge aria-hidden="true" hidden>0</span>
                    <span class="ezp-sr" data-ezp-notify-label>{'Notifications'|i18n( 'design/ezpedia2027' )}</span>
                </button>
                <div id="ezp-notify-panel" class="ezp-notify-panel" role="dialog" aria-modal="false" aria-labelledby="ezp-notify-title" hidden
                     data-text-notifications="{'Notifications'|i18n( 'design/ezpedia2027' )}"
                     data-text-unread="{'%n unread'|i18n( 'design/ezpedia2027' )}"
                     data-text-unread-one="{'Unread'|i18n( 'design/ezpedia2027' )}"
                     data-text-empty="{'You are all caught up.'|i18n( 'design/ezpedia2027' )}"
                     data-text-loading="{'Loading…'|i18n( 'design/ezpedia2027' )}"
                     data-text-more="{'Read more'|i18n( 'design/ezpedia2027' )}"
                     data-text-dismiss="{'Dismiss this message'|i18n( 'design/ezpedia2027' )}"
                     data-text-kind-announcement="{'News'|i18n( 'design/ezpedia2027' )}"
                     data-text-kind-tip="{'Tip'|i18n( 'design/ezpedia2027' )}"
                     data-text-kind-article="{'New article'|i18n( 'design/ezpedia2027' )}"
                     data-text-kind-update="{'Updated'|i18n( 'design/ezpedia2027' )}"
                     data-text-kind-discussion="{'Discussion'|i18n( 'design/ezpedia2027' )}"
                     data-text-kind-ecosystem="{'Ecosystem'|i18n( 'design/ezpedia2027' )}"
                     data-text-kind-milestone="{'Milestone'|i18n( 'design/ezpedia2027' )}">
                    <div class="ezp-notify-head">
                        <h2 id="ezp-notify-title" tabindex="-1">{'Notifications'|i18n( 'design/ezpedia2027' )}</h2>
                        <button class="ezp-notify-markall" type="button" data-ezp-notify-markall>{'Mark all read'|i18n( 'design/ezpedia2027' )}</button>
                        <button class="ezp-banner-close" type="button" data-ezp-notify-close>
                            <svg aria-hidden="true" viewBox="0 0 24 24" width="18" height="18"><path d="M6 6l12 12M18 6 6 18" /></svg>
                            <span class="ezp-sr">{'Close notifications'|i18n( 'design/ezpedia2027' )}</span>
                        </button>
                    </div>
                    <ul class="ezp-notify-list" data-ezp-notify-list></ul>
                    <p class="ezp-notify-empty" data-ezp-notify-empty role="status" hidden></p>
                </div>
            </div>
            <button class="ezp-theme-toggle" type="button" data-ezp-theme aria-pressed="false">
                <svg class="ezp-icon-moon" aria-hidden="true" viewBox="0 0 24 24" width="20" height="20"><path d="M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5Z" /></svg>
                <svg class="ezp-icon-sun" aria-hidden="true" viewBox="0 0 24 24" width="20" height="20"><circle cx="12" cy="12" r="4" /><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4" /></svg>
                <span class="ezp-sr">{'Dark mode'|i18n( 'design/ezpedia2027' )}</span>
            </button>
        </div>
    </header>

    {* the former one-time banner is now a notification (ezpedianotify.ini, announcement "fresh-look-2027"): popups
       appear here, fixed at the bottom, so they never move the page; the scrim is the phone sheet's backdrop *}
    <div class="ezp-notify-popups" data-ezp-notify-popup aria-live="polite"></div>
    <div class="ezp-notify-scrim" data-ezp-notify-scrim hidden></div>

    <div class="ezp-searchbar">
    {if $ezp_edit_mode|not}
        <button class="ezp-sidebar-handle" type="button" aria-controls="leftmenu" aria-expanded="true" data-ezp-sidebar data-label-hide="{'Hide sidebar'|i18n( 'design/ezpedia2027' )}" data-label-show="{'Show sidebar'|i18n( 'design/ezpedia2027' )}" title="{'Hide sidebar'|i18n( 'design/ezpedia2027' )}">
            <svg aria-hidden="true" viewBox="0 0 24 24" width="16" height="16"><path d="m15 6-6 6 6 6" /></svg>
            <span class="ezp-sr">{'Hide sidebar'|i18n( 'design/ezpedia2027' )}</span>
        </button>
    {/if}
            <form class="ezp-search" role="search" action={'/content/search'|ezurl} method="get">
                <label class="ezp-sr" for="ezp-search-input">{'Search eZpedia'|i18n( 'design/ezpedia2027' )}</label>
                <svg class="ezp-search-icon" aria-hidden="true" viewBox="0 0 24 24" width="18" height="18"><circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" /></svg>
                <input id="ezp-search-input" type="search" name="SearchText" placeholder="{'Search eZpedia'|i18n( 'design/ezpedia2027' )}" autocomplete="off" enterkeyhint="search" aria-keyshortcuts="/" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="ezp-suggest" data-ezp-suggest-url={'/ezjscore/call/ezpediasearch::suggest::'|ezurl} />
                <kbd class="ezp-kbd" title="{'Press / to search'|i18n( 'design/ezpedia2027' )}">/</kbd>
                <button class="ezp-sr ezp-sr-focusable" type="submit">{'Search'|i18n( 'design/wiki/pagelayout' )}</button>
                <ul id="ezp-suggest" class="ezp-suggest" role="listbox" aria-label="{'Suggestions'|i18n( 'design/ezpedia2027' )}" hidden></ul>
            </form>
    </div>

    <div id="columns">
    {if $ezp_edit_mode}
        <main id="maincontent" class="ezp-main ezp-main-edit" tabindex="-1">
        {$module_result.content}
        </main>
    {else}
        <nav id="leftmenu" aria-label="{'Wiki'|i18n( 'design/ezpedia2027' )}">
        <div id="leftmenu-design">
            <div class="ezp-menu-head">
                {include uri="design:page_logo.tpl"}
                <button class="ezp-menu-close" type="button" data-ezp-menu-close>
                    <svg aria-hidden="true" viewBox="0 0 24 24" width="20" height="20"><path d="M6 6l12 12M18 6 6 18" /></svg>
                    <span class="ezp-sr">{'Close menu'|i18n( 'design/ezpedia2027' )}</span>
                </button>
            </div>
            {if eq( $ui_context, 'browse' )}
            {elseif and( array('ezcontentnavigationpart','ezmedianavigationpart')|contains($module_result.navigation_part), is_set( $module_result.node_id )|not )}
                {include uri="design:menubox/namespaces.tpl"}
                {if and( array( 'notification', 'error', 'content' )|contains( $module_result.ui_component ),
                         array( 'Search', 'Error', 'History' )|contains( $module_result.path.0.text ) )}{include uri="design:menubox/search.tpl"}{/if}
                {include uri="design:menubox/create.tpl" parentClass='wiki_namespace' createClassID=17}
                {include uri="design:menubox/popular.tpl"}
                {include uri="design:menubox/users.tpl"}
            {elseif and( array('ezcontentnavigationpart','ezmedianavigationpart')|contains($module_result.navigation_part), is_set( $module_result.node_id ))}
                {include uri='design:menu/content.tpl' nd_id=$module_result.node_id}
            {elseif eq($module_result.navigation_part,'ezcontentnavigationpart')}
                {if and( $module_params.module_name|eq( 'notification', 'content' ), array('addtonotification','search','advancedsearch','diff','history')|contains($module_params.function_name))}
                    {def $ezp_object=fetch('content','object',hash('object_id',$module_params.parameters.ObjectID))}
                    {include uri='design:menu/content.tpl' nd_id=$ezp_object.main_node_id}
                    {undef $ezp_object}
                {else}
                    {include uri='design:menu/search.tpl'}
                {/if}
            {else}
                {include uri="design:menubox/namespaces.tpl"}
                {include uri="design:menubox/search.tpl"}
                {include uri="design:menubox/create.tpl" parentClass='wiki_namespace' createClassID=17}
                {def $rootNode=fetch('content','node', hash('node_id', 4408 ) )}
                {include uri="design:menubox/translations.tpl" object=$rootNode.object}
                {undef $rootNode}
                {include uri="design:menubox/popular.tpl"}
                {include uri="design:menubox/users.tpl"}
            {/if}
            {* Share (exp_share, 2026-12-14): one quiet button; the pop-up, its icons and scripts load on demand *}
            {if ne( $ui_context, 'browse' )}{include uri='design:menubox/exp_share.tpl'}{/if}
        </div>
        </nav>
        <div class="ezp-scrim" data-ezp-scrim hidden></div>

{* the shown translation's language and direction (2026-12-13): an English fallback article inside a right-to-left
   siteaccess reads left to right, an Arabic one inside an English page right to left *}
{def $ezp_content_locale=false()}{if and( is_set( $module_result.content_info ), is_set( $module_result.content_info.current_language ) )}{set $ezp_content_locale=fetch( 'content', 'locale', hash( 'locale_code', $module_result.content_info.current_language ) )}{/if}
        <main id="maincontent" class="ezp-main" tabindex="-1">
        <div id="maincontent-design"{if $ezp_content_locale} lang="{$ezp_content_locale.http_locale_code|wash}" dir="{$ezp_content_locale.text_direction|wash}"{/if}>
        {$module_result.content}
{undef $ezp_content_locale}
        </div>
        </main>
    {/if}
    </div>

    <footer id="footer" class="ezp-footer">
        {if $ezp_edit_mode|not}{include uri="design:parts/page_tools.tpl"}{/if}
        {include uri="design:page_copyright.tpl"}
    </footer>

    {* Scarf usage pixel (owner 2026-12-16), only with the visitor's consent to statistics: the image sits inert
       in a <template> (its content is never requested); javascript/exp-statistics-consent.js copies it into the
       page once, when the cookie banner's "Statistics (Google Analytics, Scarf)" is accepted. No cookie of our
       own. Scarf Systems, Inc. receives the IP address, user agent and referrer (see /about/privacy). *}
    <template id="exp-scarf-pixel"><img referrerpolicy="no-referrer-when-downgrade" src="https://static.scarf.sh/a.png?x-pxid=869297bb-1dda-405a-a9e2-5536a4422dde" alt="" /></template>

</div>

{* the design's script, at the end of the page so it never holds up the first paint *}
{ezscript_load( ezini( 'JavaScriptSettings', 'Ezpedia2027JavaScriptList', 'design.ini' ) )}

<!--DEBUG_REPORT-->

{* Google Analytics (owner 2026-12-16): only with the visitor's consent. Google's tag and its configuration sit
   inert in a <template>; javascript/exp-statistics-consent.js starts them once the cookie banner's "Statistics
   (Google Analytics, Scarf)" is accepted (now or by the stored choice). Before a choice, after "Reject all" or
   a withdrawal nothing is loaded from Google. *}
<template id="exp-deferred-gtag"><script async src="https://www.googletagmanager.com/gtag/js?id=G-V57ZKYER4K"></script><script>{literal}window.dataLayer = window.dataLayer || []; function gtag(){dataLayer.push(arguments);} gtag('js', new Date()); gtag('config', 'G-V57ZKYER4K');{/literal}</script></template>
{include uri="design:ezpedia/cookie_consent.tpl"}
</body>
</html>
