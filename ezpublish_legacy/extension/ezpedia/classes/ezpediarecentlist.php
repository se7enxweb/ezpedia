<?php
/**
 * ezpedia's "recently changed" lists as plain data for the templates (/updated: newest modified first, /new: newest
 * published first, /discussion: the forum items newest modified first):
 *
 *   fetch( 'ezpedia', 'recent', hash( 'sort', 'modified'|'published', 'offset', ..., 'limit', ...,
 *                                     'class_filter', array( 'forum', ... ), 'class_filter_type', 'include'|'exclude' (optional),
 *                                     'namespace', 'exp' (optional: only that namespace, by its URL name),
 *                                     'with_namespaces', true() (optional: also the namespaces of the list, see below) ) )
 *   -> hash( 'items', array, 'count', int[, 'namespaces', array, 'namespace', string] )
 *
 * Namespaces (/updated filter, owner 2026-12-13): an item's namespace is the top level node of its path under the
 * root (namespace_node_id). 'namespace' filters the cached whole list in memory (the filtered list is cached per
 * namespace as well); an unknown name (or a list page such as updated) gives the whole list. 'with_namespaces' adds, in the order of the namespaces
 * menu (priority), hash( key, name, node_id, count ) for each namespace with items in the (class filtered) list, and
 * each item of the page namespace_key and namespace_name, 'namespace' the name actually applied ('' for none) and 'total' the length of the list before the namespace filter.
 *
 * Why (perf 2026-12-13): the templates walked node objects and asked each item for its parent, current version,
 * creator, creator's main node and data map, a query or more each against a database on another host, ~300 round
 * trips per page (3-12 s for a page that was not cached). Here the whole ordered list is read with a handful of
 * grouped queries and kept in a cache file until content changes (the template-block expiry that every publish, move,
 * hide or removal sets) or MAX_AGE seconds pass; every page is a slice of it, so a page never seen since the last
 * change costs no query at all. Above WHOLE_LIST_MAX items it is read a page at a time instead.
 *
 * Each item: node_id, object_id, class_identifier, name, url (node url alias; give it to |ezurl), modified,
 * published, version, version_modified, parent_node_id, parent_object_id, parent_name, parent_url, ancestors (up to
 * four: array of hash( name, url ), nearest first, the parent being ancestors.0), creator_name, creator_url,
 * changelog, message ('' when the class has no such attribute), can_create, parent_can_create (the visitor's
 * content/create rights: copies are kept per role set, see rightsKey(); can_edit is false in the lists and set
 * per visitor only by fetchForumThread()).
 * "modified" lists show the current version's creator and time; "published" lists the first version's.
 *
 * @license GNU General Public License v2.0 (or any later version)
 */

class ezpediaRecentList
{
    const ROOT_NODE_ID = 2;
    const MAX_LIMIT = 100;
    const MAX_AGE = 900;
    const WHOLE_LIST_MAX = 3000;
    const ANCESTORS = 4;
    /** namespace nodes that are list pages (their own views), never counted or offered as a namespace filter */
    const LIST_PAGES = array( 'updated', 'new' );

    /** step => seconds of the last build(), for profiling */
    public static $Profile = array();

    protected static function mark( $step )
    {
        static $last = null;
        $now = microtime( true );
        if ( $step !== null && $last !== null )
            self::$Profile[$step] = $now - $last;
        $last = $now;
    }

    /**
     * Fetch function: one page of the list and the number of items in it.
     *
     * @param string $sort 'modified' or 'published'
     * @param int $offset
     * @param int $limit
     * @param array|null $classFilter class identifiers to include (or exclude), null or empty for all
     * @param string $classFilterType 'include' (default) or 'exclude'
     * @return array array( 'result' => array( 'items' => array, 'count' => int ) )
     */
    static function fetchPage( $sort = 'modified', $offset = 0, $limit = 50, $classFilter = null, $classFilterType = 'include',
                               $namespace = '', $withNamespaces = false )
    {
        $namespace = strtolower( trim( (string)$namespace ) );
        if ( !preg_match( '/^[a-z0-9_-]+$/', $namespace ) )
            $namespace = '';
        $sort = $sort === 'published' ? 'published' : 'modified';
        $offset = max( 0, (int)$offset );
        $limit = min( self::MAX_LIMIT, max( 1, (int)$limit ) );
        $classes = array();
        foreach ( is_array( $classFilter ) ? $classFilter : array() as $identifier )
            if ( preg_match( '/^[a-z0-9_]+$/', (string)$identifier ) )
                $classes[] = (string)$identifier;
        sort( $classes );
        $type = $classFilterType === 'exclude' ? 'exclude' : 'include';
        $listKey = $sort . ( $classes ? '-' . $type . '-' . implode( '.', $classes ) : '' );

        $all = self::cached( 'all-' . $listKey, function () use ( $sort, $classes, $type )
        {
            return self::build( $sort, 0, self::WHOLE_LIST_MAX + 1, $classes, $type );
        } );
        $known = ( $namespace !== '' || $withNamespaces ) ? self::namespaceList() : array();
        // an unknown name or a list page ((namespace)/updated) is no filter: the whole list
        $nsID = ( $namespace !== '' && isset( $known[$namespace] ) ) ? (int)$known[$namespace]['node_id'] : 0;
        if ( $nsID === 0 )
            $namespace = '';
        if ( count( $all ) <= self::WHOLE_LIST_MAX )
        {
            $result = array();
            if ( $withNamespaces )
            {
                $counts = array();
                foreach ( $all as $item )
                {
                    $id = isset( $item['namespace_node_id'] ) ? (int)$item['namespace_node_id'] : 0;
                    $counts[$id] = isset( $counts[$id] ) ? $counts[$id] + 1 : 1;
                }
                $result['namespaces'] = array();
                foreach ( $known as $key => $ns )
                    if ( !empty( $counts[$ns['node_id']] ) )
                        $result['namespaces'][] = $ns + array( 'count' => $counts[$ns['node_id']] );
                $result['namespace'] = $nsID > 0 ? $namespace : '';
                $result['total'] = count( $all );
            }
            if ( $nsID !== 0 )
            {
                $all = $nsID < 0 ? array() : self::cached( 'ns' . $nsID . '-' . $listKey, function () use ( $all, $nsID )
                {
                    return array_values( array_filter( $all, function ( $item ) use ( $nsID )
                    {
                        return isset( $item['namespace_node_id'] ) && (int)$item['namespace_node_id'] === $nsID;
                    } ) );
                } );
            }
            $items = array_slice( $all, $offset, $limit );
            if ( $withNamespaces )
            {
                // each item of the page gets its namespace's URL name and name (namespace_key, namespace_name), so a
                // template needs no lookup per row
                $byID = array();
                foreach ( $known as $ns )
                    $byID[$ns['node_id']] = $ns;
                foreach ( $items as $i => $item )
                {
                    $id = isset( $item['namespace_node_id'] ) ? (int)$item['namespace_node_id'] : 0;
                    $items[$i]['namespace_key'] = isset( $byID[$id] ) ? $byID[$id]['key'] : '';
                    $items[$i]['namespace_name'] = isset( $byID[$id] ) ? $byID[$id]['name'] : '';
                }
            }
            return array( 'result' => array( 'items' => $items, 'count' => count( $all ) ) + $result );
        }
        // a list too long to keep whole: the namespace is read as its own subtree, a page at a time
        if ( $nsID < 0 )
            return array( 'result' => array( 'items' => array(), 'count' => 0, 'namespaces' => array(), 'namespace' => '' ) );
        if ( $nsID > 0 )
        {
            $count = self::cached( 'ns' . $nsID . '-count-' . $listKey, function () use ( $classes, $type, $nsID )
            {
                return (int)eZContentObjectTreeNode::subTreeCountByNodeID( self::treeParams( $classes, $type ), $nsID );
            } );
            $items = $offset >= $count ? array() : self::cached( 'ns' . $nsID . '-' . $listKey . '-' . $offset . '-' . $limit, function () use ( $sort, $offset, $limit, $classes, $type, $nsID )
            {
                return self::build( $sort, $offset, $limit, $classes, $type, $nsID );
            } );
            return array( 'result' => array( 'items' => $items, 'count' => $count, 'namespaces' => array(), 'namespace' => $namespace ) );
        }

        $count = self::cached( 'count-' . $listKey, function () use ( $classes, $type )
        {
            return (int)eZContentObjectTreeNode::subTreeCountByNodeID( self::treeParams( $classes, $type ), self::ROOT_NODE_ID );
        } );
        // an offset past the end (a crawler guessing) costs nothing and is not stored
        if ( $offset >= $count )
            return array( 'result' => array( 'items' => array(), 'count' => $count ) );
        $items = self::cached( $listKey . '-' . $offset . '-' . $limit, function () use ( $sort, $offset, $limit, $classes, $type )
        {
            return self::build( $sort, $offset, $limit, $classes, $type );
        } );
        return array( 'result' => array( 'items' => $items, 'count' => $count ) );
    }

    /**
     * Fetch function namespace_list (ezpedia2027 namespace pages, owner 2026-12-13): the articles right under a namespace
     * node, taken from the same cached whole list as /updated (forum topics and replies left out), in the namespace's
     * own sort order, one page of it. No query when the list is cached; the sorted list is cached per node and order.
     *
     *   fetch( 'ezpedia', 'namespace_list', hash( 'node_id', 7109, 'sort_field', 'name', 'sort_asc', true(), 'offset', 0, 'limit', 75 ) )
     *   -> hash( 'items', array (each with namespace_key and namespace_name), 'count', int, 'namespaces', array, 'namespace', key )
     *
     * sort_field: name, path (node order), published, modified (else modified).
     */
    static function fetchNamespacePage( $nodeID, $sortField = 'name', $sortAsc = true, $offset = 0, $limit = 75 )
    {
        $nodeID = (int)$nodeID;
        $offset = max( 0, (int)$offset );
        // "All" on a namespace page (owner 2026-12-14) asks for every article: the ceiling is wiki.ini
        // [NamespaceSettings] AllMax (10000), far above any namespace, so nothing is cut
        $allMax = max( 2000, (int)eZINI::instance( 'wiki.ini' )->variable( 'NamespaceSettings', 'AllMax' ) );
        $limit = max( 1, min( $allMax, (int)$limit ) );
        $sortField = in_array( $sortField, array( 'name', 'path', 'published', 'modified' ), true ) ? $sortField : 'modified';
        $sortAsc = (bool)$sortAsc;
        $classes = array( 'forum_reply', 'forum_topic' );
        $all = self::cached( 'all-modified-exclude-' . implode( '.', $classes ), function () use ( $classes )
        {
            return self::build( 'modified', 0, self::WHOLE_LIST_MAX + 1, $classes, 'exclude' );
        } );
        $known = self::namespaceList();
        $key = '';
        foreach ( $known as $ns )
            if ( $ns['node_id'] === $nodeID )
                $key = $ns['key'];
        $list = self::cached( 'nsp' . $nodeID . '-' . $sortField . ( $sortAsc ? '-asc' : '-desc' ), function () use ( $all, $nodeID, $sortField, $sortAsc )
        {
            $list = array_values( array_filter( $all, function ( $item ) use ( $nodeID )
            {
                return (int)$item['parent_node_id'] === $nodeID;
            } ) );
            if ( $sortField !== 'modified' || $sortAsc )
            {
                usort( $list, function ( $a, $b ) use ( $sortField, $sortAsc )
                {
                    if ( $sortField === 'name' )
                        $c = strcasecmp( $a['name'], $b['name'] );
                    elseif ( $sortField === 'path' )
                        $c = $a['node_id'] - $b['node_id'];
                    elseif ( $sortField === 'published' )
                        $c = $a['published'] - $b['published'];
                    else
                        $c = $a['modified'] - $b['modified'];
                    return $sortAsc ? $c : -$c;
                } );
            }
            return $list;
        } );
        // each chip counts what its namespace page lists: the articles right under it
        $counts = array();
        foreach ( $all as $item )
        {
            $id = (int)$item['parent_node_id'];
            $counts[$id] = isset( $counts[$id] ) ? $counts[$id] + 1 : 1;
        }
        $namespaces = array();
        foreach ( $known as $ns )
            if ( !empty( $counts[$ns['node_id']] ) )
                $namespaces[] = $ns + array( 'count' => $counts[$ns['node_id']] );
        $items = array_slice( $list, $offset, $limit );
        $name = isset( $known[$key] ) ? $known[$key]['name'] : '';
        foreach ( $items as $i => $item )
        {
            $items[$i]['namespace_key'] = $key;
            $items[$i]['namespace_name'] = $name;
        }
        return array( 'result' => array( 'items' => $items, 'count' => count( $list ), 'namespaces' => $namespaces,
                                         'namespace' => $key, 'total' => count( $all ) ) );
    }

    /**
     * Fetch function activity_merge (the main page's "All activity" tab, owner 2026-12-13): the rows the three other
     * tabs already fetched, merged newest first. No query: the lists are given.
     *
     *   fetch( 'ezpedia', 'activity_merge', hash( 'articles', $articles.items, 'git', $git, 'discussions', $discussions.items, 'limit', 15 ) )
     *   -> array of hash( kind 'articles'|'git'|'discussions', ts, item (the row as given) )
     */
    static function mergeActivity( $articles = array(), $git = array(), $discussions = array(), $limit = 15 )
    {
        $rows = array();
        foreach ( array( 'articles' => $articles, 'git' => $git, 'discussions' => $discussions ) as $kind => $list )
        {
            foreach ( is_array( $list ) ? $list : array() as $item )
            {
                if ( !is_array( $item ) )
                    continue;
                if ( $kind === 'git' )
                    $ts = isset( $item['updated'] ) ? (int)strtotime( (string)$item['updated'] ) : 0;
                else
                    $ts = isset( $item['version_modified'] ) ? (int)$item['version_modified'] : ( isset( $item['modified'] ) ? (int)$item['modified'] : 0 );
                $rows[] = array( 'kind' => $kind, 'ts' => $ts, 'item' => $item );
            }
        }
        usort( $rows, function ( $a, $b ) { return $b['ts'] - $a['ts']; } );
        return array( 'result' => array_slice( $rows, 0, max( 1, min( 50, (int)$limit ) ) ) );
    }

    /**
     * Fetch function discussion_list (ezpedia2027 /discussion, owner 2026-12-13): the forum topics as cards, built from the
     * same cached forum list the old /discussion read (forums, topics and replies, newest change first), grouped per
     * topic once and cached: title, url, forum (key f<node id>, label), reply count, last activity time and author, the
     * newest post as a short plain excerpt. No query when the list is cached.
     *
     *   fetch( 'ezpedia', 'discussion_list', hash( 'filter', ''|'unanswered'|'f<forum node id>', 'offset', 0, 'limit', 24 ) )
     *   -> hash( 'items', array, 'count', int, 'forums', array( hash( key, name, count ) ), 'filter', applied, 'total',
     *            'unanswered' (count) )
     */
    static function fetchDiscussionPage( $filter = '', $offset = 0, $limit = 24, $forum = 0 )
    {
        $topics = self::discussionTopics();
        // one forum's page (full/forum.tpl): only its topics; the filter (unanswered) applies within
        if ( (int)$forum > 0 )
        {
            $key = 'f' . (int)$forum;
            $topics = array_values( array_filter( $topics, function ( $t ) use ( $key ) { return $t['forum_key'] === $key; } ) );
        }
        $filter = strtolower( trim( (string)$filter ) );
        $forums = array();
        $unanswered = 0;
        foreach ( $topics as $t )
        {
            if ( !isset( $forums[$t['forum_key']] ) )
                $forums[$t['forum_key']] = array( 'key' => $t['forum_key'], 'name' => $t['forum_name'], 'url' => $t['forum_url'], 'count' => 0 );
            $forums[$t['forum_key']]['count']++;
            if ( $t['reply_count'] === 0 )
                $unanswered++;
        }
        uasort( $forums, function ( $a, $b ) { return $b['count'] - $a['count'] ?: strcasecmp( $a['name'], $b['name'] ); } );
        if ( $filter === 'unanswered' )
            $list = array_values( array_filter( $topics, function ( $t ) { return $t['reply_count'] === 0; } ) );
        elseif ( $filter !== '' && isset( $forums[$filter] ) )
            $list = array_values( array_filter( $topics, function ( $t ) use ( $filter ) { return $t['forum_key'] === $filter; } ) );
        else
        {
            $list = $topics;
            $filter = $filter === '' ? '' : '-';
        }
        if ( $filter === '-' )
            $list = array();
        return array( 'result' => array( 'items' => array_slice( $list, max( 0, (int)$offset ), max( 1, min( 100, (int)$limit ) ) ),
                                         'count' => count( $list ), 'forums' => array_values( $forums ),
                                         'filter' => $filter === '-' ? '' : $filter, 'total' => count( $topics ),
                                         'unanswered' => $unanswered ) );
    }

    /** The topics of the forum list, newest activity first (see fetchDiscussionPage), cached until content changes. */
    protected static function discussionTopics()
    {
        $classes = array( 'forum', 'forum_reply', 'forum_topic' );
        $all = self::cached( 'all-modified-include-' . implode( '.', $classes ), function () use ( $classes )
        {
            return self::build( 'modified', 0, self::WHOLE_LIST_MAX + 1, $classes, 'include' );
        } );
        return self::cached( 'disc-topics', function () use ( $all )
        {
            $topics = array();
            $replies = array();
            foreach ( $all as $item )
            {
                if ( $item['class_identifier'] === 'forum_reply' )
                    $replies[(int)$item['parent_node_id']][] = $item;
                elseif ( $item['class_identifier'] === 'forum_topic' )
                    $topics[(int)$item['node_id']] = $item;
            }
            $excerpt = function ( $text )
            {
                $text = trim( preg_replace( '/\s+/u', ' ', strip_tags( preg_replace( '/<[^>]*>|\[[^\]]*\]/u', ' ', (string)$text ) ) ) );
                return mb_strlen( $text ) > 240 ? rtrim( mb_substr( $text, 0, 237 ) ) . '…' : $text;
            };
            $list = array();
            foreach ( $topics as $nodeID => $t )
            {
                $last = $t;
                $rs = isset( $replies[$nodeID] ) ? $replies[$nodeID] : array();
                foreach ( $rs as $r )
                    if ( $r['version_modified'] > $last['version_modified'] )
                        $last = $r;
                $forumName = isset( $t['ancestors'][0]['name'] ) ? $t['ancestors'][0]['name'] : '';
                $forumParent = isset( $t['ancestors'][1]['name'] ) ? $t['ancestors'][1]['name'] : '';
                // a forum called "Discussion" is named after what it discusses (its parent)
                $label = ( strcasecmp( $forumName, 'discussion' ) === 0 && $forumParent !== '' ) ? $forumParent : $forumName;
                $list[] = array( 'node_id' => $nodeID, 'object_id' => $t['object_id'], 'name' => $t['name'], 'url' => $t['url'],
                                 'forum_key' => 'f' . (int)$t['parent_node_id'], 'forum_name' => $label,
                                 'forum_url' => $t['parent_url'], 'reply_count' => count( $rs ),
                                 'version_modified' => (int)$last['version_modified'], 'version' => count( $rs ),
                                 'last_is_reply' => $last !== $t, 'last_node_id' => (int)$last['node_id'],
                                 'creator_name' => trim( $last['creator_name'] ), 'creator_url' => $last['creator_url'],
                                 'starter_name' => trim( $t['creator_name'] ), 'published' => (int)$t['published'],
                                 'can_create' => !empty( $t['can_create'] ),
                                 'excerpt' => $excerpt( $last['message'] !== '' ? $last['message'] : $t['message'] ) );
            }
            usort( $list, function ( $a, $b ) { return $b['version_modified'] - $a['version_modified']; } );
            return $list;
        } );
    }

    /**
     * Fetch function forum_thread (ezpedia2027 topic pages, owner 2026-12-13): a topic and one page of its replies,
     * oldest first, from the cached forum list, with each author's initials, tone, title and signature (read once per
     * thread for its few authors and cached), and the forum's previous and next topic. No query when cached.
     *
     *   fetch( 'ezpedia', 'forum_thread', hash( 'node_id', <topic node>, 'offset', 0, 'limit', 20 ) )
     *   -> hash( 'topic', post, 'replies', array of posts, 'count' (replies), 'last' (newest post node id),
     *            'last_offset', 'previous', 'next' (hash( name, url ) or false), 'forum', hash( key, name, url ) )
     */
    static function fetchForumThread( $nodeID, $offset = 0, $limit = 20 )
    {
        $nodeID = (int)$nodeID;
        $limit = max( 1, min( 100, (int)$limit ) );
        $thread = self::cached( 'thread-' . $nodeID, function () use ( $nodeID )
        {
            $classes = array( 'forum', 'forum_reply', 'forum_topic' );
            $all = self::cached( 'all-modified-include-' . implode( '.', $classes ), function () use ( $classes )
            {
                return self::build( 'modified', 0, self::WHOLE_LIST_MAX + 1, $classes, 'include' );
            } );
            $topic = null;
            $replies = array();
            foreach ( $all as $item )
            {
                if ( (int)$item['node_id'] === $nodeID && $item['class_identifier'] === 'forum_topic' )
                    $topic = $item;
                elseif ( (int)$item['parent_node_id'] === $nodeID && $item['class_identifier'] === 'forum_reply' )
                    $replies[] = $item;
            }
            if ( !$topic )
                return null;
            usort( $replies, function ( $a, $b ) { return $a['published'] - $b['published'] ?: $a['node_id'] - $b['node_id']; } );
            // the authors' title and signature: their objects, read once for this thread
            $ids = array();
            foreach ( array_merge( array( $topic ), $replies ) as $p )
                if ( !empty( $p['creator_id'] ) )
                    $ids[(int)$p['creator_id']] = (int)$p['creator_id'];
            $authors = array();
            foreach ( $ids ? eZContentObject::fetchIDArray( array_values( $ids ) ) : array() as $id => $user )
            {
                $map = $user->dataMap();
                $authors[(int)$id] = array( 'title' => isset( $map['title'] ) && $map['title']->hasContent() ? trim( (string)$map['title']->content() ) : '',
                                            'signature' => isset( $map['signature'] ) && $map['signature']->hasContent() ? trim( (string)$map['signature']->content() ) : '' );
            }
            $post = function ( $p ) use ( $authors )
            {
                $name = trim( (string)$p['creator_name'] );
                $words = preg_split( '/\s+/u', $name !== '' ? $name : '?' );
                $initials = mb_strtoupper( mb_substr( $words[0], 0, 1 ) . ( count( $words ) > 1 ? mb_substr( end( $words ), 0, 1 ) : '' ) );
                $cid = isset( $p['creator_id'] ) ? (int)$p['creator_id'] : 0;
                $a = isset( $authors[$cid] ) ? $authors[$cid] : array( 'title' => '', 'signature' => '' );
                return array( 'node_id' => (int)$p['node_id'], 'object_id' => (int)$p['object_id'], 'name' => $p['name'], 'url' => $p['url'],
                              'published' => (int)$p['published'], 'modified' => (int)$p['version_modified'],
                              'author' => $name, 'author_url' => $p['creator_url'], 'initials' => $initials,
                              'tone' => abs( crc32( $name ) ) % 8, 'author_title' => $a['title'], 'signature' => $a['signature'],
                              'message' => (string)$p['message'], 'can_edit' => !empty( $p['can_edit'] ),
                              'can_create' => !empty( $p['can_create'] ) );
            };
            $topics = self::discussionTopics();
            $forumKey = 'f' . (int)$topic['parent_node_id'];
            $siblings = array_values( array_filter( $topics, function ( $t ) use ( $forumKey ) { return $t['forum_key'] === $forumKey; } ) );
            usort( $siblings, function ( $a, $b ) { return $a['published'] - $b['published']; } );
            $prev = $next = false;
            foreach ( $siblings as $i => $t )
                if ( (int)$t['node_id'] === $nodeID )
                {
                    $prev = $i > 0 ? array( 'name' => $siblings[$i - 1]['name'], 'url' => $siblings[$i - 1]['url'] ) : false;
                    $next = $i + 1 < count( $siblings ) ? array( 'name' => $siblings[$i + 1]['name'], 'url' => $siblings[$i + 1]['url'] ) : false;
                }
            return array( 'topic' => $post( $topic ), 'replies' => array_map( $post, $replies ),
                          'forum' => array( 'key' => $forumKey, 'name' => $topic['parent_name'], 'url' => $topic['parent_url'] ),
                          'previous' => $prev, 'next' => $next );
        } );
        if ( !$thread )
            return array( 'result' => false );
        $count = count( $thread['replies'] );
        $last = $count ? $thread['replies'][$count - 1]['node_id'] : $thread['topic']['node_id'];
        // Edit buttons: the visitor's own right on each post shown (an Owner limitation), never from the shared copy
        $page = array_slice( $thread['replies'], max( 0, (int)$offset ), $limit );
        $canEdit = function ( array $p )
        {
            $object = eZUser::currentUser()->isAnonymous() ? null : eZContentObject::fetch( (int)$p['object_id'] );
            $p['can_edit'] = $object instanceof eZContentObject && $object->canEdit();
            return $p;
        };
        $thread['topic'] = $canEdit( $thread['topic'] );
        $page = array_map( $canEdit, $page );
        return array( 'result' => array( 'topic' => $thread['topic'], 'replies' => $page,
                                         'count' => $count, 'last' => $last,
                                         'last_offset' => $count ? (int)( floor( ( $count - 1 ) / $limit ) * $limit ) : 0,
                                         'forum' => $thread['forum'], 'previous' => $thread['previous'], 'next' => $thread['next'] ) );
    }

    /** Signature of a namespace page's list (live updates on /exp, /platform ...), cached until content changes; the
     *  sort is echoed as namespace so the page's script knows the answer is for the list it shows. */
    static function namespacePageSignature( $nodeID, $sort = '' )
    {
        $nodeID = (int)$nodeID;
        $sort = $sort === 'name' ? 'name' : '';
        return self::cached( 'sig-nsp-' . $nodeID, function () use ( $nodeID, $sort )
        {
            $page = self::fetchNamespacePage( $nodeID, 'modified', false, 0, 1 );
            $first = isset( $page['result']['items'][0] ) ? $page['result']['items'][0] : null;
            $newest = $first ? (int)$first['version_modified'] : 0;
            $count = (int)$page['result']['count'];
            return array( 'sig' => substr( md5( $nodeID . '|' . $count . '|' . $newest . '|' . ( $first ? $first['node_id'] . '.' . $first['version'] : '' ) ), 0, 16 ),
                          'newest' => $newest, 'count' => $count );
        } ) + array( 'namespace' => $sort );
    }

    /** Signature of the topic list for a filter (the /discussion live updates), cached until content changes. */
    static function discussionSignature( $filter = '' )
    {
        $filter = preg_match( '/^(unanswered|f[0-9]+)$/', (string)$filter ) ? (string)$filter : '';
        return self::cached( 'sig-disc-' . ( $filter !== '' ? $filter : '-' ), function () use ( $filter )
        {
            $page = self::fetchDiscussionPage( $filter, 0, 1 );
            $first = isset( $page['result']['items'][0] ) ? $page['result']['items'][0] : null;
            $newest = $first ? (int)$first['version_modified'] : 0;
            $count = (int)$page['result']['count'];
            return array( 'sig' => substr( md5( $filter . '|' . $count . '|' . $newest . '|' . ( $first ? $first['last_node_id'] : '' ) ), 0, 16 ),
                          'newest' => $newest, 'count' => $count, 'namespace' => $page['result']['filter'] );
        } );
    }

    /**
     * A short signature of a list (the /updated page's live updates): the newest item's node, version and time, and the
     * number of items, for the namespace given ('' for all). Kept in its own small cache file until content changes,
     * so an unchanged poll reads one tiny file and never the whole list.
     *
     * @return array hash( sig, newest, count, namespace )
     */
    static function signature( $sort = 'modified', $classFilter = null, $classFilterType = 'include', $namespace = '' )
    {
        $namespace = strtolower( trim( (string)$namespace ) );
        if ( !preg_match( '/^[a-z0-9_-]+$/', $namespace ) )
            $namespace = '';
        $classes = array();
        foreach ( is_array( $classFilter ) ? $classFilter : array() as $identifier )
            if ( preg_match( '/^[a-z0-9_]+$/', (string)$identifier ) )
                $classes[] = (string)$identifier;
        sort( $classes );
        $type = $classFilterType === 'exclude' ? 'exclude' : 'include';
        $key = 'sig-' . ( $namespace !== '' ? $namespace : '-' ) . '-' . ( $sort === 'published' ? 'published' : 'modified' )
             . ( $classes ? '-' . $type . '-' . implode( '.', $classes ) : '' );
        return self::cached( $key, function () use ( $sort, $classes, $type, $namespace )
        {
            $page = self::fetchPage( $sort, 0, 1, $classes, $type, $namespace, false );
            $first = isset( $page['result']['items'][0] ) ? $page['result']['items'][0] : null;
            $newest = $first ? (int)( isset( $first['version_modified'] ) ? $first['version_modified'] : $first['modified'] ) : 0;
            $count = (int)$page['result']['count'];
            $sig = substr( md5( $namespace . '|' . $count . '|' . $newest . '|' . ( $first ? $first['node_id'] . '.' . $first['version'] : '' ) ), 0, 16 );
            return array( 'sig' => $sig, 'newest' => $newest, 'count' => $count, 'namespace' => $namespace );
        } );
    }

    /**
     * The namespaces (wiki_namespace nodes right under the root) in the order of the namespaces menu:
     * URL name => hash( key, name, node_id ). Cached like the lists.
     */
    protected static function namespaceList()
    {
        return self::cached( 'namespaces', function ()
        {
            $nodes = eZContentObjectTreeNode::subTreeByNodeID( array( 'Depth' => 1, 'DepthOperator' => 'eq',
                                                                       'ClassFilterType' => 'include', 'ClassFilterArray' => array( 'wiki_namespace' ),
                                                                       'SortBy' => array( array( 'priority', true ) ),
                                                                       'LoadDataMap' => false ), self::ROOT_NODE_ID );
            $list = array();
            foreach ( is_array( $nodes ) ? $nodes : array() as $node )
            {
                $key = strtolower( (string)$node->attribute( 'url_alias' ) );
                // /updated and /new are list pages, not namespaces of articles: no chip, no count of their own
                if ( $key !== '' && strpos( $key, '/' ) === false && !in_array( $key, self::LIST_PAGES, true ) )
                    $list[$key] = array( 'key' => $key, 'name' => (string)$node->attribute( 'name' ), 'node_id' => (int)$node->attribute( 'node_id' ) );
            }
            return $list;
        } );
    }

    protected static function treeParams( array $classes, $type = 'include' )
    {
        return $classes ? array( 'ClassFilterType' => $type, 'ClassFilterArray' => $classes ) : array();
    }

    /**
     * The value of $build, kept in a cache file per siteaccess, visitor's rights and key until content changes.
     */
    /**
     * The part of the cache key that stands for a signed-in user's rights (2026-12-14): their roles and role
     * limitations, so users with the same rights share one copy (one copy per user rebuilt the whole list, up to
     * 3000 items, for every signed-in visitor: 20-60 s under load). Per user only when their content/read or
     * content/create rights depend on who they are (Owner, Group, ParentOwner, ParentGroup limitations).
     */
    protected static function rightsKey( eZUser $user )
    {
        $roles = array_map( 'intval', (array)$user->roleIDList() );
        sort( $roles );
        $limits = array_map( 'strval', (array)$user->limitValueList() );
        sort( $limits );
        $key = 'roles:' . implode( ',', $roles ) . '|' . implode( ',', $limits );
        foreach ( array( 'read', 'create' ) as $function )
        {
            $access = $user->hasAccessTo( 'content', $function );
            if ( isset( $access['accessWord'] ) && $access['accessWord'] === 'limited' && !empty( $access['policies'] ) )
                foreach ( $access['policies'] as $policy )
                    if ( array_intersect( array_keys( (array)$policy ), array( 'Owner', 'Group', 'ParentOwner', 'ParentGroup' ) ) )
                        return 'user' . (int)$user->attribute( 'contentobject_id' ) . ':' . $key;
        }
        return $key;
    }

    protected static function cached( $key, $build )
    {
        $access = isset( $GLOBALS['eZCurrentAccess']['name'] ) ? $GLOBALS['eZCurrentAccess']['name'] : '';
        // rights decide what is listed and what may be answered: anonymous visitors share one copy, signed-in users
        // have their own (an Owner limitation depends on who asks, not only on the roles)
        $user = eZUser::currentUser();
        $who = $user->isAnonymous() ? 'anon' : self::rightsKey( $user );
        $path = eZSys::cacheDirectory() . '/ezpedia-recent/' . $access . '-' . md5( $who ) . '-' . $key . '.php';

        $expiry = max( (int)eZExpiryHandler::getTimestamp( 'template-block-cache', 0 ),
                       (int)eZExpiryHandler::getTimestamp( 'global-template-block-cache', 0 ),
                       (int)eZExpiryHandler::getTimestamp( 'content-view-cache', 0 ),
                       (int)filemtime( __FILE__ ),
                       time() - self::MAX_AGE );

        $file = eZClusterFileHandler::instance( $path );
        if ( $file->exists() && $file->mtime() > $expiry )
        {
            $value = @unserialize( (string)$file->fetchContents(), array( 'allowed_classes' => false ) );
            if ( is_array( $value ) || is_int( $value ) )
                return $value;
        }
        $value = $build();
        $file->storeContents( serialize( $value ), 'ezpedia-recent', 'php' );
        return $value;
    }

    /**
     * Fetches nodes by id with their url aliases read at once; node id => node.
     */
    protected static function nodesByID( array $nodeIDs )
    {
        $nodeIDs = array_values( array_unique( array_filter( array_map( 'intval', $nodeIDs ) ) ) );
        if ( !$nodeIDs )
            return array();
        $fetched = eZContentObjectTreeNode::fetch( $nodeIDs );
        if ( $fetched instanceof eZContentObjectTreeNode )
            $fetched = array( $fetched );
        if ( !is_array( $fetched ) )
            return array();
        eZURLAliasML::primePathsForNodes( $fetched );
        $byID = array();
        foreach ( $fetched as $node )
            $byID[(int)$node->attribute( 'node_id' )] = $node;
        return $byID;
    }

    /**
     * One list (or page), built with grouped queries: the nodes, then versions, creators, linked nodes, texts.
     */
    protected static function build( $sort, $offset, $limit, array $classes = array(), $type = 'include', $rootNodeID = self::ROOT_NODE_ID )
    {
        self::$Profile = array();
        self::mark( null );
        $db = eZDB::instance();
        $nodes = eZContentObjectTreeNode::subTreeByNodeID( array( 'Offset' => $offset,
                                                                   'Limit' => $limit,
                                                                   'SortBy' => array( array( $sort, false ) ),
                                                                   'LoadDataMap' => false ) + self::treeParams( $classes, $type ),
                                                            (int)$rootNodeID );
        if ( !is_array( $nodes ) || !$nodes )
            return array();

        $items = array();
        $objectIDs = array();
        $linkIDs = array();
        $ancestorsOf = array();
        foreach ( $nodes as $node )
        {
            $object = $node->object();
            $objectID = (int)$node->attribute( 'contentobject_id' );
            $nodeID = (int)$node->attribute( 'node_id' );
            $objectIDs[$objectID] = $objectID;
            // ancestors, nearest first, without the node itself and the top node 1
            $path = array_map( 'intval', $node->pathArray() );
            // the namespace: the top level node under the root (the node itself for a namespace)
            $namespaceID = ( isset( $path[2] ) && $path[1] === self::ROOT_NODE_ID ) ? $path[2] : 0;
            array_pop( $path );
            $path = array_values( array_filter( $path, function ( $id ) { return $id > 1; } ) );
            $ancestors = array_slice( array_reverse( $path ), 0, self::ANCESTORS );
            $ancestorsOf[$nodeID] = $ancestors;
            foreach ( $ancestors as $id )
                $linkIDs[] = $id;
            $items[] = array( 'node_id' => $nodeID,
                              'object_id' => $objectID,
                              'class_identifier' => (string)$node->attribute( 'class_identifier' ),
                              'parent_node_id' => (int)$node->attribute( 'parent_node_id' ),
                              'name' => (string)$node->attribute( 'name' ),
                              'url' => (string)$node->attribute( 'url_alias' ),
                              'modified' => (int)$object->attribute( 'modified' ),
                              'published' => (int)$object->attribute( 'published' ),
                              'version' => (int)$object->attribute( 'current_version' ),
                              'can_create' => (bool)$object->attribute( 'can_create' ),
                              // owner-dependent (Owner limitations): never kept in a list shared by a role set;
                              // fetchForumThread() sets it for the posts of the page it answers
                              'can_edit' => false,
                              'namespace_node_id' => $namespaceID );
        }
        self::mark( 'nodes' );
        $idList = implode( ',', $objectIDs );

        // the version shown: the current one for "modified", the first one for "published"
        if ( $sort === 'modified' )
        {
            $pairs = array();
            foreach ( $items as $item )
                $pairs[] = '(' . $item['object_id'] . ',' . $item['version'] . ')';
            $rows = $db->arrayQuery( 'SELECT contentobject_id, version, creator_id, modified FROM ezcontentobject_version
                                      WHERE ( contentobject_id, version ) IN ( ' . implode( ',', $pairs ) . ' )' );
        }
        else
        {
            $rows = $db->arrayQuery( "SELECT v.contentobject_id, v.version, v.creator_id, v.modified FROM ezcontentobject_version v
                                      JOIN ( SELECT MIN( id ) AS id FROM ezcontentobject_version
                                             WHERE contentobject_id IN ( $idList ) GROUP BY contentobject_id ) f ON f.id = v.id" );
        }
        $versions = array();
        $creatorIDs = array();
        foreach ( is_array( $rows ) ? $rows : array() as $row )
        {
            $versions[(int)$row['contentobject_id']] = $row;
            $creatorIDs[(int)$row['creator_id']] = (int)$row['creator_id'];
        }
        self::mark( 'versions' );

        // creators: name and main node
        $creators = array();
        if ( $creatorIDs )
        {
            $rows = $db->arrayQuery( 'SELECT o.id, o.name, t.node_id FROM ezcontentobject o
                                      LEFT JOIN ezcontentobject_tree t ON t.contentobject_id = o.id AND t.node_id = t.main_node_id
                                      WHERE o.id IN ( ' . implode( ',', $creatorIDs ) . ' )' );
            foreach ( is_array( $rows ) ? $rows : array() as $row )
            {
                $creators[(int)$row['id']] = array( 'name' => (string)$row['name'], 'node_id' => (int)$row['node_id'] );
                $linkIDs[] = (int)$row['node_id'];
            }
        }
        self::mark( 'creators' );

        // the nodes linked to (ancestors, creators' main nodes) with their url aliases, then the parents' main nodes
        $linkNodes = self::nodesByID( $linkIDs );
        $mainOf = array();
        $missing = array();
        foreach ( $items as $item )
        {
            $parentID = $item['parent_node_id'];
            if ( !isset( $linkNodes[$parentID] ) )
                continue;
            $mainOf[$parentID] = (int)$linkNodes[$parentID]->attribute( 'main_node_id' );
            if ( !isset( $linkNodes[$mainOf[$parentID]] ) )
                $missing[] = $mainOf[$parentID];
        }
        if ( $missing )
            $linkNodes += self::nodesByID( $missing );
        self::mark( 'links' );

        // texts of the version shown, for classes that have them: the changelog (articles), the message (forums)
        $texts = array();
        $pairs = array();
        foreach ( $versions as $objectID => $row )
            $pairs[] = '(' . (int)$objectID . ',' . (int)$row['version'] . ')';
        if ( $pairs )
        {
            $rows = $db->arrayQuery( "SELECT a.contentobject_id, a.data_text, a.language_code, c.identifier FROM ezcontentobject_attribute a
                                      JOIN ezcontentclass_attribute c ON c.id = a.contentclassattribute_id AND c.version = 0
                                      WHERE c.identifier IN ( 'changelog', 'message' ) AND ( a.contentobject_id, a.version ) IN ( " . implode( ',', $pairs ) . ' )' );
            $prioritized = eZContentLanguage::prioritizedLanguageCodes();
            foreach ( is_array( $rows ) ? $rows : array() as $row )
            {
                $objectID = (int)$row['contentobject_id'];
                $field = $row['identifier'];
                $rank = array_search( $row['language_code'], $prioritized );
                $rank = $rank === false ? 1000 : $rank;
                if ( !isset( $texts[$objectID][$field] ) || $rank < $texts[$objectID][$field][0] )
                    $texts[$objectID][$field] = array( $rank, (string)$row['data_text'] );
            }
        }
        self::mark( 'texts' );

        foreach ( $items as $i => $item )
        {
            $parentID = $item['parent_node_id'];
            $parentNode = isset( $linkNodes[$parentID] ) ? $linkNodes[$parentID] : null;
            $parentMain = isset( $mainOf[$parentID] ) && isset( $linkNodes[$mainOf[$parentID]] ) ? $linkNodes[$mainOf[$parentID]] : $parentNode;
            $version = isset( $versions[$item['object_id']] ) ? $versions[$item['object_id']] : null;
            $creator = $version && isset( $creators[(int)$version['creator_id']] ) ? $creators[(int)$version['creator_id']] : null;
            $creatorNode = $creator && isset( $linkNodes[$creator['node_id']] ) ? $linkNodes[$creator['node_id']] : null;
            $ancestors = array();
            foreach ( $ancestorsOf[$item['node_id']] as $id )
                $ancestors[] = isset( $linkNodes[$id] )
                    ? array( 'name' => (string)$linkNodes[$id]->attribute( 'name' ), 'url' => (string)$linkNodes[$id]->attribute( 'url_alias' ) )
                    : array( 'name' => '', 'url' => '' );
            while ( count( $ancestors ) < self::ANCESTORS )
                $ancestors[] = array( 'name' => '', 'url' => '' );

            $items[$i]['parent_name'] = $parentMain ? (string)$parentMain->attribute( 'name' ) : '';
            $items[$i]['parent_url'] = $parentMain ? (string)$parentMain->attribute( 'url_alias' ) : '';
            $items[$i]['parent_object_id'] = $parentNode ? (int)$parentNode->attribute( 'contentobject_id' ) : 0;
            $items[$i]['parent_can_create'] = $parentNode ? (bool)$parentNode->attribute( 'can_create' ) : false;
            $items[$i]['ancestors'] = $ancestors;
            $items[$i]['version_modified'] = $version ? (int)$version['modified'] : $item['modified'];
            $items[$i]['creator_name'] = $creator ? $creator['name'] : '';
            $items[$i]['creator_id'] = $version ? (int)$version['creator_id'] : 0;
            $items[$i]['creator_url'] = $creatorNode ? (string)$creatorNode->attribute( 'url_alias' ) : '';
            $items[$i]['changelog'] = isset( $texts[$item['object_id']]['changelog'] ) ? $texts[$item['object_id']]['changelog'][1] : '';
            $items[$i]['message'] = isset( $texts[$item['object_id']]['message'] ) ? $texts[$item['object_id']]['message'][1] : '';
        }
        self::mark( 'assemble' );
        return $items;
    }
}
