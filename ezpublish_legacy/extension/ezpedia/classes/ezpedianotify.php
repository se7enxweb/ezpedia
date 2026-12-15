<?php
/**
 * ezpedianotify::list: eZpedia's notifications (ezpedia2027 design, 2026-12-13).
 *
 * /ezjscore/call/ezpedianotify::list?ContentType=json answers
 *   { "generated": <unix time>, "config": { maxPerDay, delay, popupKinds }, "items": [ ... ] }
 * where every item is { id, kind, title, text, url, link_text, date, priority, expiry }, highest priority first,
 * then newest. The ids are stable: the browser remembers which ones the visitor has seen or read.
 *
 * The items come from rules ("formulas") over what eZpedia already tracks, each one switched on in
 * ezpedianotify.ini [NotifySettings] Rules[]:
 *   announcements     site announcements from the settings (the 2027 "fresh look" banner is the first)
 *   tips              educational tips from the settings, TipsShown at a time, rotating every TipRotateDays
 *   new_articles      articles published in the last days (fetch( 'ezpedia', 'recent' ), sort published)
 *   updated_articles  pages changed in the last days that are not new (sort modified)
 *   discussions       forum topics started in the last days
 *   ecosystem         the newest ecosystem posts (the file the ecosystem timer writes; never the network)
 *   milestones        a namespace, or the whole wiki, passed a number of articles
 * No personal data: page, namespace and feed names only, never who wrote or changed something.
 *
 * Speed: the list is computed once per siteaccess and role set and kept CacheTTL seconds in a cluster cache file;
 * every other request reads that file (a few milliseconds). The lists it reads are themselves cached.
 *
 * @license GNU General Public License v2.0 (or any later version)
 */
class ezpediaNotify extends ezjscServerFunctions
{
    const DAY = 86400;

    /** ezjscore server function: the current notifications */
    public static function list( $args = array() )
    {
        $ini = eZINI::instance( 'ezpedianotify.ini' );
        $ttl = max( 30, (int)self::setting( $ini, 'NotifySettings', 'CacheTTL', 300 ) );
        $result = self::cache( 'n-' . md5( self::scope() ), $ttl, function () use ( $ini )
        {
            return self::build( $ini );
        } );
        // an item that expired since the list was built is left out
        $now = time();
        $result['items'] = array_values( array_filter( $result['items'], function ( $item ) use ( $now )
        {
            return empty( $item['expiry'] ) || $item['expiry'] > $now;
        } ) );
        return $result;
    }

    /** The whole answer, built from the rules. */
    public static function build( eZINI $ini )
    {
        $items = array();
        $rules = (array)self::setting( $ini, 'NotifySettings', 'Rules', array() );
        foreach ( $rules as $rule )
        {
            $method = 'rule' . str_replace( ' ', '', ucwords( str_replace( '_', ' ', (string)$rule ) ) );
            if ( !method_exists( __CLASS__, $method ) )
                continue;
            try
            {
                foreach ( self::$method( $ini ) as $item )
                    $items[$item['id']] = $item;
            }
            catch ( Exception $e )
            {
                eZDebug::writeWarning( 'Rule ' . $rule . ' failed: ' . $e->getMessage(), __METHOD__ );
            }
        }
        $items = array_values( $items );
        usort( $items, function ( $a, $b )
        {
            return $b['priority'] == $a['priority'] ? $b['date'] - $a['date'] : $b['priority'] - $a['priority'];
        } );
        $items = array_slice( $items, 0, max( 1, (int)self::setting( $ini, 'NotifySettings', 'MaxItems', 20 ) ) );
        return array( 'generated' => time(),
                      'config' => array( 'maxPerDay' => max( 0, (int)self::setting( $ini, 'NotifySettings', 'MaxPopupsPerDay', 3 ) ),
                                         'delay' => max( 0, (int)self::setting( $ini, 'NotifySettings', 'PopupDelay', 2 ) ),
                                         'popupKinds' => array_values( (array)self::setting( $ini, 'NotifySettings', 'PopupKinds', array() ) ) ),
                      'items' => $items );
    }

    /* ---- rules ------------------------------------------------------------------------------------------------ */

    protected static function ruleAnnouncements( eZINI $ini )
    {
        $items = array();
        foreach ( (array)self::setting( $ini, 'AnnouncementSettings', 'AnnouncementList', array() ) as $id )
        {
            $item = self::fromSettings( $ini, 'Announcement_' . $id, 'announcement', 'announce-' . $id, 80 );
            if ( $item )
                $items[] = $item;
        }
        return $items;
    }

    protected static function ruleTips( eZINI $ini )
    {
        $tips = array_values( (array)self::setting( $ini, 'TipSettings', 'TipList', array() ) );
        if ( !$tips )
            return array();
        $period = max( 1, (int)self::setting( $ini, 'RuleSettings', 'TipRotateDays', 7 ) ) * self::DAY;
        $shown = max( 1, min( count( $tips ), (int)self::setting( $ini, 'RuleSettings', 'TipsShown', 1 ) ) );
        $step = (int)floor( time() / $period );
        $items = array();
        for ( $i = 0; $i < $shown; $i++ )
        {
            $id = $tips[( $step * $shown + $i ) % count( $tips )];
            $item = self::fromSettings( $ini, 'Tip_' . $id, 'tip', 'tip-' . $id, 20 );
            if ( $item )
            {
                // a tip is "new" when its turn starts, and makes room for the next one when it ends
                $item['date'] = $step * $period;
                $item['expiry'] = ( $step + 1 ) * $period;
                $items[] = $item;
            }
        }
        return $items;
    }

    protected static function ruleNewArticles( eZINI $ini )
    {
        $days = (int)self::setting( $ini, 'RuleSettings', 'NewArticleDays', 7 );
        $items = array();
        foreach ( self::recent( 'published', (array)self::setting( $ini, 'RuleSettings', 'NewArticleClasses', array( 'wiki_article' ) ), 'include',
                                $days, (int)self::setting( $ini, 'RuleSettings', 'NewArticleLimit', 3 ) ) as $row )
        {
            $items[] = self::item( 'article-' . $row['object_id'], 'article', $row['name'],
                                   $row['parent_name'] !== '' ? ezpI18n::tr( 'design/ezpedia2027', 'New article in %namespace', null, array( '%namespace' => $row['parent_name'] ) )
                                                              : ezpI18n::tr( 'design/ezpedia2027', 'New article' ),
                                   '/' . $row['url'], ezpI18n::tr( 'design/ezpedia2027', 'Read it' ),
                                   $row['published'], 45, $row['published'] + $days * self::DAY );
        }
        return $items;
    }

    protected static function ruleUpdatedArticles( eZINI $ini )
    {
        $days = (int)self::setting( $ini, 'RuleSettings', 'UpdatedDays', 3 );
        $newSince = time() - (int)self::setting( $ini, 'RuleSettings', 'NewArticleDays', 7 ) * self::DAY;
        $items = array();
        foreach ( self::recent( 'modified', (array)self::setting( $ini, 'RuleSettings', 'UpdatedExcludeClasses', array() ), 'exclude',
                                $days, 3 * (int)self::setting( $ini, 'RuleSettings', 'UpdatedLimit', 3 ) ) as $row )
        {
            // a new page is already a "new article"; an update is the change after it
            if ( $row['published'] >= $newSince || $row['version'] < 2 )
                continue;
            $items[] = self::item( 'update-' . $row['object_id'] . '-' . $row['version'], 'update', $row['name'],
                                   $row['parent_name'] !== '' ? ezpI18n::tr( 'design/ezpedia2027', 'Updated in %namespace', null, array( '%namespace' => $row['parent_name'] ) )
                                                              : ezpI18n::tr( 'design/ezpedia2027', 'Updated' ),
                                   '/' . $row['url'], ezpI18n::tr( 'design/ezpedia2027', 'See what changed' ),
                                   $row['modified'], 30, $row['modified'] + $days * self::DAY );
            if ( count( $items ) >= (int)self::setting( $ini, 'RuleSettings', 'UpdatedLimit', 3 ) )
                break;
        }
        return $items;
    }

    protected static function ruleDiscussions( eZINI $ini )
    {
        $days = (int)self::setting( $ini, 'RuleSettings', 'DiscussionDays', 14 );
        $items = array();
        foreach ( self::recent( 'published', (array)self::setting( $ini, 'RuleSettings', 'DiscussionClasses', array( 'forum_topic' ) ), 'include',
                                $days, (int)self::setting( $ini, 'RuleSettings', 'DiscussionLimit', 3 ) ) as $row )
        {
            $items[] = self::item( 'topic-' . $row['object_id'], 'discussion', $row['name'],
                                   $row['parent_name'] !== '' ? ezpI18n::tr( 'design/ezpedia2027', 'New discussion in %forum', null, array( '%forum' => $row['parent_name'] ) )
                                                              : ezpI18n::tr( 'design/ezpedia2027', 'New discussion' ),
                                   '/' . $row['url'], ezpI18n::tr( 'design/ezpedia2027', 'Join the discussion' ),
                                   $row['published'], 50, $row['published'] + $days * self::DAY );
        }
        return $items;
    }

    protected static function ruleEcosystem( eZINI $ini )
    {
        $days = (int)self::setting( $ini, 'RuleSettings', 'EcosystemDays', 14 );
        $since = time() - $days * self::DAY;
        $items = array();
        $latest = ezpediaEcosystemFeeds::fetchLatest( (int)self::setting( $ini, 'RuleSettings', 'EcosystemLimit', 3 ) );
        foreach ( isset( $latest['result'] ) ? $latest['result'] : array() as $post )
        {
            $date = isset( $post['date'] ) ? (int)$post['date'] : 0;
            if ( $date < $since || empty( $post['link'] ) || !preg_match( '#^https?://#', $post['link'] ) )
                continue;
            $items[] = self::item( 'eco-' . substr( md5( $post['link'] ), 0, 12 ), 'ecosystem', (string)$post['title'],
                                   ezpI18n::tr( 'design/ezpedia2027', 'New in the ecosystem: %source', null, array( '%source' => (string)$post['name'] ) ),
                                   (string)$post['link'], ezpI18n::tr( 'design/ezpedia2027', 'Read the post' ),
                                   $date, 35, $date + $days * self::DAY );
        }
        return $items;
    }

    protected static function ruleMilestones( eZINI $ini )
    {
        $days = (int)self::setting( $ini, 'RuleSettings', 'MilestoneDays', 30 );
        $since = time() - $days * self::DAY;
        $class = (string)self::setting( $ini, 'RuleSettings', 'MilestoneArticleClass', 'wiki_article' );
        $nsClass = (string)self::setting( $ini, 'RuleSettings', 'MilestoneNamespaceClass', 'wiki_namespace' );
        $db = eZDB::instance();
        // one grouped read: every visible article's namespace (its parent) and first publication, oldest first
        $rows = $db->arrayQuery( "SELECT t.parent_node_id, o.published FROM ezcontentobject_tree t
                                  JOIN ezcontentobject o ON o.id = t.contentobject_id AND o.status = 1
                                  JOIN ezcontentclass c ON c.id = o.contentclass_id AND c.version = 0
                                  WHERE c.identifier = '" . $db->escapeString( $class ) . "'
                                    AND t.node_id = t.main_node_id AND t.is_invisible = 0
                                  ORDER BY o.published, o.id" );
        if ( !is_array( $rows ) || !$rows )
            return array();

        $items = array();
        $all = array();
        $byParent = array();
        foreach ( $rows as $row )
        {
            $all[] = (int)$row['published'];
            $byParent[(int)$row['parent_node_id']][] = (int)$row['published'];
        }
        // the whole wiki
        foreach ( self::numbers( self::setting( $ini, 'RuleSettings', 'TotalMilestones', '' ) ) as $n )
        {
            if ( count( $all ) >= $n && $all[$n - 1] >= $since )
                $items['all'] = self::item( 'milestone-all-' . $n, 'milestone',
                                            ezpI18n::tr( 'design/ezpedia2027', 'eZpedia passed %count articles', null, array( '%count' => number_format( $n ) ) ),
                                            ezpI18n::tr( 'design/ezpedia2027', 'Thank you to everyone who writes and improves the community wiki of Exponential.' ),
                                            '/new', ezpI18n::tr( 'design/ezpedia2027', 'See the newest articles' ),
                                            $all[$n - 1], 60, $all[$n - 1] + $days * self::DAY );
        }
        // each namespace: the highest number it passed recently
        $nsNumbers = self::numbers( self::setting( $ini, 'RuleSettings', 'NamespaceMilestones', '' ) );
        $candidates = array();
        foreach ( $byParent as $parentID => $dates )
        {
            foreach ( $nsNumbers as $n )
            {
                if ( count( $dates ) >= $n && $dates[$n - 1] >= $since )
                    $candidates[$parentID] = array( $n, $dates[$n - 1] );
            }
        }
        if ( $candidates )
        {
            $nodes = eZContentObjectTreeNode::fetch( array_keys( $candidates ) );
            $nodes = $nodes instanceof eZContentObjectTreeNode ? array( $nodes ) : (array)$nodes;
            foreach ( $nodes as $node )
            {
                if ( !$node instanceof eZContentObjectTreeNode || $node->attribute( 'class_identifier' ) !== $nsClass || !$node->canRead() )
                    continue;
                list( $n, $date ) = $candidates[(int)$node->attribute( 'node_id' )];
                $items[] = self::item( 'milestone-ns' . (int)$node->attribute( 'node_id' ) . '-' . $n, 'milestone',
                                       ezpI18n::tr( 'design/ezpedia2027', '%namespace passed %count articles', null,
                                                    array( '%namespace' => (string)$node->attribute( 'name' ), '%count' => number_format( $n ) ) ),
                                       ezpI18n::tr( 'design/ezpedia2027', 'A namespace milestone of the community wiki.' ),
                                       '/' . $node->attribute( 'url_alias' ), ezpI18n::tr( 'design/ezpedia2027', 'Browse the namespace' ),
                                       $date, 60, $date + $days * self::DAY );
            }
        }
        return array_values( $items );
    }

    /* ---- helpers ---------------------------------------------------------------------------------------------- */

    /** Rows of fetch( 'ezpedia', 'recent' ) newer than $days days, at most $limit. */
    protected static function recent( $sort, array $classes, $type, $days, $limit )
    {
        $since = time() - max( 1, (int)$days ) * self::DAY;
        $page = ezpediaRecentList::fetchPage( $sort, 0, max( 1, (int)$limit ), $classes ?: null, $type );
        $rows = array();
        foreach ( isset( $page['result']['items'] ) ? $page['result']['items'] : array() as $row )
        {
            if ( (int)$row[$sort] >= $since )
                $rows[] = $row;
        }
        return $rows;
    }

    /** An item from a settings block (announcement or tip); null when it has no title or has expired. */
    protected static function fromSettings( eZINI $ini, $block, $kind, $id, $priority )
    {
        if ( !$ini->hasGroup( $block ) )
            return null;
        $get = function ( $key, $default = '' ) use ( $ini, $block )
        {
            return $ini->hasVariable( $block, $key ) ? $ini->variable( $block, $key ) : $default;
        };
        $title = trim( (string)$get( 'Title' ) );
        $expiry = $get( 'Expiry' ) !== '' ? (int)strtotime( $get( 'Expiry' ) . ' 23:59:59 UTC' ) : 0;
        if ( $title === '' || ( $expiry && $expiry < time() ) )
            return null;
        $date = $get( 'Date' ) !== '' ? (int)strtotime( $get( 'Date' ) . ' 00:00:00 UTC' ) : 0;
        return self::item( $id, $kind, $title, (string)$get( 'Text' ), (string)$get( 'Url' ), (string)$get( 'LinkText' ),
                           $date, (int)$get( 'Priority', $priority ), $expiry );
    }

    /** One item; a site path gets the siteaccess prefix, a full address stays as it is. */
    protected static function item( $id, $kind, $title, $text, $url, $linkText, $date, $priority, $expiry = 0 )
    {
        if ( $url !== '' && !preg_match( '#^https?://#', $url ) )
        {
            $url = '/' . ltrim( $url, '/' );
            eZURI::transformURI( $url );
        }
        return array( 'id' => (string)$id,
                      'kind' => (string)$kind,
                      'title' => html_entity_decode( strip_tags( (string)$title ), ENT_QUOTES, 'UTF-8' ),
                      'text' => html_entity_decode( strip_tags( (string)$text ), ENT_QUOTES, 'UTF-8' ),
                      'url' => (string)$url,
                      'link_text' => (string)$linkText,
                      'date' => (int)$date,
                      'priority' => max( 0, min( 100, (int)$priority ) ),
                      'expiry' => $expiry ? (int)$expiry : null );
    }

    /** "25;50;100" -> array( 25, 50, 100 ), ascending */
    protected static function numbers( $value )
    {
        $list = array_filter( array_map( 'intval', preg_split( '/[;,\s]+/', is_array( $value ) ? implode( ';', $value ) : (string)$value ) ) );
        sort( $list );
        return array_values( array_unique( $list ) );
    }

    protected static function setting( eZINI $ini, $group, $key, $default )
    {
        return $ini->hasVariable( $group, $key ) ? $ini->variable( $group, $key ) : $default;
    }

    /** The visitor's access scope: siteaccess, roles and their limitations (as ezpediasearch). */
    protected static function scope()
    {
        $user = eZUser::currentUser();
        $access = isset( $GLOBALS['eZCurrentAccess']['name'] ) ? $GLOBALS['eZCurrentAccess']['name'] : '';
        return $access . '|' . implode( ',', $user->roleIDList() ) . '|' . implode( ',', $user->limitValueList() );
    }

    protected static function cache( $key, $ttl, $build )
    {
        $file = eZSys::cacheDirectory() . '/ezpedianotify/' . $key . '.json';
        $handler = eZClusterFileHandler::instance( $file );
        if ( $handler->fileExists( $file ) && ( time() - $handler->mtime() ) < $ttl )
        {
            $value = json_decode( (string)$handler->fetchContents(), true );
            if ( is_array( $value ) && isset( $value['items'] ) )
                return $value;
        }
        $value = $build();
        $handler->fileStoreContents( $file, json_encode( $value ), 'ezpedianotify', 'json' );
        return $value;
    }
}
