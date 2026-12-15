<? /* #?ini charset="utf-8"?

[ExtensionSettings]
DesignExtensions[]=ezpedia

[StylesheetSettings]
SiteCSS=extension/ezpedia/design/wiki/stylesheets/wiki_t1/site-colors.css
ClassesCSS=extension/ezpedia/design/wiki/stylesheets/wiki_t1/classes-colors.css
# ezpedia2027 design (2026-12-13): its one stylesheet, loaded by its pagelayout through ezcss_load
Ezpedia2027CSSFileList[]=ezpedia2027.css
# the tag cloud, tag pages, article tags and trending tags box (2026-12-13), in both designs
Ezpedia2027CSSFileList[]=ezpedia-tags.css
CSSFileList[]=ezpedia-tags.css
# Classic: the colored namespace icons (2026-12-13); 2027 has them in ezpedia2027.css
CSSFileList[]=ezpedia-namespace-icons-classic.css
# the footer's page tools, Print, OPML, Outline, All feeds (2026-12-13): one stylesheet per design
Ezpedia2027CSSFileList[]=ezpedia2027-pagetools.css
CSSFileList[]=ezpedia-pagetools-classic.css
# the member directory (/users) and member profiles (2026-12-13): 2027 only, Classic keeps its own pages
Ezpedia2027CSSFileList[]=ezpedia-users.css
# the main page's "Ecosystem" block, newest posts of the ecosystem's news and blogs (2026-12-13): one per design
Ezpedia2027CSSFileList[]=ezpedia2027-ecosystem.css
CSSFileList[]=ezpedia-ecosystem-classic.css
# notifications (2026-12-13): the bell, its panel and the popups; 2027 only
Ezpedia2027CSSFileList[]=ezpedia2027-notify.css
# the "Updated" namespace (/updated) as cards (2026-12-13): 2027 only, Classic keeps its list
Ezpedia2027CSSFileList[]=ezpedia2027-updated.css
# the forums (2026-12-13): forum pages, threads, posts, posting buttons and compose forms; 2027 only
Ezpedia2027CSSFileList[]=ezpedia2027-forum.css
# the translation tabs under "Last updated" (2026-12-13): flags, native names, language family colors; 2027 only
Ezpedia2027CSSFileList[]=ezpedia2027-trtabs.css
# the language flags as data URIs (2026-12-13): no image request per flag (tabs and language menu)
Ezpedia2027CSSFileList[]=ezpedia2027-flags.css
# right-to-left pages (ar, ur, fa; 2026-12-13): [dir="rtl"] rules only
Ezpedia2027CSSFileList[]=ezpedia2027-rtl.css
CSSFileList[]=ezpedia-rtl-classic.css
# font hints per language (CJK glyph forms, Hebrew; 2026-12-13): both designs
Ezpedia2027CSSFileList[]=ezpedia-lang-fonts.css
# Share (exp_share, 2026-12-14): the button's few rules and eZpedia's tokens for the pop-up; the pop-up's own
# stylesheet is fetched on demand by exp_share_loader.js, never with the page
Ezpedia2027CSSFileList[]=exp_share_button.css
Ezpedia2027CSSFileList[]=ezpedia2027-share.css
CSSFileList[]=ezpedia-lang-fonts.css

[JavaScriptSettings]
JavaScriptList[]=tools/ezjsselection.js
JavaScriptList[]=jquery/jquery-1.4.3.min.js
# ezpedia2027 design: its one small script (theme, menu, banner, search key, table of contents, copy buttons)
Ezpedia2027JavaScriptList[]=ezpedia2027.js
# the tabs of the main page's "Recent activity" card (2026-12-13), vanilla, no library
Ezpedia2027JavaScriptList[]=ezpedia2027-tabs.js
# the member directory's search (2026-12-13): sends the name as a view parameter, never GET
Ezpedia2027JavaScriptList[]=ezpedia2027-users.js
# keyboard shortcuts (2026-12-13), documented at /help/keyboard_shortcuts_in_ezpedia_gui_ui
Ezpedia2027JavaScriptList[]=ezpedia2027-keys.js
# notifications (2026-12-13): the bell's list and the popups from ezpedianotify::list, loaded when the page is idle
Ezpedia2027JavaScriptList[]=ezpedia2027-notify.js
# the "Updated" page (2026-12-13): relative dates, the namespace filter of the page, cards/list density; idle elsewhere
Ezpedia2027JavaScriptList[]=ezpedia2027-updated.js
# Share (exp_share, 2026-12-14): the ~1 KB loader; the pop-up's module, icons and QR encoder load on demand
Ezpedia2027JavaScriptList[]=exp_share_loader.js
# signed-in pages from the shared cache (2026-12-14): fills the visitor's own parts from ezpediame::state
Ezpedia2027JavaScriptList[]=ezpedia2027-me.js

*/ ?>