{* The cookie banner of eZpedia, both designs (owner 2026-12-16): doc.exponential.earth's banner (exp_doc
   exp_doc/cookie_consent.tpl, javascript/exp-cookie-consent.js and stylesheets/exp-cookie-consent.css, copied into
   extension/ezpedia/design/standard) with two categories: strictly necessary cookies, and "analytics", "Statistics (Google Analytics,
   Scarf)", off until the visitor accepts it. javascript/exp-statistics-consent.js registers that category and starts
   Google's tag and the Scarf pixel (both kept inert in <template> elements in each pagelayout) only with consent.
   The choice is the cookie ng-cc-consent (6 months); [SiteInfo] CookieConsentVersion of menu.ini asks every visitor
   again when raised. The banner links the privacy page (/about/privacy); "Cookie settings" in the footer
   (#cookie-settings) opens it again. Static markup: cached pages keep working. *}
{def $cc_version = cond( ezini_hasvariable( 'SiteInfo', 'CookieConsentVersion', 'menu.ini' ),
                         ezini( 'SiteInfo', 'CookieConsentVersion', 'menu.ini' ), '1' )
     $cc_policy_link = concat( '<a href="', '/about/privacy'|ezurl( 'no' ), '">', 'Privacy'|i18n( 'design/ezpedia2027' ), '</a>' )}
{ezcss_load( array( 'exp-cookie-consent.css' ) )}
<script type="application/json" id="exp-cc-config">{json_encode( hash( 'version', $cc_version ) )}</script>
<section id="exp-cc" class="exp-cc" role="dialog" aria-modal="false" tabindex="-1"
         aria-labelledby="exp-cc-title" aria-describedby="exp-cc-text" hidden>
    <div class="exp-cc-inner">
        <div class="exp-cc-head">
            <h2 id="exp-cc-title" class="exp-cc-title">{'Cookies on this website'|i18n( 'design/ezpedia2027' )}</h2>
            <button type="button" class="exp-cc-close" data-exp-cc-action="close"
                    aria-label="{'Close without changes'|i18n( 'design/ezpedia2027' )}">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
        <div class="exp-cc-body">
            <p id="exp-cc-text" class="exp-cc-text">{'This website stores what it needs to work, such as a session cookie when you sign in and the classic design if you choose it. Only if you agree, it also uses Google Analytics to count visits and loads the Scarf usage pixel; until then nothing is loaded from Google or Scarf. Your choice is kept in a cookie for 6 months, and you can change it at any time under "Cookie settings" at the foot of every page. Details are on the page %policy_link.'|i18n( 'design/ezpedia2027', '', hash( '%policy_link', $cc_policy_link ) )}</p>
            <div class="exp-cc-actions">
                <button type="button" class="btn btn-primary exp-cc-btn" data-exp-cc-action="reject">{'Reject all'|i18n( 'design/ezpedia2027' )}</button>
                <button type="button" class="btn btn-primary exp-cc-btn" data-exp-cc-action="accept">{'Accept all'|i18n( 'design/ezpedia2027' )}</button>
                <button type="button" class="btn btn-outline-primary exp-cc-btn exp-cc-btn-settings" data-exp-cc-action="settings"
                        aria-expanded="false" aria-controls="exp-cc-panel">{'Settings'|i18n( 'design/ezpedia2027' )}</button>
            </div>
        </div>
        <div id="exp-cc-panel" class="exp-cc-panel" hidden>
            <ul class="exp-cc-categories">
                <li class="exp-cc-category">
                    <div class="exp-cc-category-head">
                        <input type="checkbox" id="exp-cc-cat-necessary" checked disabled aria-describedby="exp-cc-cat-necessary-text">
                        <label for="exp-cc-cat-necessary">{'Strictly necessary'|i18n( 'design/ezpedia2027' )}</label>
                        <span class="exp-cc-always">{'Always on'|i18n( 'design/ezpedia2027' )}</span>
                    </div>
                    <p id="exp-cc-cat-necessary-text">{'The session cookie for signing in and for forms, the cookie that keeps the classic design when you choose it, and the cookie that keeps this choice. They stay on because the website needs them; you can delete them in your browser settings at any time.'|i18n( 'design/ezpedia2027' )}</p>
                </li>
                <li class="exp-cc-category" data-exp-cc-category="analytics" hidden>
                    <div class="exp-cc-category-head">
                        <input type="checkbox" id="exp-cc-cat-analytics" aria-describedby="exp-cc-cat-analytics-text">
                        <label for="exp-cc-cat-analytics">{'Statistics (Google Analytics, Scarf)'|i18n( 'design/ezpedia2027' )}</label>
                    </div>
                    <p id="exp-cc-cat-analytics-text">{'Google Analytics counts visits and shows us which pages are read: the pages you open, the page you came from, your browser, device and screen size, and your approximate location derived from your IP address. Google processes the data for us and may transfer it to the USA. It sets the cookies _ga and _ga_* for up to 2 years.'|i18n( 'design/ezpedia2027' )}</p>
                    <p>{'Scarf (Scarf Systems, Inc., USA) receives one image request per page with your IP address, browser user agent and the page you came from, and gives us aggregate statistics about the use of Exponential and eZpedia and the companies that use them. It sets no cookie. Both are off until you turn them on; when you turn them off again, neither is loaded and the Google cookies are deleted.'|i18n( 'design/ezpedia2027' )}</p>
                </li>
            </ul>
            <div class="exp-cc-panel-actions">
                <button type="button" class="btn btn-primary exp-cc-btn" data-exp-cc-action="save" hidden>{'Save my choice'|i18n( 'design/ezpedia2027' )}</button>
            </div>
        </div>
    </div>
</section>
{ezscript_load( array( 'exp-cookie-consent.js', 'exp-statistics-consent.js' ) )}
{undef $cc_version $cc_policy_link}
