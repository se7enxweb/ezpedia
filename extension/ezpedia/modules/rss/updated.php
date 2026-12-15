<?php
/**
 * rss/updated/<feed>: ezpedia's "updated pages" feeds (updated, discussion, ...) as RSS 2.0;
 * rss/updated/<feed>/atom: the same feed as Atom 1.0 (same builder, cache, validators and cache headers).
 *
 * The feed is built once per change: the cache file is keyed by ezpediaRSSExport::updatedFeedSignature() (one cheap
 * query: newest modification, object count, hidden count under the sources), so a publish shows at once and any
 * other request is a file read. [RSSSettings] CacheTime stays the longest a copy is kept when nothing changed.
 * Last-Modified (the newest item) and ETag let readers and caches ask again with a conditional GET and get a 304.
 *
 * Settings, site.ini [RSSSettings]: CacheTime (seconds), UpdatedFeedMaxAge (browsers and shared caches, default
 * 300), UpdatedFeedEdgeMaxAge (Cloudflare's edge, Cloudflare-CDN-Cache-Control, default 900), UpdatedFeedLimit,
 * UpdatedFeedSummaryLength.
 *
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

$Module = $Params['Module'];

if ( !isset( $Params['RSSFeed'] ) )
{
    eZDebug::writeNotice( 'No RSS feed specified' );
    return $Module->handleError( eZError::KERNEL_NOT_AVAILABLE, 'kernel' );
}

$feedName = $Params['RSSFeed'];
$format = 'rss2';
if ( isset( $Params['Format'] ) && $Params['Format'] !== '' && $Params['Format'] !== false )
{
    if ( $Params['Format'] !== 'atom' )
        return $Module->handleError( eZError::KERNEL_NOT_AVAILABLE, 'kernel' );
    $format = 'atom';
}
$RSSExport = ezpediaRSSExport::fetchUpdatedByName( $feedName );

if ( !$RSSExport )
{
    // crawlers keep asking for removed feeds: a 404 and a notice, not an error.log line per request
    eZDebug::writeNotice( 'Could not find RSSExport : ' . $feedName );
    return $Module->handleError( eZError::KERNEL_NOT_AVAILABLE, 'kernel' );
}

$config = eZINI::instance( 'site.ini' );
$setting = function ( $name, $default ) use ( $config )
{
    if ( $config->hasVariable( 'RSSSettings', $name ) && trim( (string)$config->variable( 'RSSSettings', $name ) ) !== '' )
        return (int)$config->variable( 'RSSSettings', $name );
    return $default;
};
$cacheTime = $setting( 'CacheTime', 1800 );
$maxAge = $setting( 'UpdatedFeedMaxAge', 300 );
$edgeMaxAge = $setting( 'UpdatedFeedEdgeMaxAge', 900 );

eZURI::setTransformURIMode( 'full' );

// The document depends on the data (the signature) and on this code: a change of either builds it again
$codeTime = max( (int)filemtime( __FILE__ ), (int)filemtime( __DIR__ . '/../../classes/ezpediarssexport.php' ) );
$signature = $RSSExport->updatedFeedSignature();
$cacheKey = md5( $signature['key'] . '|' . $codeTime );
$rssContent = null;
$lastModified = 0;
$previous = null;

$cacheFile = null;
$cacheFilePath = null;
if ( $cacheTime > 0 )
{
    $currentSiteAccessName = $GLOBALS['eZCurrentAccess']['name'];
    $cacheFilePath = eZSys::cacheDirectory() . '/rss/ezpedia-updated-' . md5( $currentSiteAccessName . '/' . $feedName ) . ( $format === 'atom' ? '-atom' : '' ) . '.xml';
    $cacheFile = eZClusterFileHandler::instance( $cacheFilePath );
    if ( $cacheFile->exists() )
    {
        // first line: "<cache key> <Last-Modified time>", then the document
        $stored = (string)$cacheFile->fetchContents();
        $newline = strpos( $stored, "\n" );
        $head = $newline !== false ? explode( ' ', substr( $stored, 0, $newline ) ) : array();
        if ( count( $head ) === 2 )
        {
            $previous = array( 'key' => $head[0], 'last_modified' => (int)$head[1], 'xml' => substr( $stored, $newline + 1 ) );
            if ( $previous['key'] === $cacheKey && ( time() - $cacheFile->mtime() ) <= $cacheTime )
            {
                $lastModified = max( $previous['last_modified'], $codeTime );
                $rssContent = $previous['xml'];
            }
        }
    }
}

if ( $rssContent === null || trim( $rssContent ) === '' )
{
    $feed = $RSSExport->buildUpdatedFeed( $format );
    $rssContent = $feed['xml'];
    // Last-Modified: the newest item, or the code when it is newer. An unchanged document keeps the time it had;
    // a changed one never goes back in time (an item removed), so If-Modified-Since never hides a change.
    $lastModified = max( (int)$feed['last_modified'], $codeTime );
    if ( $previous )
    {
        if ( md5( $previous['xml'] ) === md5( $rssContent ) )
            $lastModified = max( $previous['last_modified'], $codeTime );
        else if ( $lastModified <= $previous['last_modified'] )
            $lastModified = time();
    }
    if ( $cacheFile && trim( $rssContent ) !== '' )
    {
        if ( !is_dir( dirname( $cacheFilePath ) ) )
            eZDir::mkdir( dirname( $cacheFilePath ), false, true );
        $cacheFile->storeContents( $cacheKey . ' ' . $lastModified . "\n" . $rssContent, 'rsscache', 'xml' );
    }
}

if ( !is_string( $rssContent ) || trim( $rssContent ) === '' )
{
    eZDebug::writeError( 'Nothing to serve for RSS feed ' . $feedName );
    return $Module->handleError( eZError::KERNEL_NOT_AVAILABLE, 'kernel' );
}

if ( $lastModified <= 0 )
    $lastModified = time();
$lastModifiedHeader = gmdate( 'D, d M Y H:i:s', $lastModified ) . ' GMT';
$etag = '"' . md5( $rssContent ) . '"';

// A feed is the same for every visitor: browsers and shared caches keep it UpdatedFeedMaxAge seconds, Cloudflare's
// edge UpdatedFeedEdgeMaxAge (it then asks again with If-None-Match and gets a 304 while nothing changed).
header_remove( 'Pragma' );
if ( $maxAge > 0 )
{
    header( 'Cache-Control: public, max-age=' . $maxAge . ', stale-while-revalidate=' . $maxAge . ', stale-if-error=86400' );
    header( 'Expires: ' . gmdate( 'D, d M Y H:i:s', time() + $maxAge ) . ' GMT' );
    if ( $edgeMaxAge > 0 )
        header( 'Cloudflare-CDN-Cache-Control: max-age=' . $edgeMaxAge . ', stale-while-revalidate=3600, stale-if-error=86400' );
}
else
{
    header( 'Cache-Control: no-cache, must-revalidate' );
}
header( 'Last-Modified: ' . $lastModifiedHeader );
header( 'ETag: ' . $etag );
header( 'X-Powered-By: ' . eZPublishSDK::EDITION );

// conditional GET: If-None-Match decides when sent (RFC 9110 13.2.2), If-Modified-Since otherwise
$notModified = false;
if ( isset( $_SERVER['HTTP_IF_NONE_MATCH'] ) )
{
    foreach ( explode( ',', $_SERVER['HTTP_IF_NONE_MATCH'] ) as $candidate )
    {
        $candidate = trim( $candidate );
        if ( strncmp( $candidate, 'W/', 2 ) === 0 )
            $candidate = substr( $candidate, 2 );
        if ( $candidate === '*' || $candidate === $etag )
        {
            $notModified = true;
            break;
        }
    }
}
else if ( isset( $_SERVER['HTTP_IF_MODIFIED_SINCE'] ) )
{
    $since = strtotime( preg_replace( '/;.*$/', '', $_SERVER['HTTP_IF_MODIFIED_SINCE'] ) );
    $notModified = ( $since !== false && $since >= $lastModified );
}

for ( $i = 0, $obLevel = ob_get_level(); $i < $obLevel; ++$i )
{
    ob_end_clean();
}

if ( $notModified )
{
    header( 'HTTP/1.1 304 Not Modified' );
    eZExecution::cleanExit();
}

$httpCharset = eZTextCodec::httpCharset();
header( 'Content-Type: ' . ( $format === 'atom' ? 'application/atom+xml' : 'application/rss+xml' ) . '; charset=' . $httpCharset );
header( 'Content-Length: ' . strlen( $rssContent ) );

if ( !isset( $_SERVER['REQUEST_METHOD'] ) || $_SERVER['REQUEST_METHOD'] !== 'HEAD' )
    echo $rssContent;

eZExecution::cleanExit();
