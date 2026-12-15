<?php
/**
 * ezpedia's tags (2026-12-13): the keywords of the articles' "Tags" attribute (the kernel's ezkeyword datatype) as a
 * tag cloud and as one list of articles per tag, for the module tags (/tags, /tags/tag/<slug>) and the fetch
 * functions of the module tags:
 *   fetch( 'tags', 'cloud', hash( 'limit', 0 ) )      -> array of hash( keyword, slug, count, size 1-6 ), by name
 *   fetch( 'tags', 'top', hash( 'limit', 12 ) )       -> the same, the most used first
 *   fetch( 'tags', 'articles', hash( 'slug', 'caching', 'offset', 0, 'limit', 25 ) )
 *                                                     -> hash( keyword, slug, count, items ), newest change first
 *
 * The queries are the kernel's own for keywords (content/keyword): the current version of published objects, their
 * main node, the visitor's read rights (createPermissionCheckingSQL) and hidden nodes as the siteaccess shows them.
 * A result is kept in a cache file per siteaccess and rights until content changes (the template-block expiry any
 * publish, move, hide or removal sets) or MAX_AGE seconds pass, so a page costs a file read.
 *
 * @license GNU General Public License v2.0 (or any later version)
 */

class ezpediaTagList
{
    const MAX_AGE = 3600;
    const MAX_LIMIT = 100;

    /** A tag's part of a URL: lowercase letters and digits, anything else one "-" ("legacy 4.x" -> legacy-4-x). */
    public static function slug( $keyword )
    {
        $slug = strtolower( trim( preg_replace( '~[^A-Za-z0-9]+~', '-', (string)$keyword ), '-' ) );
        return $slug !== '' ? $slug : 'tag-' . substr( md5( (string)$keyword ), 0, 8 );
    }

    public static function fetchCloud( $limit = 0 )
    {
        $tags = self::cached( 'cloud', function () { return self::buildCloud(); } );
        if ( $limit > 0 )
            $tags = array_slice( self::byCount( $tags ), 0, (int)$limit );
        return array( 'result' => $tags );
    }

    public static function fetchTop( $limit = 12 )
    {
        $tags = self::cached( 'cloud', function () { return self::buildCloud(); } );
        return array( 'result' => array_slice( self::byCount( $tags ), 0, max( 1, (int)$limit ) ) );
    }

    public static function fetchArticles( $slug, $offset = 0, $limit = 25 )
    {
        $tag = self::tagBySlug( $slug );
        if ( !$tag )
            return array( 'result' => false );
        $offset = max( 0, (int)$offset );
        $limit = min( self::MAX_LIMIT, max( 1, (int)$limit ) );
        $result = $tag + array( 'items' => array() );
        if ( $offset >= $tag['count'] )
            return array( 'result' => $result );
        $result['items'] = self::cached( 'tag-' . $tag['slug'] . '-' . $offset . '-' . $limit, function () use ( $tag, $offset, $limit )
        {
            return self::buildArticles( $tag['keyword'], $offset, $limit );
        } );
        return array( 'result' => $result );
    }

    /** The tag of a slug (keyword, slug, count, size), or null. */
    public static function tagBySlug( $slug )
    {
        $slug = strtolower( (string)$slug );
        foreach ( self::cached( 'cloud', function () { return self::buildCloud(); } ) as $tag )
            if ( $tag['slug'] === $slug )
                return $tag;
        return null;
    }

    protected static function byCount( array $tags )
    {
        usort( $tags, function ( $a, $b ) { return $b['count'] - $a['count'] ?: strcasecmp( $a['keyword'], $b['keyword'] ); } );
        return $tags;
    }

    /** FROM and WHERE of the kernel's keyword fetch: keyword -> current version -> published object -> main node. */
    protected static function sqlParts()
    {
        $limitation = false;
        $limitationList = eZContentObjectTreeNode::getLimitationList( $limitation );
        $permission = eZContentObjectTreeNode::createPermissionCheckingSQL( $limitationList );
        $from = "ezkeyword
                 INNER JOIN ezkeyword_attribute_link ON ezkeyword_attribute_link.keyword_id = ezkeyword.id
                 INNER JOIN ezcontentobject_attribute ON ezcontentobject_attribute.id = ezkeyword_attribute_link.objectattribute_id
                 INNER JOIN ezcontentobject ON ezcontentobject_attribute.version = ezcontentobject.current_version
                                           AND ezcontentobject_attribute.contentobject_id = ezcontentobject.id
                 INNER JOIN ezcontentobject_tree ON ezcontentobject_tree.contentobject_id = ezcontentobject.id
                 $permission[from]";
        $where = "ezcontentobject.status = " . eZContentObject::STATUS_PUBLISHED . "
                  AND ezcontentobject_tree.main_node_id = ezcontentobject_tree.node_id
                  " . eZContentObjectTreeNode::createShowInvisibleSQLString( true, false ) . "
                  $permission[where]";
        return array( $from, $where );
    }

    protected static function buildCloud()
    {
        $db = eZDB::instance();
        list( $from, $where ) = self::sqlParts();
        $rows = $db->arrayQuery( "SELECT ezkeyword.keyword AS keyword, COUNT( DISTINCT ezcontentobject.id ) AS n
                                  FROM $from WHERE ezkeyword.keyword <> '' AND $where
                                  GROUP BY ezkeyword.keyword" );
        // one entry per keyword whatever its case (the kernel stores "PHP" and "php" apart)
        $tags = array();
        foreach ( $rows as $row )
        {
            $slug = self::slug( $row['keyword'] );
            if ( isset( $tags[$slug] ) )
            {
                if ( (int)$row['n'] > $tags[$slug]['count'] )
                    $tags[$slug]['keyword'] = (string)$row['keyword'];
                $tags[$slug]['count'] += (int)$row['n'];
                continue;
            }
            $tags[$slug] = array( 'keyword' => (string)$row['keyword'], 'slug' => $slug, 'count' => (int)$row['n'], 'size' => 1 );
        }
        if ( !$tags )
            return array();
        // six sizes on a logarithmic scale between the rarest and the most used tag
        $counts = array_column( $tags, 'count' );
        $min = log( min( $counts ) );
        $span = max( 0.0001, log( max( $counts ) ) - $min );
        foreach ( $tags as &$tag )
            $tag['size'] = 1 + (int)round( 5 * ( log( $tag['count'] ) - $min ) / $span );
        unset( $tag );
        uasort( $tags, function ( $a, $b ) { return strcasecmp( $a['keyword'], $b['keyword'] ); } );
        return array_values( $tags );
    }

    protected static function buildArticles( $keyword, $offset, $limit )
    {
        $db = eZDB::instance();
        list( $from, $where ) = self::sqlParts();
        $rows = $db->arrayQuery( "SELECT DISTINCT ezcontentobject_tree.node_id AS node_id, ezcontentobject.modified AS modified
                                  FROM $from WHERE ezkeyword.keyword = '" . $db->escapeString( $keyword ) . "' AND $where
                                  ORDER BY ezcontentobject.modified DESC, ezcontentobject_tree.node_id DESC",
                                 array( 'offset' => (int)$offset, 'limit' => (int)$limit ) );
        $nodeIDs = array_map( 'intval', array_column( $rows, 'node_id' ) );
        $nodes = self::nodesByID( $nodeIDs );
        $parents = array();
        foreach ( $nodes as $node )
            $parents[] = (int)$node->attribute( 'parent_node_id' );
        $parents = self::nodesByID( $parents );
        // the other tags of each article, in one query
        $objectIDs = array();
        foreach ( $nodes as $node )
            $objectIDs[] = (int)$node->attribute( 'contentobject_id' );
        $tagsOf = array();
        if ( $objectIDs )
        {
            foreach ( $db->arrayQuery( "SELECT ezcontentobject.id AS oid, ezkeyword.keyword AS keyword
                                        FROM ezkeyword
                                        INNER JOIN ezkeyword_attribute_link ON ezkeyword_attribute_link.keyword_id = ezkeyword.id
                                        INNER JOIN ezcontentobject_attribute ON ezcontentobject_attribute.id = ezkeyword_attribute_link.objectattribute_id
                                        INNER JOIN ezcontentobject ON ezcontentobject_attribute.version = ezcontentobject.current_version
                                                                  AND ezcontentobject_attribute.contentobject_id = ezcontentobject.id
                                        WHERE " . $db->generateSQLINStatement( $objectIDs, 'ezcontentobject.id', false, false, 'int' ) . "
                                        ORDER BY ezkeyword.keyword" ) as $row )
            {
                $tagsOf[(int)$row['oid']][self::slug( $row['keyword'] )] = array( 'keyword' => (string)$row['keyword'], 'slug' => self::slug( $row['keyword'] ) );
            }
        }
        $items = array();
        foreach ( $nodeIDs as $id )
        {
            if ( !isset( $nodes[$id] ) )
                continue;
            $node = $nodes[$id];
            $parent = isset( $parents[(int)$node->attribute( 'parent_node_id' )] ) ? $parents[(int)$node->attribute( 'parent_node_id' )] : null;
            $oid = (int)$node->attribute( 'contentobject_id' );
            $items[] = array( 'node_id' => $id,
                              'name' => (string)$node->attribute( 'name' ),
                              'url' => (string)$node->attribute( 'url_alias' ),
                              'modified' => (int)$node->object()->attribute( 'modified' ),
                              'parent_name' => $parent && (int)$parent->attribute( 'node_id' ) > 2 ? (string)$parent->attribute( 'name' ) : '',
                              'parent_url' => $parent && (int)$parent->attribute( 'node_id' ) > 2 ? (string)$parent->attribute( 'url_alias' ) : '',
                              'tags' => isset( $tagsOf[$oid] ) ? array_values( $tagsOf[$oid] ) : array() );
        }
        return $items;
    }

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
        if ( method_exists( 'eZURLAliasML', 'primePathsForNodes' ) )
            eZURLAliasML::primePathsForNodes( $fetched );
        $byID = array();
        foreach ( $fetched as $node )
            $byID[(int)$node->attribute( 'node_id' )] = $node;
        return $byID;
    }

    /** The value of $build, kept in a cache file per siteaccess and the visitor's rights until content changes. */
    protected static function cached( $key, $build )
    {
        $access = isset( $GLOBALS['eZCurrentAccess']['name'] ) ? $GLOBALS['eZCurrentAccess']['name'] : '';
        $user = eZUser::currentUser();
        $who = $user->isAnonymous() ? 'anon' : 'user' . (int)$user->attribute( 'contentobject_id' ) . ':' . implode( ',', $user->roleIDList() );
        $path = eZSys::cacheDirectory() . '/ezpedia-tags/' . $access . '-' . md5( $who ) . '-' . $key . '.php';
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
        $file->storeContents( serialize( $value ), 'ezpedia-tags', 'php' );
        return $value;
    }
}
