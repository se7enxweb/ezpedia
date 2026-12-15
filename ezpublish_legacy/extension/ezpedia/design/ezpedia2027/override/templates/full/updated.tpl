{* ezpedia2027: the "Updated" namespace (/updated, node 4484), recently updated articles as cards (owner 2026-12-13);
   the page is parts/upd_listpage.tpl (shared with /new). Classic keeps design/wiki full/updated.tpl. *}
{include uri='design:parts/upd_listpage.tpl' node=$node view_parameters=$view_parameters
         sort='modified' class_filter=array( 'forum_topic', 'forum_reply' ) class_filter_type='exclude' limit=75
         page_uri='/updated' icon_key='updated' sig_method='signature'
         intro='The latest edits to every eZpedia article, newest first. Follow them in a feed reader:'|i18n( 'design/ezpedia2027' )
         rss='/rss/updated/updated' atom='/rss/updated/updated/atom' feed_title='eZpedia updated content'}
