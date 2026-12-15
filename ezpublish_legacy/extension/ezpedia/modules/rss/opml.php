<?php
/**
 * rss/opml (clean URL /opml, a global URL alias): every feed of eZpedia as one OPML 2.0 document, for feed readers
 * to subscribe to all of them at once (2026-12-13).
 *
 * Built from the RSS exports themselves (ezpediaRSSFunctionCollection::fetchList(), the list the page heads link), so
 * a new export shows here without a code change. Each feed is listed at the address the page heads give it:
 * rss/updated/<name> and rss/updated/<name>/atom for the "updated pages" feeds (ezpediaRSSExport::updatedFeedNames()),
 * rss/feed/<name> and rss/feed/<name>-atom (the kernel Atom export) for the others. Grouped: Site, Namespaces (an
 * export whose name is the address of the namespace it reads), Discussions (an export of forum classes), Development
 * (the external feeds below). Every address is absolute, on the host and siteaccess that serve the request.
 *
 * Why not a kernel OPML export (rss_version OPML, eZRSSExportOPMLItem rows): its addresses are written for one fixed
 * site URL and only as rss/feed/<name>; eZpedia answers on two hosts and lists rss/updated feeds and an external feed.
 * The document follows the kernel writer (eZRSSExport::generateOPML()): DOM, OPML 2.0 head, eZRSSExport::opmlDate().
 *
 * Cached per host and siteaccess in var/<site>/cache/rss, keyed by a signature of the exports (count, newest
 * modification) and the code, so an export that is added, changed or switched off shows at once; [RSSSettings]
 * CacheTime is the longest a copy is kept otherwise. ETag/Last-Modified answer conditional GETs with a 304.
 *
 * @license GNU General Public License v2.0 (or any later version)
 */

$Module = $Params['Module'];

// Feeds that are not RSS exports of this site, by group: the "Recent development activity" tab of the main page
// (parts/recent_activity.tpl) reads the first.
$externalFeeds = array(
    'Development' => array(
        array( 'text' => 'Exponential commits on GitHub',
               'xmlUrl' => 'https://github.com/se7enxweb/exponential/commits/main.atom',
               'htmlUrl' => 'https://github.com/se7enxweb/exponential/commits/main',
               'version' => 'ATOM' ) ) );
// Where a Site feed's readers land when no namespace has the feed's name
$siteFeedPages = array( 'all' => 'new', 'main' => '', 'changelog' => 'updated' );
$groupOrder = array( 'Site', 'Namespaces', 'Discussions', 'Development' );

$config = eZINI::instance( 'site.ini' );
$cacheTime = $config->hasVariable( 'RSSSettings', 'CacheTime' ) ? (int)$config->variable( 'RSSSettings', 'CacheTime' ) : 1800;
$maxAge = $config->hasVariable( 'RSSSettings', 'UpdatedFeedMaxAge' ) && trim( (string)$config->variable( 'RSSSettings', 'UpdatedFeedMaxAge' ) ) !== ''
          ? (int)$config->variable( 'RSSSettings', 'UpdatedFeedMaxAge' ) : 300;

// the base of every address: this request's scheme and host, then the siteaccess path (/en)
$siteBase = '';
eZURI::transformURI( $siteBase, false, 'full' );
$siteBase = rtrim( $siteBase, '/' );
if ( strpos( $siteBase, 'http://' ) === 0 && eZSys::isSSLNow() )
    $siteBase = 'https://' . substr( $siteBase, 7 );

$db = eZDB::instance();
$rows = $db->arrayQuery( 'SELECT COUNT( * ) AS n, MAX( modified ) AS modified, MIN( created ) AS created, SUM( active ) AS active
                          FROM ezrss_export WHERE status = ' . eZRSSExport::STATUS_VALID );
$created = isset( $rows[0] ) ? (int)$rows[0]['created'] : 0;
$modified = isset( $rows[0] ) ? (int)$rows[0]['modified'] : 0;
$codeTime = max( (int)filemtime( __FILE__ ), (int)filemtime( __DIR__ . '/../../classes/ezpediarssexport.php' ) );
$cacheKey = md5( json_encode( isset( $rows[0] ) ? $rows[0] : array() ) . '|' . $siteBase . '|' . $codeTime );
$lastModified = max( $modified, $codeTime );

$opml = null;
$cacheFile = null;
$cacheFilePath = eZSys::cacheDirectory() . '/rss/ezpedia-opml-' . md5( $siteBase . '|' . $GLOBALS['eZCurrentAccess']['name'] ) . '.xml';
if ( $cacheTime > 0 )
{
    $cacheFile = eZClusterFileHandler::instance( $cacheFilePath );
    if ( $cacheFile->exists() && ( time() - $cacheFile->mtime() ) <= $cacheTime )
    {
        $stored = (string)$cacheFile->fetchContents();
        $newline = strpos( $stored, "\n" );
        if ( $newline !== false && substr( $stored, 0, $newline ) === $cacheKey )
            $opml = substr( $stored, $newline + 1 );
    }
}

if ( $opml === null || trim( $opml ) === '' )
{
    $exports = array();
    $collection = new ezpediaRSSFunctionCollection();
    $result = $collection->fetchList();
    foreach ( $result['result'] as $export )
        $exports[$export->attribute( 'access_url' )] = $export;

    $updatedNames = ezpediaRSSExport::updatedFeedNames();
    $groups = array_fill_keys( $groupOrder, array() );
    foreach ( $exports as $name => $export )
    {
        if ( $export->attribute( 'rss_version' ) === 'ATOM' )
            continue;   // listed beside its RSS twin
        $sourceNodes = array();
        $group = 'Site';
        foreach ( (array)$export->attribute( 'item_list' ) as $item )
        {
            $sourceNodes[] = (int)$item->attribute( 'source_node_id' );
            $class = eZContentClass::fetch( $item->attribute( 'class_id' ) );
            if ( $class && strpos( $class->attribute( 'identifier' ), 'forum' ) === 0 )
                $group = 'Discussions';
        }
        $page = eZContentObjectTreeNode::fetchByURLPath( $name );
        $pageURL = isset( $siteFeedPages[$name] ) ? $siteFeedPages[$name] : '';
        $sortKey = 0;
        if ( $page instanceof eZContentObjectTreeNode )
        {
            $pageURL = $page->attribute( 'url_alias' );
            $sortKey = (int)$page->attribute( 'priority' );
            if ( $group === 'Site' && $page->attribute( 'class_identifier' ) === 'wiki_namespace'
                 && in_array( (int)$page->attribute( 'node_id' ), $sourceNodes, true ) )
                $group = 'Namespaces';
        }
        $htmlUrl = $siteBase . '/' . ltrim( $pageURL, '/' );
        $title = (string)$export->attribute( 'title' );
        $description = trim( (string)$export->attribute( 'description' ) );
        if ( in_array( $name, $updatedNames, true ) )
        {
            $rss = 'rss/updated/' . $name;
            $atom = 'rss/updated/' . $name . '/atom';
        }
        else
        {
            $rss = 'rss/feed/' . $name;
            $atom = isset( $exports[$name . '-atom'] ) ? 'rss/feed/' . $name . '-atom' : null;
        }
        $entry = array( 'sort' => array( $sortKey, $title ), 'feeds' => array() );
        $entry['feeds'][] = array( 'text' => $title, 'description' => $description, 'xmlUrl' => $siteBase . '/' . $rss,
                                   'htmlUrl' => $htmlUrl, 'version' => 'RSS2' );
        if ( $atom )
            $entry['feeds'][] = array( 'text' => $title . ' (Atom)', 'description' => $description, 'xmlUrl' => $siteBase . '/' . $atom,
                                       'htmlUrl' => $htmlUrl, 'version' => 'ATOM' );
        $groups[$group][] = $entry;
    }
    // Site: in the order of $siteFeedPages after "updated"; the others by their place in the menu (node priority)
    $siteOrder = array_merge( array( 'updated' ), array_keys( $siteFeedPages ) );
    foreach ( $groups as $groupName => &$entries )
    {
        usort( $entries, function ( $a, $b ) { return $a['sort'] <=> $b['sort']; } );
    }
    unset( $entries );
    usort( $groups['Site'], function ( $a, $b ) use ( $siteOrder )
    {
        $pa = array_search( preg_replace( '#^.*/rss/(?:updated|feed)/([^/]+)$#', '$1', $a['feeds'][0]['xmlUrl'] ), $siteOrder, true );
        $pb = array_search( preg_replace( '#^.*/rss/(?:updated|feed)/([^/]+)$#', '$1', $b['feeds'][0]['xmlUrl'] ), $siteOrder, true );
        return ( $pa === false ? 99 : $pa ) <=> ( $pb === false ? 99 : $pb ) ?: strcmp( $a['feeds'][0]['text'], $b['feeds'][0]['text'] );
    } );
    foreach ( $externalFeeds as $groupName => $feeds )
        foreach ( $feeds as $feed )
            $groups[$groupName][] = array( 'sort' => array( 0, $feed['text'] ), 'feeds' => array( $feed ) );

    $doc = new DOMDocument( '1.0', 'utf-8' );
    $doc->formatOutput = true;
    $root = $doc->createElement( 'opml' );
    $root->setAttribute( 'version', '2.0' );
    $doc->appendChild( $root );
    $head = $doc->createElement( 'head' );
    $root->appendChild( $head );
    foreach ( array( 'title' => 'eZpedia feeds',
                     'dateCreated' => eZRSSExport::opmlDate( $created ),
                     'dateModified' => eZRSSExport::opmlDate( $lastModified ),
                     'ownerName' => 'eZpedia',
                     'ownerId' => $siteBase . '/',
                     'docs' => 'http://opml.org/spec2.opml' ) as $element => $value )
    {
        if ( $value === '' )
            continue;
        $node = $doc->createElement( $element );
        $node->appendChild( $doc->createTextNode( $value ) );
        $head->appendChild( $node );
    }
    $body = $doc->createElement( 'body' );
    $root->appendChild( $body );
    foreach ( $groups as $groupName => $entries )
    {
        if ( !$entries )
            continue;   // no Tags group: the tag pages have no feeds
        $groupElement = $doc->createElement( 'outline' );
        $groupElement->setAttribute( 'text', $groupName );
        $groupElement->setAttribute( 'title', $groupName );
        $body->appendChild( $groupElement );
        foreach ( $entries as $entry )
        {
            foreach ( $entry['feeds'] as $feed )
            {
                $outline = $doc->createElement( 'outline' );
                $outline->setAttribute( 'type', 'rss' );
                $outline->setAttribute( 'text', $feed['text'] );
                $outline->setAttribute( 'title', $feed['text'] );
                if ( !empty( $feed['description'] ) )
                    $outline->setAttribute( 'description', $feed['description'] );
                $outline->setAttribute( 'xmlUrl', $feed['xmlUrl'] );
                $outline->setAttribute( 'htmlUrl', $feed['htmlUrl'] );
                $outline->setAttribute( 'version', $feed['version'] );
                $groupElement->appendChild( $outline );
            }
        }
    }
    $opml = trim( $doc->saveXML() );

    if ( $cacheFile )
    {
        if ( !is_dir( dirname( $cacheFilePath ) ) )
            eZDir::mkdir( dirname( $cacheFilePath ), false, true );
        $cacheFile->storeContents( $cacheKey . "\n" . $opml, 'rsscache', 'xml' );
    }
}

$etag = '"' . md5( $opml ) . '"';
header_remove( 'Pragma' );
header( 'Cache-Control: public, max-age=' . max( 0, $maxAge ) . ', stale-while-revalidate=' . max( 0, $maxAge ) . ', stale-if-error=86400' );
header( 'Last-Modified: ' . gmdate( 'D, d M Y H:i:s', $lastModified ) . ' GMT' );
header( 'ETag: ' . $etag );
header( 'X-Powered-By: ' . eZPublishSDK::EDITION );

$notModified = false;
if ( isset( $_SERVER['HTTP_IF_NONE_MATCH'] ) )
{
    foreach ( explode( ',', $_SERVER['HTTP_IF_NONE_MATCH'] ) as $candidate )
    {
        $candidate = trim( $candidate );
        if ( strncmp( $candidate, 'W/', 2 ) === 0 )
            $candidate = substr( $candidate, 2 );
        if ( $candidate === '*' || $candidate === $etag )
            $notModified = true;
    }
}
else if ( isset( $_SERVER['HTTP_IF_MODIFIED_SINCE'] ) )
{
    $since = strtotime( preg_replace( '/;.*$/', '', $_SERVER['HTTP_IF_MODIFIED_SINCE'] ) );
    $notModified = ( $since !== false && $since >= $lastModified );
}

for ( $i = 0, $obLevel = ob_get_level(); $i < $obLevel; ++$i )
    ob_end_clean();

if ( $notModified )
{
    header( 'HTTP/1.1 304 Not Modified' );
    eZExecution::cleanExit();
}

header( 'Content-Type: text/x-opml; charset=utf-8' );
header( 'Content-Disposition: inline; filename="ezpedia-feeds.opml"' );
header( 'Content-Length: ' . strlen( $opml ) );
if ( !isset( $_SERVER['REQUEST_METHOD'] ) || $_SERVER['REQUEST_METHOD'] !== 'HEAD' )
    echo $opml;

eZExecution::cleanExit();
