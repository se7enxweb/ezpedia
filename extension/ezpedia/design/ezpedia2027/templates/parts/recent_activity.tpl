{* ezpedia2027: the "Recent activity" card of the main page (owner 2026-12-13): one block, three tabs:
   "All activity" (selected; the three others merged, owner 2026-12-13), "Recently updated articles",
   "Recent development activity", "Recent discussions".
   - Without script both panels show, stacked, each under its own heading, articles first.
   - With script (html.js, ezpedia2027-tabs.js) the headings become a tab list (role tablist/tab/tabpanel, arrow keys,
     Home/End); the last tab chosen is remembered (localStorage ezpedia-recent-tab). The stylesheet already shows the
     right panel before the script runs (html.js, html.ezp-recent-tab-discussions), so nothing moves.
   Data: the same cached fetch( 'ezpedia', 'recent' ) lists as before (ezpediaRecentList) and the same fetchxml() of the
   Git commit feed that the <recentgit> tag read (its feedurl is the main page's; the tag now leaves only a marker).
   Markup pieces: parts/recent_tabs.tpl (tab list), parts/recent_panel.tpl (one panel), parts/recent_row.tpl (one row). *}
{def $articles=fetch( 'ezpedia', 'recent', hash( 'sort', 'modified',
                                                'offset', first_set( $view_parameters.offset, 0 ),
                                                'limit', 20,
                                                'class_filter', array( 'forum_topic', 'forum_reply' ),
                                                'class_filter_type', 'exclude' ) )
     $discussions=fetch( 'ezpedia', 'recent', hash( 'sort', 'modified',
                                                   'offset', first_set( $view_parameters.offset, 0 ),
                                                   'limit', 5,
                                                   'class_filter', array( 'forum_reply', 'forum_topic' ),
                                                   'class_filter_type', 'include' ) )
     $git_feed='https://github.com/se7enxweb/exponential/commits/main.atom'
     $git=fetchxml( $git_feed, true(), false() )
     $all=array()
     $panels=array()}
{* "All activity" (owner 2026-12-13): the first tab, the rows of the three others merged newest first in PHP
   (fetch( 'ezpedia', 'activity_merge' ), no query), 15 rows, each with its kind chip *}
{set $all=fetch( 'ezpedia', 'activity_merge', hash( 'articles', $articles.items, 'git', cond( $git, $git, array() ),
                                                   'discussions', $discussions.items, 'limit', 15 ) )}
{set $panels=array( hash( 'key', 'all',
                          'title', 'All activity'|i18n( 'design/ezpedia2027' ),
                          'intro', 'Everything new on eZpedia, newest first: articles, development and discussions. See'|i18n( 'design/ezpedia2027' ),
                          'intro_link', 'all recently updated articles'|i18n( 'design/ezpedia2027' ),
                          'intro_url', '/updated',
                          'outro', '',
                          'feed', '/rss/updated/updated',
                          'atom', true(),
                          'feed_title', 'eZpedia updated content',
                          'items', $all,
                          'merged', true(),
                          'list_tag', 'ol' ),
                    hash( 'key', 'articles',
                          'title', 'Recently updated articles'|i18n( 'design/ezpedia2027' ),
                          'intro', 'Read recently'|i18n( 'design/ezpedia2027' ),
                          'intro_link', 'modified'|i18n( 'design/ezpedia2027' ),
                          'intro_url', '/updated',
                          'outro', 'articles'|i18n( 'design/ezpedia2027' ),
                          'feed', '/rss/updated/updated',
                          'atom', true(),
                          'feed_title', 'eZpedia updated content',
                          'items', $articles.items,
                          'list_tag', 'ol' ),
                    hash( 'key', 'git',
                          'title', 'Recent development activity'|i18n( 'design/ezpedia2027' ),
                          'intro', 'Track the development progress through the'|i18n( 'design/ezpedia2027' ),
                          'intro_link', 'roadmap'|i18n( 'design/ezpedia2027' ),
                          'intro_url', 'https://share.exponential.earth/roadmap',
                          'outro', 'and the Exponential commits on GitHub.'|i18n( 'design/ezpedia2027' ),
                          'feed', $git_feed,
                          'atom', false(),
                          'feed_title', 'github.com/se7enxweb/exponential commit log',
                          'items', cond( $git, $git, array() ),
                          'list_tag', 'ul' ),
                    hash( 'key', 'discussions',
                          'title', 'Recent discussions'|i18n( 'design/ezpedia2027' ),
                          'intro', 'Read what others are'|i18n( 'design/ezpedia2027' ),
                          'intro_link', 'discussing'|i18n( 'design/ezpedia2027' ),
                          'intro_url', '/ez/discussions/discussion',
                          'outro', '',
                          'feed', '/rss/updated/discussion',
                          'atom', true(),
                          'feed_title', 'eZpedia discussions',
                          'items', $discussions.items,
                          'list_tag', 'ul' ) )}
<section class="ezp-recent" data-ezp-tabs="ezpedia-recent-tab" aria-label="{'Recent activity'|i18n( 'design/ezpedia2027' )}">
    {include uri='design:parts/recent_tabs.tpl' panels=$panels prefix='ezp-recent'}
    {foreach $panels as $panel}
    {include uri='design:parts/recent_panel.tpl' panel=$panel prefix='ezp-recent'}
    {/foreach}
</section>
{undef $articles $discussions $git $git_feed $panels $all}
