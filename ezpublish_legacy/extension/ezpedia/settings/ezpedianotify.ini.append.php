<?php /* #?ini charset="utf-8"?

# eZpedia notifications (2026-12-13), ezpedia2027 design: the bell in the header lists them, and one at a time is
# shown as a popup after the page has loaded. Read by ezpediaNotify (classes/ezpedianotify.php) and answered by the
# ezjscore server function ezpedianotify::list (/ezjscore/call/ezpedianotify::list?ContentType=json).
# No personal data: names of pages, namespaces and feeds only, never a member's name.

[NotifySettings]
# seconds the computed list is kept (per siteaccess and role set)
CacheTTL=300
# the rules ("formulas") that make notifications, in this order; leave one out to switch it off
Rules[]
Rules[]=announcements
Rules[]=tips
Rules[]=new_articles
Rules[]=updated_articles
Rules[]=discussions
Rules[]=ecosystem
Rules[]=milestones
# at most this many items in the list
MaxItems=20
# popups: at most one per page view, at most this many per day, never on edit pages
MaxPopupsPerDay=3
# seconds after the load before a popup may appear
PopupDelay=2
# only these kinds appear as popups; the rest are in the bell's list only
PopupKinds[]
PopupKinds[]=announcement
PopupKinds[]=milestone
PopupKinds[]=article
PopupKinds[]=discussion
PopupKinds[]=ecosystem
PopupKinds[]=tip

[RuleSettings]
# new articles: published within NewArticleDays, at most NewArticleLimit
NewArticleDays=7
NewArticleLimit=3
NewArticleClasses[]=wiki_article
# updated articles: changed within UpdatedDays (new ones are not repeated), at most UpdatedLimit
UpdatedDays=3
UpdatedLimit=3
UpdatedExcludeClasses[]=forum_topic
UpdatedExcludeClasses[]=forum_reply
UpdatedExcludeClasses[]=forum
UpdatedExcludeClasses[]=user
# new forum discussions: topics started within DiscussionDays
DiscussionDays=14
DiscussionLimit=3
DiscussionClasses[]=forum_topic
# ecosystem posts (the file the ecosystem timer writes) within EcosystemDays
EcosystemDays=14
EcosystemLimit=3
# milestones: a namespace, or the whole wiki, passed one of these numbers of articles within MilestoneDays
NamespaceMilestones=25;50;100;150;200;250;300;400;500;750;1000
TotalMilestones=250;500;750;1000;1250;1500;1750;2000;2500;3000;4000;5000
MilestoneDays=30
MilestoneArticleClass=wiki_article
MilestoneNamespaceClass=wiki_namespace
# educational tips: TipsShown of TipList, rotating every TipRotateDays
TipRotateDays=7
TipsShown=1

# Site announcements: Title, Text, Url (a path in the site or a full address), LinkText, Date (YYYY-MM-DD),
# Priority (0-100, higher first), Expiry (YYYY-MM-DD, optional). The id is the block name after "Announcement_".
[AnnouncementSettings]
AnnouncementList[]
AnnouncementList[]=fresh-look-2027

[Announcement_fresh-look-2027]
Title=eZpedia 2027
Text=eZpedia has a fresh look as the community wiki of Exponential.
Url=/about/the_story_of_ezpedia
LinkText=Read the story
Date=2026-12-13
Priority=90

# Educational tips, one shown at a time and rotated (TipRotateDays). Same keys as an announcement.
[TipSettings]
TipList[]
TipList[]=keyboard-shortcuts
TipList[]=opml-feeds
TipList[]=outline-print
TipList[]=telegram-help
TipList[]=ask-in-forum
TipList[]=notifications-bell

[Tip_keyboard-shortcuts]
Title=Tip: keyboard shortcuts
Text=Press ? for the list of shortcuts: / searches, t switches the theme, n opens notifications, g then u shows recent updates.
Url=/help/keyboard_shortcuts_in_ezpedia_gui_ui
LinkText=See all shortcuts

[Tip_opml-feeds]
Title=Tip: every feed in one OPML file
Text=Follow eZpedia in your feed reader: one OPML file lists every RSS and Atom feed of the wiki.
Url=/opml
LinkText=Get the OPML file

[Tip_outline-print]
Title=Tip: outline and print views
Text=At the foot of every page, Outline shows the page as a clean outline and Print gives a printer-friendly copy.
Url=/layout/set/outline
LinkText=See the outline of the main page

[Tip_telegram-help]
Title=Tip: real-time help on Telegram
Text=Questions about Exponential? The community answers in real time on Telegram.
Url=https://t.me/exponentialcms
LinkText=Join the chat

[Tip_ask-in-forum]
Title=Tip: ask in the forum
Text=Stuck on something? Start a discussion in the eZpedia forum, describe what you tried and what you expected.
Url=/discussion
LinkText=Open the forum

[Tip_notifications-bell]
Title=Tip: the notification bell
Text=The bell at the top lists new articles, discussions, ecosystem posts and tips. Mark them read in one click.
Url=/updated
LinkText=Recent updates

*/ ?>
