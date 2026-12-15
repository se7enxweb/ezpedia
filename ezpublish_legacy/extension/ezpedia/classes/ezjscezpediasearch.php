<?php
/**
 * ezpediasearch::suggest: search suggestions for eZpedia's header search (ezpedia2027 design).
 *
 * /ezjscore/call/ezpediasearch::suggest::<query>?ContentType=json answers the eight best wiki pages for a query
 * of two characters or more: articles and namespaces whose name starts with the query first, then names that
 * contain it.
 *
 * Speed: the names of every wiki page the visitor may read (about a thousand) are listed once with the kernel's
 * permission-aware fetch and kept for ten minutes per siteaccess and role set; each suggestion is then a filter in
 * memory over that list (a few milliseconds).
 */
class ezjscEzpediaSearch extends ezjscServerFunctions
{
    const LIMIT = 8;
    const INDEX_TTL = 600;

    public static function suggest( $args )
    {
        $q = isset( $args[0] ) ? (string) $args[0] : '';
        if ( $q === '' && isset( $_GET['q'] ) )
        {
            $q = (string) $_GET['q'];
        }
        $q = trim( preg_replace( '/\s+/u', ' ', rawurldecode( $q ) ) );
        $q = mb_substr( $q, 0, 64 );
        if ( mb_strlen( $q ) < 2 )
        {
            return array( 'query' => $q, 'items' => array() );
        }
        $scope = self::scope();
        return array( 'query' => $q, 'items' => self::match( $q, self::index( $scope ) ) );
    }

    /** The visitor's access scope: siteaccess, roles and their limitations. */
    protected static function scope()
    {
        $user = eZUser::currentUser();
        return $GLOBALS['eZCurrentAccess']['name'] . '|' . implode( ',', $user->roleIDList() ) . '|' . implode( ',', $user->limitValueList() );
    }

    /** Every wiki page the visitor may read: array of [ title, url, namespace ]. */
    protected static function index( $scope )
    {
        return self::cache( 'i-' . md5( $scope ), self::INDEX_TTL, function () {
            $list = array();
            $offset = 0;
            do
            {
                $nodes = eZContentObjectTreeNode::subTreeByNodeID( array(
                    'ClassFilterType' => 'include',
                    'ClassFilterArray' => array( 'wiki_article', 'wiki_namespace' ),
                    'MainNodeOnly' => true,
                    'LoadDataMap' => false,
                    'SortBy' => array( 'name', true ),
                    'Offset' => $offset,
                    'Limit' => 500,
                ), 2 );
                foreach ( (array) $nodes as $node )
                {
                    $url = $node->attribute( 'url_alias' );
                    eZURI::transformURI( $url );
                    $ns = '';
                    if ( $node->attribute( 'class_identifier' ) !== 'wiki_namespace' )
                    {
                        $path = explode( '/', (string) $node->attribute( 'path_identification_string' ) );
                        $ns = count( $path ) > 1 ? $path[0] : '';
                    }
                    $list[] = array( $node->attribute( 'name' ), $url, $ns );
                }
                $offset += 500;
            } while ( is_array( $nodes ) && count( $nodes ) === 500 && $offset < 20000 );
            // namespace display names from their identifiers
            $names = array();
            foreach ( $list as $row )
            {
                if ( $row[2] === '' )
                {
                    $names[basename( $row[1] )] = $row[0];
                }
            }
            foreach ( $list as $i => $row )
            {
                if ( $row[2] !== '' )
                {
                    $list[$i][2] = isset( $names[$row[2]] ) ? $names[$row[2]] : ucfirst( str_replace( '_', ' ', $row[2] ) );
                }
            }
            return $list;
        } );
    }

    /** The best matches: names that start with the query, then names that contain it. */
    protected static function match( $q, array $index )
    {
        $lq = mb_strtolower( $q );
        $starts = array();
        $contains = array();
        foreach ( $index as $row )
        {
            $pos = mb_strpos( mb_strtolower( $row[0] ), $lq );
            if ( $pos === false )
            {
                continue;
            }
            $item = array( 'title' => $row[0], 'url' => $row[1], 'namespace' => $row[2] );
            if ( $pos === 0 )
            {
                $starts[] = $item;
            }
            else
            {
                $contains[] = $item;
            }
            if ( count( $starts ) >= self::LIMIT )
            {
                break;
            }
        }
        return array_slice( array_merge( $starts, $contains ), 0, self::LIMIT );
    }

    /** A JSON value kept in the cluster-aware cache directory for $ttl seconds. */
    protected static function cache( $key, $ttl, $build )
    {
        $file = eZSys::cacheDirectory() . '/ezpediasearch/' . substr( $key, 2, 2 ) . '/' . $key . '.json';
        $handler = eZClusterFileHandler::instance( $file );
        if ( $handler->fileExists( $file ) && ( time() - $handler->mtime() ) < $ttl )
        {
            $value = json_decode( (string) $handler->fetchContents(), true );
            if ( is_array( $value ) )
            {
                return $value;
            }
        }
        $value = $build();
        $handler->fileStoreContents( $file, json_encode( $value ), 'ezpediasearch', 'json' );
        return $value;
    }
}
