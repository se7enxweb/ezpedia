<? /* #?ini charset="utf-8"?

[SiteSettings]
SiteName=eZpedia
SiteURL=ezpedia.se7enx.com
DefaultAccess=en
IndexPage=/content/view/full/4408/
DefaultPage=/content/view/full/4408/
GMapsKey=AIzaSyChjIvXVPn1hQsZwn9jan5lKt48gKRJ1VE
# GMapsKey=ABQIAAAASzslm7ke5mEpnOBuG2xyTBTTPGHZyNg7e8eN4lTUG_F-YPCQ6xQTBDeFhULHsLHcGUfLCFsLHg7Nsw
MetaDataArray[author]=eZpedia contributors and the Exponential community
MetaDataArray[copyright]=eZpedia contributors, GNU Free Documentation License; hosted by 7x
MetaDataArray[description]=eZpedia, the community wiki of Exponential: documentation, tutorials, snippets and solutions for the Exponential CMS (Exponential 6.x), written by its community since the eZ Publish days.
MetaDataArray[keywords]=Exponential, Exponential CMS, Exponential 6, eZpedia, community wiki, wiki, documentation, docs, tutorials, howto, help, encyclopedia, cheatsheet, reference, snippets, solutions, source code, examples, templates, template operators, extensions, settings, INI settings, kernel, cache, installation, upgrade, administration, editor, designer, developer, PHP, open source, free software, GPL, GFDL, CMS, content management, web development, FAQ, tips, performance, community, eZ Publish history, 7x
LoginPage=embedded
SiteList[]=en
SiteList[]=fr
SiteList[]=de
SiteList[]=es
SiteList[]=pl
SiteList[]=nl
SiteList[]=pt
SiteList[]=cn

[RoleSettings]
PolicyOmitList[]=rss/feed
PolicyOmitList[]=rss/updated
# the eZpedia Book's PDF, open to everybody (2026-12-14); the admin view ezpedia/books keeps its policy
PolicyOmitList[]=ezpedia/book
# /opml, every feed as OPML (2026-12-13)
PolicyOmitList[]=rss/opml
# the tag cloud and the tag pages (2026-12-13)
PolicyOmitList[]=tags
PolicyOmitList[]=user/forgetpassword
#PolicyOmitList[]=user/activate
PolicyOmitList[]=user
# PolicyOmitList[]=content
# PolicyOmitList[]=content/bookmark

[SiteAccessRules]
Rules[]=access;enable
Rules[]=moduleall

[URLTranslator]
TransformationGroup=urlalias_compat

[SearchSettings]
DelayedIndexing=enabled

[InformationCollectionSettings]
EmailReceiver=support@se7enx.com
# EmailReceiver=

[MailSettings]
ContentType=text/html
AdminEmail=support@se7enx.com
## EmailSender=nobody@ezpedia.org
## EmailSender=
EmailSender=notifications@se7enx.com

[UserSettings]
# RegistrationEmail=nobody@ezpedia.org
# RegistrationEmail=info@ezpedia.org
RegistrationEmail=notifications@se7enx.com
LoginHandler[]=standard

[SiteAccessSettings]
CheckValidity=false
AvailableSiteAccessList[]=en
AvailableSiteAccessList[]=fr
AvailableSiteAccessList[]=de
AvailableSiteAccessList[]=es
AvailableSiteAccessList[]=nl
AvailableSiteAccessList[]=pl
AvailableSiteAccessList[]=pt
AvailableSiteAccessList[]=wiki_admin
AvailableSiteAccessList[]=cn
# Language siteaccesses added 2026-12-13 (owner): Swahili first, then the most used languages not yet present.
AvailableSiteAccessList[]=sw
AvailableSiteAccessList[]=hi
AvailableSiteAccessList[]=ar
AvailableSiteAccessList[]=bn
AvailableSiteAccessList[]=ru
AvailableSiteAccessList[]=ur
AvailableSiteAccessList[]=id
AvailableSiteAccessList[]=ja
AvailableSiteAccessList[]=tr
AvailableSiteAccessList[]=ko
AvailableSiteAccessList[]=vi
AvailableSiteAccessList[]=it
AvailableSiteAccessList[]=fa
# 23 more languages (phase 3, 2026-12-13, owner: speakers + web/dev use)
AvailableSiteAccessList[]=mr
AvailableSiteAccessList[]=te
AvailableSiteAccessList[]=ta
AvailableSiteAccessList[]=yue
AvailableSiteAccessList[]=fil
AvailableSiteAccessList[]=th
AvailableSiteAccessList[]=pa
AvailableSiteAccessList[]=gu
AvailableSiteAccessList[]=kn
AvailableSiteAccessList[]=ml
AvailableSiteAccessList[]=ha
AvailableSiteAccessList[]=uk
AvailableSiteAccessList[]=ro
AvailableSiteAccessList[]=el
AvailableSiteAccessList[]=cs
AvailableSiteAccessList[]=hu
AvailableSiteAccessList[]=sv
AvailableSiteAccessList[]=he
AvailableSiteAccessList[]=da
AvailableSiteAccessList[]=fi
AvailableSiteAccessList[]=no
AvailableSiteAccessList[]=ms
AvailableSiteAccessList[]=my
AvailableSiteAccessList[]=tw
# ezpedia2027: the /preview siteaccess was retired at the launch (2026-12-13); /preview/... answers 301 (ezpediaDesignSwitch)
MatchOrder=uri
HostMatchMapItems[]
RelatedSiteAccessList[]=en
RelatedSiteAccessList[]=fr
RelatedSiteAccessList[]=de
RelatedSiteAccessList[]=es
RelatedSiteAccessList[]=pl
RelatedSiteAccessList[]=nl
RelatedSiteAccessList[]=pt
RelatedSiteAccessList[]=wiki_admin
RelatedSiteAccessList[]=cn
RelatedSiteAccessList[]=sw
RelatedSiteAccessList[]=hi
RelatedSiteAccessList[]=ar
RelatedSiteAccessList[]=bn
RelatedSiteAccessList[]=ru
RelatedSiteAccessList[]=ur
RelatedSiteAccessList[]=id
RelatedSiteAccessList[]=ja
RelatedSiteAccessList[]=tr
RelatedSiteAccessList[]=ko
RelatedSiteAccessList[]=vi
RelatedSiteAccessList[]=it
RelatedSiteAccessList[]=fa
RelatedSiteAccessList[]=mr
RelatedSiteAccessList[]=te
RelatedSiteAccessList[]=ta
RelatedSiteAccessList[]=yue
RelatedSiteAccessList[]=fil
RelatedSiteAccessList[]=th
RelatedSiteAccessList[]=pa
RelatedSiteAccessList[]=gu
RelatedSiteAccessList[]=kn
RelatedSiteAccessList[]=ml
RelatedSiteAccessList[]=ha
RelatedSiteAccessList[]=uk
RelatedSiteAccessList[]=ro
RelatedSiteAccessList[]=el
RelatedSiteAccessList[]=cs
RelatedSiteAccessList[]=hu
RelatedSiteAccessList[]=sv
RelatedSiteAccessList[]=he
RelatedSiteAccessList[]=da
RelatedSiteAccessList[]=fi
RelatedSiteAccessList[]=no
RelatedSiteAccessList[]=ms
RelatedSiteAccessList[]=my
RelatedSiteAccessList[]=tw
AnonymousAccessList[]=user/activate

[RegionalSettings]
TranslationExtensions[]=ezpedia
# No Locale here: extension settings outrank siteaccess settings, so every siteaccess sets its own Locale
# (en, wiki_admin and the older language sites eng-US; sw, hi, ar ... their own; 2026-12-13).

[Session]
SessionNameHandler=custom
RememberMeTimeout=259200

[ContentSettings]
StaticCache=disabled
# StaticCache=enabled
ViewCaching=disabled

[DebugSettings]
QuickSettingsList[]=DebugSettings;DebugOutput;site.ini;Debug output
QuickSettingsList[]=DebugSettings;DebugRedirection;site.ini;Debug redirection
QuickSettingsList[]=TemplateSettings;Debug;site.ini;Template debug
QuickSettingsList[]=TemplateSettings;ShowXHTMLCode;site.ini;Inline template debug
QuickSettingsList[]=TemplateSettings;ShowUsedTemplates;site.ini;List of used templates
QuickSettingsList[]=DatabaseSettings;SQLOutput;site.ini;SQL debug output
QuickSettingsList[]=TemplateSettings;TemplateCompile;site.ini;Templace compile
QuickSettingsList[]=TemplateSettings;TemplateCache;site.ini;Templace cache
QuickSettingsList[]=ContentSettings;ViewCaching;site.ini;View cache
QuickSettingsList[]

DebugOutput=enabled
DebugByIP=disabled
DebugIPList[]
DebugByUser=disabled
DebugUserIDList[]=14
DebugUserIDList[]=134
DebugRedirection=disabled
SQLDebug=disabled


[TemplateSettings]
# the template operator tag_slug (autoloads/eztemplateautoload.php, 2026-12-13)
ExtensionAutoloadPath[]=ezpedia
Debug=disabled
ShowXHTMLCode=disabled
ShowUsedTemplates=enabled
TemplateCompile=enabled
TemplateCache=enabled
# Major setting notice
DevelopmentMode=disabled

[Event]
# 2026-12-14 owner: the kernel's /user/logout (every Logout link here) goes to exp_sso's /expsso/logout, so signing out
# here signs out everywhere (share and every member site), on the public member hosts only
Listeners[]=request/input@ezpediaLogoutEverywhere::requestInput

*/ ?>
