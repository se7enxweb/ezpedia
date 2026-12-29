<?php /*

[MainAddress]
# The host search engines are told to list (owner 2026-12-29): the canonical and alternate links of every page
# (parts/canonical.tpl) and the addresses in sitemap.xml (cronjob part ezpediasitemap). The wiki answers in full on its
# other names too; nothing redirects, and the links, sign-in and mails do not read this. Empty: site.ini SiteURL.
Host=ezpedia.exponential.earth

[RegionalSettings]
# eng-US is the language of the en siteaccess (2026-12-13); British English was retired the same day.
DefaultLanguage=eng-US
SiteURLList[eng-US]=https://ezpedia.se7enx.com/en/
SiteURLList[dut-NL]=https://ezpedia.se7enx.com/nl/
SiteURLList[fre-FR]=https://ezpedia.se7enx.com/fr/
SiteURLList[esl-ES]=https://ezpedia.se7enx.com/es/
SiteURLList[ger-DE]=https://ezpedia.se7enx.com/de/
SiteURLList[por-PT]=https://ezpedia.se7enx.com/pt/
SiteURLList[pol-PL]=https://ezpedia.se7enx.com/pl/
SiteURLList[chi-CN]=https://ezpedia.se7enx.com/cn/
SiteURLList[chi-TW]=https://ezpedia.se7enx.com/tw/
SiteURLList[swa-TZ]=https://ezpedia.se7enx.com/sw/
SiteURLList[hin-IN]=https://ezpedia.se7enx.com/hi/
SiteURLList[ara-SA]=https://ezpedia.se7enx.com/ar/
SiteURLList[ben-BD]=https://ezpedia.se7enx.com/bn/
SiteURLList[rus-RU]=https://ezpedia.se7enx.com/ru/
SiteURLList[urd-PK]=https://ezpedia.se7enx.com/ur/
SiteURLList[ind-ID]=https://ezpedia.se7enx.com/id/
SiteURLList[jpn-JP]=https://ezpedia.se7enx.com/ja/
SiteURLList[tur-TR]=https://ezpedia.se7enx.com/tr/
SiteURLList[kor-KR]=https://ezpedia.se7enx.com/ko/
SiteURLList[vie-VN]=https://ezpedia.se7enx.com/vi/
SiteURLList[ita-IT]=https://ezpedia.se7enx.com/it/
SiteURLList[fas-IR]=https://ezpedia.se7enx.com/fa/
SiteURLList[mar-IN]=https://ezpedia.se7enx.com/mr/
SiteURLList[tel-IN]=https://ezpedia.se7enx.com/te/
SiteURLList[tam-IN]=https://ezpedia.se7enx.com/ta/
SiteURLList[chi-HK]=https://ezpedia.se7enx.com/yue/
SiteURLList[fil-PH]=https://ezpedia.se7enx.com/fil/
SiteURLList[tha-TH]=https://ezpedia.se7enx.com/th/
SiteURLList[pan-IN]=https://ezpedia.se7enx.com/pa/
SiteURLList[guj-IN]=https://ezpedia.se7enx.com/gu/
SiteURLList[kan-IN]=https://ezpedia.se7enx.com/kn/
SiteURLList[mal-IN]=https://ezpedia.se7enx.com/ml/
SiteURLList[hau-NG]=https://ezpedia.se7enx.com/ha/
SiteURLList[ukr-UA]=https://ezpedia.se7enx.com/uk/
SiteURLList[ron-RO]=https://ezpedia.se7enx.com/ro/
SiteURLList[ell-GR]=https://ezpedia.se7enx.com/el/
SiteURLList[cze-CZ]=https://ezpedia.se7enx.com/cs/
SiteURLList[hun-HU]=https://ezpedia.se7enx.com/hu/
SiteURLList[swe-SE]=https://ezpedia.se7enx.com/sv/
SiteURLList[heb-IL]=https://ezpedia.se7enx.com/he/
SiteURLList[dan-DK]=https://ezpedia.se7enx.com/da/
SiteURLList[fin-FI]=https://ezpedia.se7enx.com/fi/
SiteURLList[nor-NO]=https://ezpedia.se7enx.com/no/
SiteURLList[msa-MY]=https://ezpedia.se7enx.com/ms/
SiteURLList[mya-MM]=https://ezpedia.se7enx.com/my/
# The sidebar language box (menubox/translations.tpl) lists these site languages in this order, each with its
# flag and native name, linking to the same page on that language siteaccess (2026-12-13).
LanguageMenu[]
LanguageMenu[]=eng-US
LanguageMenu[]=ger-DE
LanguageMenu[]=fre-FR
LanguageMenu[]=esl-ES
LanguageMenu[]=dut-NL
LanguageMenu[]=pol-PL
LanguageMenu[]=por-PT
LanguageMenu[]=chi-CN
LanguageMenu[]=chi-TW
LanguageMenu[]=swa-TZ
LanguageMenu[]=hin-IN
LanguageMenu[]=ara-SA
LanguageMenu[]=ben-BD
LanguageMenu[]=rus-RU
LanguageMenu[]=urd-PK
LanguageMenu[]=ind-ID
LanguageMenu[]=jpn-JP
LanguageMenu[]=tur-TR
LanguageMenu[]=kor-KR
LanguageMenu[]=vie-VN
LanguageMenu[]=ita-IT
LanguageMenu[]=fas-IR
LanguageMenu[]=mar-IN
LanguageMenu[]=tel-IN
LanguageMenu[]=tam-IN
LanguageMenu[]=chi-HK
LanguageMenu[]=fil-PH
LanguageMenu[]=tha-TH
LanguageMenu[]=pan-IN
LanguageMenu[]=guj-IN
LanguageMenu[]=kan-IN
LanguageMenu[]=mal-IN
LanguageMenu[]=hau-NG
LanguageMenu[]=ukr-UA
LanguageMenu[]=ron-RO
LanguageMenu[]=ell-GR
LanguageMenu[]=cze-CZ
LanguageMenu[]=hun-HU
LanguageMenu[]=swe-SE
LanguageMenu[]=heb-IL
LanguageMenu[]=dan-DK
LanguageMenu[]=fin-FI
LanguageMenu[]=nor-NO
LanguageMenu[]=msa-MY
LanguageMenu[]=mya-MM
# Flags the kernel set (share/icons/flags, flag_icon) lacks: design images of extension/ezpedia (design ezpedia).
LanguageMenuFlag[swa-TZ]=flags/swa-TZ.gif
LanguageMenuFlag[hin-IN]=flags/hin-IN.gif
LanguageMenuFlag[ara-SA]=flags/ara-SA.gif
LanguageMenuFlag[ben-BD]=flags/ben-BD.gif
LanguageMenuFlag[urd-PK]=flags/urd-PK.gif
LanguageMenuFlag[ind-ID]=flags/ind-ID.gif
LanguageMenuFlag[vie-VN]=flags/vie-VN.gif
LanguageMenuFlag[fas-IR]=flags/fas-IR.gif
LanguageMenuFlag[mar-IN]=flags/mar-IN.gif
LanguageMenuFlag[tel-IN]=flags/tel-IN.gif
LanguageMenuFlag[tam-IN]=flags/tam-IN.gif
LanguageMenuFlag[chi-HK]=flags/chi-HK.gif
LanguageMenuFlag[fil-PH]=flags/fil-PH.gif
LanguageMenuFlag[tha-TH]=flags/tha-TH.gif
LanguageMenuFlag[pan-IN]=flags/pan-IN.gif
LanguageMenuFlag[guj-IN]=flags/guj-IN.gif
LanguageMenuFlag[kan-IN]=flags/kan-IN.gif
LanguageMenuFlag[mal-IN]=flags/mal-IN.gif
LanguageMenuFlag[hau-NG]=flags/hau-NG.gif
LanguageMenuFlag[ron-RO]=flags/ron-RO.gif
LanguageMenuFlag[ell-GR]=flags/ell-GR.gif
LanguageMenuFlag[msa-MY]=flags/msa-MY.gif
LanguageMenuFlag[mya-MM]=flags/mya-MM.gif


[NamespaceSettings]
DefaultNamespaceNodeID=59
# Namespace list pages (ezpedia2027 full/wiki_namespace.tpl, owner 2026-12-14): the page sizes offered in the list
# controls, as view parameter (limit)/<n>, and (limit)/0 for "All" (numeric: the request shield refuses words there). "All" lists every article of the namespace in one page; the
# list is a slice of the cached whole list, so it costs no query. AllMax is only a safety ceiling and is far above the
# largest namespace (330 articles in /exp on 2026-12-14); raise it if a namespace ever comes near it.
ListLimits[]
ListLimits[]=25
ListLimits[]=50
ListLimits[]=100
ListLimits[]=250
ListLimits[]=500
AllMax=10000


# The main page's "Ecosystem" block (custom tag <ecosystemfeeds>, 2026-12-13): the newest posts of each source, read
# from var/<site>/ezpedia/ecosystem-feeds.json that the cronjob part "ecosystemfeeds" writes every 20 minutes
# (systemd timer ezpedia-se7enx-com-ecosystem-feeds on each node). The page itself never fetches a feed.
# The Sync (kracker.org): linked from eZpedia on every host by the owner's decision (2026-12-13), for this block only.
[EcosystemFeedSettings]
Sources[]
Sources[]=exponential-news
Sources[]=exponential-blog
Sources[]=share-blogs
Sources[]=sevenx-blog
Sources[]=sevenx-news
Sources[]=the-sync

[EcosystemFeed_exponential-news]
Name=Exponential news
Initial=E
Home=https://exponential.earth/news
Feed=https://exponential.earth/rss/feed/news
FeedType=rss

[EcosystemFeed_exponential-blog]
Name=The Exponential Blog
Initial=B
Home=https://graham.se7enx.com/the-exponential-blog
Feed=https://graham.se7enx.com/rss/feed/blog
FeedType=atom

[EcosystemFeed_share-blogs]
Name=share.exponential.earth blogs
Initial=S
Home=https://share.exponential.earth/blogs
Feed=https://share.exponential.earth/rss/feed/blogs
FeedType=rss
LinkRewrite[http://share.se7enx.com/]=https://share.exponential.earth/
LinkRewrite[https://share.se7enx.com/]=https://share.exponential.earth/

[EcosystemFeed_sevenx-blog]
Name=7x Blog
Initial=7
Home=https://blog.se7enx.com/
Feed=https://blog.se7enx.com/rss/feed/blog
FeedType=rss

[EcosystemFeed_sevenx-news]
Name=7x news
Initial=7
Home=https://se7enx.com/news
Feed=https://se7enx.com/rss/feed/news
FeedType=rss

[EcosystemFeed_the-sync]
Name=The Sync
Initial=S
Home=https://blog.kracker.org/
Feed=https://blog.kracker.org/rss/feed/blog
FeedType=atom

[SsoSettings]
# The silent sign-in check of exp_sso for visitors who are not signed in (pagelayout.tpl of ezpedia2027): in a hidden
# frame once per 10 minutes after the page has loaded, so the page never leaves before its first paint (2026-12-14).
# Replaces exp_sso.ini [MemberSettings] AutoCheck (now disabled), which redirected the page itself.
FrameCheck=enabled

*/ ?>