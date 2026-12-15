<?php
/**
 * eZpedia's member directory (/users) and member profiles as plain data for the ezpedia2027 templates (2026-12-13):
 *
 *   fetch( 'ezpediausers', 'directory', hash( 'sort', 'active'|'newest'|'name', 'q', '', 'letter', '',
 *                                             'offset', 0, 'limit', 24 ) )
 *   -> hash( items, count (after the filter), total (all listed members), contributors, letters (letter => count) )
 *   fetch( 'ezpediausers', 'profile', hash( 'user_id', 123, 'offset', 0, 'limit', 25 ) )
 *   -> the member's directory entry plus bio, timeline (one page of their edits), timeline_count and tags;
 *      false for a member the directory does not list (disabled, hidden, not readable, anonymous)
 *
 * Privacy (owner 2026-12-13): only public profile fields are read: the name, the member's own picture, the signature
 * (as the bio), when the account was created, and what they wrote on the wiki. Never the login, email, location,
 * gender or anything else of the user account. Disabled accounts (ezuser_setting.is_enabled = 0), hidden nodes and
 * accounts in the anonymous group are left out; articles count only when the visitor may read them and they are not
 * hidden (the kernel's own permission and visibility SQL, as for the tag cloud).
 *
 * Performance: the whole directory is built with a handful of grouped queries (members, articles, edits, the linked
 * nodes with their URL aliases in one go, pictures) and kept in a cache file per siteaccess and rights until content
 * changes (the template-block expiry every publish, move, hide or removal sets) or MAX_AGE seconds pass. A page of
 * the directory is a filtered slice of it; a profile adds two queries (its timeline page and tags), cached as well.
 *
 * @license GNU General Public License v2.0 (or any later version)
 */

class ezpediaUserDirectory
{
    const USERS_ROOT_NODE_ID = 5;
    const WIKI_ROOT_NODE_ID = 2;
    const MAX_AGE = 1800;
    const MAX_LIMIT = 60;
    const LATEST = 3;
    const NAMESPACES = 4;
    const TAGS = 30;
    const AVATAR_ALIAS = 'small';
    const AVATAR_COLORS = 8;

    /** step => seconds of the last buildDirectory(), for profiling */
    public static $Profile = array();

    protected static function mark( $step )
    {
        static $last = null;
        $now = microtime( true );
        if ( $step !== null && $last !== null )
            self::$Profile[$step] = round( $now - $last, 4 );
        $last = $now;
    }

    /**
     * Fetch function: one page of the directory.
     */
    public static function fetchDirectory( $sort = 'active', $q = '', $letter = '', $offset = 0, $limit = 24 )
    {
        $sort = in_array( $sort, array( 'active', 'newest', 'name' ), true ) ? $sort : 'active';
        $offset = max( 0, (int)$offset );
        $limit = min( self::MAX_LIMIT, max( 1, (int)$limit ) );
        $q = self::cleanQuery( $q );
        $letter = self::cleanLetter( $letter );

        $all = self::cached( 'directory', function () { return self::buildDirectory(); } );
        $members = $all['members'];

        $letters = array();
        foreach ( $members as $m )
            $letters[$m['letter']] = isset( $letters[$m['letter']] ) ? $letters[$m['letter']] + 1 : 1;
        ksort( $letters );
        if ( isset( $letters['#'] ) )
        {
            $other = $letters['#'];
            unset( $letters['#'] );
            $letters['#'] = $other;
        }

        if ( $q !== '' || $letter !== '' )
        {
            $members = array_values( array_filter( $members, function ( $m ) use ( $q, $letter )
            {
                if ( $letter !== '' && $m['letter'] !== $letter )
                    return false;
                return $q === '' || mb_stripos( $m['name'], $q, 0, 'UTF-8' ) !== false;
            } ) );
        }

        usort( $members, function ( $a, $b ) use ( $sort )
        {
            if ( $sort === 'newest' )
                return $b['since'] - $a['since'] ?: $b['user_id'] - $a['user_id'];
            if ( $sort === 'name' )
                return strcasecmp( $a['sort_name'], $b['sort_name'] ) ?: $a['user_id'] - $b['user_id'];
            return $b['edits'] - $a['edits'] ?: $b['articles'] - $a['articles'] ?: $b['last_edit'] - $a['last_edit'] ?: $a['user_id'] - $b['user_id'];
        } );

        return array( 'result' => array( 'items' => array_slice( $members, $offset, $limit ),
                                         'count' => count( $members ),
                                         'total' => count( $all['members'] ),
                                         'contributors' => $all['contributors'],
                                         'letters' => $letters,
                                         'sort' => $sort,
                                         'q' => $q,
                                         'letter' => $letter,
                                         'offset' => $offset,
                                         'limit' => $limit ) );
    }

    /**
     * Fetch function: one member's profile, or false when the directory does not list them.
     */
    public static function fetchProfile( $userID, $offset = 0, $limit = 25 )
    {
        $userID = (int)$userID;
        $offset = max( 0, (int)$offset );
        $limit = min( self::MAX_LIMIT, max( 1, (int)$limit ) );
        $all = self::cached( 'directory', function () { return self::buildDirectory(); } );
        $member = null;
        foreach ( $all['members'] as $m )
            if ( $m['user_id'] === $userID )
                $member = $m;
        if ( !$member )
            return array( 'result' => false );

        $extra = self::cached( 'profile-' . $userID . '-' . $offset . '-' . $limit, function () use ( $member, $offset, $limit )
        {
            return self::buildProfile( $member, $offset, $limit );
        } );
        return array( 'result' => $member + $extra + array( 'offset' => $offset, 'limit' => $limit ) );
    }

    /** A search term from a view parameter: plain text, at most 60 characters. */
    public static function cleanQuery( $q )
    {
        $q = trim( preg_replace( '~[\x00-\x1f<>"\'`\\\\/]+~u', ' ', rawurldecode( (string)$q ) ) );
        $q = preg_replace( '~\s+~u', ' ', $q );
        return mb_substr( $q, 0, 60, 'UTF-8' );
    }

    /** A letter view parameter: a-z or "#" ("0" in the URL stands for "#"), lowercase; '' for anything else. */
    public static function cleanLetter( $letter )
    {
        $letter = strtolower( trim( (string)$letter ) );
        if ( $letter === '0' || $letter === '#' )
            return '#';
        return preg_match( '/^[a-z]$/', $letter ) ? $letter : '';
    }

    /** Up to two initials of a name, uppercase. */
    public static function initials( $name )
    {
        $parts = preg_split( '~[\s._-]+~u', trim( (string)$name ), -1, PREG_SPLIT_NO_EMPTY );
        $initials = $parts ? mb_substr( $parts[0], 0, 1, 'UTF-8' ) : '';
        if ( count( $parts ) > 1 )
            $initials .= mb_substr( end( $parts ), 0, 1, 'UTF-8' );
        $initials = mb_strtoupper( $initials, 'UTF-8' );
        return $initials !== '' ? $initials : '?';
    }

    /** The FROM and WHERE parts the kernel adds for the visitor's read rights and hidden nodes. */
    protected static function accessSQL()
    {
        $limitation = false;
        $limitationList = eZContentObjectTreeNode::getLimitationList( $limitation );
        $permission = eZContentObjectTreeNode::createPermissionCheckingSQL( $limitationList );
        $visibility = eZContentObjectTreeNode::createShowInvisibleSQLString( true, false );
        return array( $permission['from'], $visibility . ' ' . $permission['where'] );
    }

    protected static function classID( $identifier )
    {
        $class = eZContentClass::fetchByIdentifier( $identifier );
        return $class ? (int)$class->attribute( 'id' ) : 0;
    }

    /**
     * The whole directory: every listed member with name, URL, picture, member since, article and edit counts,
     * latest contributions and namespaces.
     */
    protected static function buildDirectory()
    {
        self::$Profile = array();
        self::mark( null );
        $db = eZDB::instance();
        list( $accessFrom, $accessWhere ) = self::accessSQL();
        $userClassID = self::classID( 'user' );
        $articleClassID = self::classID( 'wiki_article' );
        $anonymousID = (int)eZINI::instance()->variable( 'UserSettings', 'AnonymousUserID' );
        $published = eZContentObject::STATUS_PUBLISHED;

        // the groups that hold the anonymous user are not a part of the directory
        $excludePaths = array();
        foreach ( $db->arrayQuery( "SELECT p.path_string FROM ezcontentobject_tree t
                                    JOIN ezcontentobject_tree p ON p.node_id = t.parent_node_id
                                    WHERE t.contentobject_id = $anonymousID" ) as $row )
            $excludePaths[] = "ezcontentobject_tree.path_string NOT LIKE '" . $db->escapeString( $row['path_string'] ) . "%'";

        // 1. members: enabled user accounts under /users, main node, visible and readable
        $rows = $db->arrayQuery( "SELECT DISTINCT ezcontentobject.id AS id, ezcontentobject.name AS name, ezcontentobject.published AS published,
                                         ezcontentobject.current_version AS version, ezcontentobject_tree.node_id AS node_id
                                  FROM ezcontentobject_tree
                                  INNER JOIN ezcontentobject ON ezcontentobject.id = ezcontentobject_tree.contentobject_id
                                  INNER JOIN ezuser_setting ON ezuser_setting.user_id = ezcontentobject.id AND ezuser_setting.is_enabled = 1
                                  $accessFrom
                                  WHERE ezcontentobject.contentclass_id = $userClassID
                                    AND ezcontentobject.status = $published
                                    AND ezcontentobject.id <> $anonymousID
                                    AND ezcontentobject_tree.node_id = ezcontentobject_tree.main_node_id
                                    AND ezcontentobject_tree.path_string LIKE '/1/" . self::USERS_ROOT_NODE_ID . "/%'
                                    " . ( $excludePaths ? 'AND ' . implode( ' AND ', $excludePaths ) : '' ) . "
                                    $accessWhere" );
        $members = array();
        foreach ( is_array( $rows ) ? $rows : array() as $row )
        {
            $name = trim( (string)$row['name'] );
            if ( $name === '' )
                continue;
            $id = (int)$row['id'];
            $first = mb_strtolower( mb_substr( $name, 0, 1, 'UTF-8' ), 'UTF-8' );
            $members[$id] = array( 'user_id' => $id,
                                   'node_id' => (int)$row['node_id'],
                                   'version' => (int)$row['version'],
                                   'name' => $name,
                                   'sort_name' => mb_strtolower( $name, 'UTF-8' ),
                                   'letter' => preg_match( '/^[a-z]$/', $first ) ? $first : '#',
                                   'initials' => self::initials( $name ),
                                   'color' => 1 + ( crc32( (string)$id ) % self::AVATAR_COLORS ),
                                   'url' => '',
                                   'image' => '',
                                   'image_width' => 0,
                                   'image_height' => 0,
                                   'since' => (int)$row['published'],
                                   'articles' => 0,
                                   'edits' => 0,
                                   'edited_articles' => 0,
                                   'last_edit' => 0,
                                   'latest' => array(),
                                   'namespaces' => array() );
        }
        self::mark( 'members' );
        if ( !$members )
            return array( 'members' => array(), 'contributors' => 0 );

        // 2. articles they own and the versions they made, per member and article, readable and visible only
        $ownRows = $db->arrayQuery( "SELECT ezcontentobject.owner_id AS owner_id, COUNT( DISTINCT ezcontentobject.id ) AS n
                                     FROM ezcontentobject_tree
                                     INNER JOIN ezcontentobject ON ezcontentobject.id = ezcontentobject_tree.contentobject_id
                                     $accessFrom
                                     WHERE ezcontentobject.contentclass_id = $articleClassID
                                       AND ezcontentobject.status = $published
                                       AND ezcontentobject_tree.node_id = ezcontentobject_tree.main_node_id
                                       $accessWhere
                                     GROUP BY ezcontentobject.owner_id" );
        foreach ( is_array( $ownRows ) ? $ownRows : array() as $row )
            if ( isset( $members[(int)$row['owner_id']] ) )
                $members[(int)$row['owner_id']]['articles'] = (int)$row['n'];
        self::mark( 'owned' );

        $editRows = $db->arrayQuery( "SELECT v.creator_id AS creator_id, ezcontentobject.id AS object_id, ezcontentobject_tree.node_id AS node_id,
                                             ezcontentobject_tree.path_string AS path_string, COUNT( * ) AS n, MAX( v.modified ) AS last
                                      FROM ezcontentobject_version v
                                      INNER JOIN ezcontentobject ON ezcontentobject.id = v.contentobject_id
                                      INNER JOIN ezcontentobject_tree ON ezcontentobject_tree.contentobject_id = ezcontentobject.id
                                      $accessFrom
                                      WHERE v.status IN ( " . eZContentObjectVersion::STATUS_PUBLISHED . ', ' . eZContentObjectVersion::STATUS_ARCHIVED . " )
                                        AND ezcontentobject.contentclass_id = $articleClassID
                                        AND ezcontentobject.status = $published
                                        AND ezcontentobject_tree.node_id = ezcontentobject_tree.main_node_id
                                        $accessWhere
                                      GROUP BY v.creator_id, ezcontentobject.id, ezcontentobject_tree.node_id, ezcontentobject_tree.path_string" );
        $byMember = array();
        foreach ( is_array( $editRows ) ? $editRows : array() as $row )
        {
            $id = (int)$row['creator_id'];
            if ( !isset( $members[$id] ) )
                continue;
            $path = array_values( array_filter( explode( '/', (string)$row['path_string'] ), 'strlen' ) );
            $byMember[$id][] = array( 'node_id' => (int)$row['node_id'],
                                      'n' => (int)$row['n'],
                                      'last' => (int)$row['last'],
                                      'ns' => isset( $path[2] ) && (int)$path[1] === self::WIKI_ROOT_NODE_ID ? (int)$path[2] : 0 );
        }

        self::mark( 'edits' );

        // 3. the nodes to link to: latest contributions and namespaces, with their URL aliases read at once
        $wanted = array();
        foreach ( $byMember as $id => $list )
        {
            usort( $list, function ( $a, $b ) { return $b['last'] - $a['last'] ?: $b['node_id'] - $a['node_id']; } );
            $byMember[$id] = $list;
            foreach ( array_slice( $list, 0, self::LATEST ) as $item )
                $wanted[] = $item['node_id'];
            foreach ( $list as $item )
                if ( $item['ns'] )
                    $wanted[] = $item['ns'];
        }
        $memberNodes = array();
        foreach ( $members as $m )
            $memberNodes[] = $m['node_id'];
        $nodes = self::nodesByID( array_merge( $wanted, $memberNodes ) );
        self::mark( 'nodes' );

        foreach ( $members as $id => $m )
        {
            if ( isset( $nodes[$m['node_id']] ) )
                $members[$id]['url'] = (string)$nodes[$m['node_id']]->attribute( 'url_alias' );
            if ( !isset( $byMember[$id] ) )
                continue;
            $edits = 0;
            $ns = array();
            foreach ( $byMember[$id] as $item )
            {
                $edits += $item['n'];
                if ( $item['ns'] && isset( $nodes[$item['ns']] ) )
                {
                    if ( !isset( $ns[$item['ns']] ) )
                        $ns[$item['ns']] = self::namespaceEntry( $nodes[$item['ns']] ) + array( 'count' => 0 );
                    $ns[$item['ns']]['count'] += $item['n'];
                }
            }
            usort( $ns, function ( $a, $b ) { return $b['count'] - $a['count'] ?: strcasecmp( $a['name'], $b['name'] ); } );
            $latest = array();
            foreach ( array_slice( $byMember[$id], 0, self::LATEST ) as $item )
            {
                if ( !isset( $nodes[$item['node_id']] ) )
                    continue;
                $node = $nodes[$item['node_id']];
                $nsEntry = $item['ns'] && isset( $nodes[$item['ns']] ) ? self::namespaceEntry( $nodes[$item['ns']] ) : array( 'key' => 'default', 'name' => '', 'url' => '' );
                $latest[] = array( 'name' => (string)$node->attribute( 'name' ),
                                   'url' => (string)$node->attribute( 'url_alias' ),
                                   'modified' => $item['last'],
                                   'ns_key' => $nsEntry['key'],
                                   'ns_name' => $nsEntry['name'] );
            }
            $members[$id]['edits'] = $edits;
            $members[$id]['edited_articles'] = count( $byMember[$id] );
            $members[$id]['last_edit'] = $byMember[$id][0]['last'];
            $members[$id]['latest'] = $latest;
            $members[$id]['namespaces_all'] = $ns;
            $members[$id]['namespaces'] = array_slice( $ns, 0, self::NAMESPACES );
        }

        // 4. pictures: the member's own image attribute of the current version, when it holds a file. The alias is
        //    read from the attribute's XML when it was made before (no query, no file check); only a missing alias
        //    goes through the kernel's handler, which makes it once.
        $imageRows = $db->arrayQuery( "SELECT a.id, a.version, a.contentobject_id, a.data_text FROM ezcontentobject_attribute a
                                       JOIN ezcontentclass_attribute c ON c.id = a.contentclassattribute_id AND c.version = 0 AND c.identifier = 'image'
                                       JOIN ezcontentobject o ON o.id = a.contentobject_id AND o.current_version = a.version
                                       WHERE o.contentclass_id = $userClassID AND a.data_type_string = 'ezimage'
                                         AND " . $db->generateSQLINStatement( array_keys( $members ), 'a.contentobject_id', false, false, 'int' ) . "
                                         AND a.data_text LIKE '%filename=\"%' AND a.data_text NOT LIKE '%filename=\"\"%'" );
        foreach ( is_array( $imageRows ) ? $imageRows : array() as $row )
        {
            $id = (int)$row['contentobject_id'];
            if ( !isset( $members[$id] ) )
                continue;
            $alias = self::aliasFromXML( (string)$row['data_text'], self::AVATAR_ALIAS );
            if ( !$alias )
            {
                $attribute = eZContentObjectAttribute::fetch( (int)$row['id'], (int)$row['version'] );
                if ( !$attribute || !$attribute->attribute( 'has_content' ) )
                    continue;
                $alias = $attribute->content()->imageAlias( self::AVATAR_ALIAS );
            }
            if ( is_array( $alias ) && !empty( $alias['url'] ) )
            {
                $members[$id]['image'] = '/' . ltrim( (string)$alias['url'], '/' );
                $members[$id]['image_width'] = (int)$alias['width'];
                $members[$id]['image_height'] = (int)$alias['height'];
            }
        }

        self::mark( 'pictures' );
        $contributors = 0;
        foreach ( $members as $id => $m )
        {
            if ( $m['edits'] > 0 )
                $contributors++;
            if ( !isset( $members[$id]['namespaces_all'] ) )
                $members[$id]['namespaces_all'] = array();
        }
        return array( 'members' => array_values( $members ), 'contributors' => $contributors );
    }

    /** One page of a member's timeline (their edits, newest first), their bio and their tags. */
    protected static function buildProfile( array $member, $offset, $limit )
    {
        $db = eZDB::instance();
        list( $accessFrom, $accessWhere ) = self::accessSQL();
        $articleClassID = self::classID( 'wiki_article' );
        $published = eZContentObject::STATUS_PUBLISHED;
        $userID = (int)$member['user_id'];

        // the bio: the signature of the member's current version, plain text
        $bio = '';
        $rows = $db->arrayQuery( "SELECT a.data_text FROM ezcontentobject_attribute a
                                  JOIN ezcontentclass_attribute c ON c.id = a.contentclassattribute_id AND c.version = 0 AND c.identifier = 'signature'
                                  WHERE a.contentobject_id = $userID AND a.version = " . (int)$member['version'] );
        if ( $rows )
            $bio = trim( strip_tags( (string)$rows[0]['data_text'] ) );

        $from = "ezcontentobject_version v
                 INNER JOIN ezcontentobject ON ezcontentobject.id = v.contentobject_id
                 INNER JOIN ezcontentobject_tree ON ezcontentobject_tree.contentobject_id = ezcontentobject.id
                 $accessFrom";
        $where = "v.creator_id = $userID
                  AND v.status IN ( " . eZContentObjectVersion::STATUS_PUBLISHED . ', ' . eZContentObjectVersion::STATUS_ARCHIVED . " )
                  AND ezcontentobject.contentclass_id = $articleClassID
                  AND ezcontentobject.status = $published
                  AND ezcontentobject_tree.node_id = ezcontentobject_tree.main_node_id
                  $accessWhere";
        $rows = $db->arrayQuery( "SELECT DISTINCT v.contentobject_id AS object_id, v.version AS version, v.modified AS modified,
                                         ezcontentobject_tree.node_id AS node_id, ezcontentobject_tree.path_string AS path_string
                                  FROM $from WHERE $where
                                  ORDER BY v.modified DESC, v.contentobject_id DESC, v.version DESC",
                                 array( 'offset' => (int)$offset, 'limit' => (int)$limit ) );
        $rows = is_array( $rows ) ? $rows : array();

        $nodeIDs = array();
        $pairs = array();
        foreach ( $rows as $row )
        {
            $nodeIDs[] = (int)$row['node_id'];
            $path = array_values( array_filter( explode( '/', (string)$row['path_string'] ), 'strlen' ) );
            if ( isset( $path[2] ) && (int)$path[1] === self::WIKI_ROOT_NODE_ID )
                $nodeIDs[] = (int)$path[2];
            $pairs[] = '(' . (int)$row['object_id'] . ',' . (int)$row['version'] . ')';
        }
        $nodes = self::nodesByID( $nodeIDs );

        // the change notes of these versions, in one query
        $notes = array();
        if ( $pairs )
        {
            foreach ( $db->arrayQuery( "SELECT a.contentobject_id, a.version, a.data_text FROM ezcontentobject_attribute a
                                        JOIN ezcontentclass_attribute c ON c.id = a.contentclassattribute_id AND c.version = 0 AND c.identifier = 'changelog'
                                        WHERE ( a.contentobject_id, a.version ) IN ( " . implode( ',', $pairs ) . ' )' ) as $row )
                $notes[(int)$row['contentobject_id'] . '-' . (int)$row['version']] = trim( strip_tags( (string)$row['data_text'] ) );
        }

        $timeline = array();
        foreach ( $rows as $row )
        {
            $nodeID = (int)$row['node_id'];
            if ( !isset( $nodes[$nodeID] ) )
                continue;
            $path = array_values( array_filter( explode( '/', (string)$row['path_string'] ), 'strlen' ) );
            $nsID = isset( $path[2] ) && (int)$path[1] === self::WIKI_ROOT_NODE_ID ? (int)$path[2] : 0;
            $ns = $nsID && isset( $nodes[$nsID] ) ? self::namespaceEntry( $nodes[$nsID] ) : array( 'key' => 'default', 'name' => '', 'url' => '' );
            $key = (int)$row['object_id'] . '-' . (int)$row['version'];
            $timeline[] = array( 'name' => (string)$nodes[$nodeID]->attribute( 'name' ),
                                 'url' => (string)$nodes[$nodeID]->attribute( 'url_alias' ),
                                 'object_id' => (int)$row['object_id'],
                                 'version' => (int)$row['version'],
                                 'created' => (int)$row['version'] === 1,
                                 'modified' => (int)$row['modified'],
                                 'month' => date( 'Y-m', (int)$row['modified'] ),
                                 'note' => isset( $notes[$key] ) ? $notes[$key] : '',
                                 'ns_key' => $ns['key'],
                                 'ns_name' => $ns['name'],
                                 'ns_url' => $ns['url'] );
        }

        // tags of the articles they edited (current version keywords), most used first
        $tags = array();
        $rows = $db->arrayQuery( "SELECT ezkeyword.keyword AS keyword, COUNT( DISTINCT ezcontentobject.id ) AS n
                                  FROM ezkeyword
                                  INNER JOIN ezkeyword_attribute_link ON ezkeyword_attribute_link.keyword_id = ezkeyword.id
                                  INNER JOIN ezcontentobject_attribute ON ezcontentobject_attribute.id = ezkeyword_attribute_link.objectattribute_id
                                  INNER JOIN ezcontentobject ON ezcontentobject_attribute.version = ezcontentobject.current_version
                                                            AND ezcontentobject_attribute.contentobject_id = ezcontentobject.id
                                  INNER JOIN ezcontentobject_tree ON ezcontentobject_tree.contentobject_id = ezcontentobject.id
                                  $accessFrom
                                  WHERE ezkeyword.keyword <> ''
                                    AND ezcontentobject.status = $published
                                    AND ezcontentobject_tree.node_id = ezcontentobject_tree.main_node_id
                                    AND ezcontentobject.id IN ( SELECT DISTINCT contentobject_id FROM ezcontentobject_version
                                                                WHERE creator_id = $userID AND status IN ( " . eZContentObjectVersion::STATUS_PUBLISHED . ', ' . eZContentObjectVersion::STATUS_ARCHIVED . " ) )
                                    $accessWhere
                                  GROUP BY ezkeyword.keyword" );
        foreach ( is_array( $rows ) ? $rows : array() as $row )
        {
            $slug = class_exists( 'ezpediaTagList' ) ? ezpediaTagList::slug( $row['keyword'] ) : strtolower( preg_replace( '~[^A-Za-z0-9]+~', '-', $row['keyword'] ) );
            if ( isset( $tags[$slug] ) )
            {
                $tags[$slug]['count'] += (int)$row['n'];
                continue;
            }
            $tags[$slug] = array( 'keyword' => (string)$row['keyword'], 'slug' => $slug, 'count' => (int)$row['n'] );
        }
        usort( $tags, function ( $a, $b ) { return $b['count'] - $a['count'] ?: strcasecmp( $a['keyword'], $b['keyword'] ); } );

        return array( 'bio' => $bio,
                      'timeline' => $timeline,
                      'timeline_count' => (int)$member['edits'],
                      'tags' => array_slice( $tags, 0, self::TAGS ) );
    }

    /** An image alias (url, width, height) from an ezimage attribute's XML, or null when it was not made yet. */
    protected static function aliasFromXML( $xml, $aliasName )
    {
        if ( $xml === '' || strpos( $xml, 'name="' . $aliasName . '"' ) === false )
            return null;
        $previous = libxml_use_internal_errors( true );
        $doc = simplexml_load_string( $xml );
        libxml_use_internal_errors( $previous );
        if ( !$doc )
            return null;
        foreach ( $doc->xpath( '//alias' ) ?: array() as $alias )
            if ( (string)$alias['name'] === $aliasName && (string)$alias['url'] !== '' && (int)$alias['is_valid'] !== 0 )
                return array( 'url' => (string)$alias['url'], 'width' => (int)$alias['width'], 'height' => (int)$alias['height'] );
        return null;
    }

    /** A namespace node as key (its URL name, for the icon and color), name and URL. */
    protected static function namespaceEntry( eZContentObjectTreeNode $node )
    {
        $url = (string)$node->attribute( 'url_alias' );
        $parts = explode( '/', $url );
        return array( 'key' => strtolower( (string)end( $parts ) ), 'name' => (string)$node->attribute( 'name' ), 'url' => $url );
    }

    /** Nodes by id with their URL aliases read at once; node id => node. */
    protected static function nodesByID( array $nodeIDs )
    {
        $nodeIDs = array_values( array_unique( array_filter( array_map( 'intval', $nodeIDs ) ) ) );
        if ( !$nodeIDs )
            return array();
        $byID = array();
        foreach ( array_chunk( $nodeIDs, 500 ) as $chunk )
        {
            $fetched = eZContentObjectTreeNode::fetch( $chunk );
            if ( $fetched instanceof eZContentObjectTreeNode )
                $fetched = array( $fetched );
            if ( !is_array( $fetched ) )
                continue;
            if ( method_exists( 'eZURLAliasML', 'primePathsForNodes' ) )
                eZURLAliasML::primePathsForNodes( $fetched );
            foreach ( $fetched as $node )
                $byID[(int)$node->attribute( 'node_id' )] = $node;
        }
        return $byID;
    }

    /** The value of $build, kept in a cache file per siteaccess and the visitor's rights until content changes. */
    protected static function cached( $key, $build )
    {
        $access = isset( $GLOBALS['eZCurrentAccess']['name'] ) ? $GLOBALS['eZCurrentAccess']['name'] : '';
        $user = eZUser::currentUser();
        $who = $user->isAnonymous() ? 'anon' : 'user' . (int)$user->attribute( 'contentobject_id' ) . ':' . implode( ',', $user->roleIDList() );
        $path = eZSys::cacheDirectory() . '/ezpedia-users/' . $access . '-' . md5( $who ) . '-' . $key . '.php';
        $expiry = max( (int)eZExpiryHandler::getTimestamp( 'template-block-cache', 0 ),
                       (int)eZExpiryHandler::getTimestamp( 'global-template-block-cache', 0 ),
                       (int)eZExpiryHandler::getTimestamp( 'content-view-cache', 0 ),
                       (int)filemtime( __FILE__ ),
                       time() - self::MAX_AGE );
        $file = eZClusterFileHandler::instance( $path );
        if ( $file->exists() && $file->mtime() > $expiry )
        {
            $value = @unserialize( (string)$file->fetchContents(), array( 'allowed_classes' => false ) );
            if ( is_array( $value ) )
                return $value;
        }
        $value = $build();
        $file->storeContents( serialize( $value ), 'ezpedia-users', 'php' );
        return $value;
    }
}
