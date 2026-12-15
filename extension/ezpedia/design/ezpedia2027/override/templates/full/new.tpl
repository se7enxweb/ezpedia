{* ezpedia2027: the "New" namespace (/new), the newest articles as cards (owner 2026-12-13); the page is
   parts/upd_listpage.tpl (shared with /updated), sorted by first publication. Classic keeps design/wiki full/new.tpl. *}
{include uri='design:parts/upd_listpage.tpl' node=$node view_parameters=$view_parameters
         sort='published' class_filter=array() class_filter_type='include' limit=75
         page_uri='/new' icon_key='new' sig_method='newest'
         intro='The newest articles on eZpedia, newest first. Follow them in a feed reader:'|i18n( 'design/ezpedia2027' )
         rss='/rss/feed/all' atom='/rss/feed/all-atom' feed_title='eZpedia new content'}
