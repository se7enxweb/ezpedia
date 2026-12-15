<?php
/**
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version 2014.07.0
 * @package kernel
 */

$Module = $Params['Module'];

if ( !isset ( $Params['RSSFeed'] ) )
{
    eZDebug::writeError( 'No RSS feed specified' );
    return $Module->handleError( eZError::KERNEL_NOT_AVAILABLE, 'kernel' );
}

$feedName = $Params['RSSFeed'];
$RSSExport = ezpediaRSSExport::fetchByName( $feedName );

// Get and check if RSS Feed exists
if ( !$RSSExport )
{
    eZDebug::writeError( 'Could not find RSSExport : ' . $Params['RSSFeed'] );
    return $Module->handleError( eZError::KERNEL_NOT_AVAILABLE, 'kernel' );
}

if ( !$RSSExport->hasSourceNode() )
{
    // every node the export read from was removed: no feed to give
    eZDebug::writeNotice( 'No source node of RSSExport ' . $feedName . ' exists any more' );
    return $Module->handleError( eZError::KERNEL_NOT_AVAILABLE, 'kernel' );
}

$config = eZINI::instance( 'site.ini' );
$cacheTime = intval( $config->variable( 'RSSSettings', 'CacheTime' ) );

$lastModified = gmdate( 'D, d M Y H:i:s', time() ) . ' GMT';
// how old the document sent is: 0 when rendered now, the age of the RSS cache file otherwise
$feedAge = 0;

eZURI::setTransformURIMode( 'full' );

if ( $cacheTime <= 0 )
{
    $xmlDoc = $RSSExport->attribute( 'rss-xml-content' );
    $rssContent = $xmlDoc;
}
else
{
    $cacheDir = eZSys::cacheDirectory();
    $currentSiteAccessName = $GLOBALS['eZCurrentAccess']['name'];
    $cacheFilePath = $cacheDir . '/rss/' . md5( $currentSiteAccessName . $feedName ) . '.xml';

    if ( !is_dir( dirname( $cacheFilePath ) ) )
    {
        eZDir::mkdir( dirname( $cacheFilePath ), false, true );
    }

    $cacheFile = eZClusterFileHandler::instance( $cacheFilePath );

    if ( !$cacheFile->exists() or ( time() - $cacheFile->mtime() > $cacheTime ) )
    {
        $xmlDoc = $RSSExport->attribute( 'rss-xml-content' );
        // Get current charset
        $charset = eZTextCodec::internalCharset();
        $rssContent = trim( (string)$xmlDoc );
        $cacheFile->storeContents( $rssContent, 'rsscache', 'xml' );
    }
    else
    {
        $lastModified = gmdate( 'D, d M Y H:i:s', $cacheFile->mtime() ) . ' GMT';
        $feedAge = max( 0, time() - $cacheFile->mtime() );

        if( isset( $_SERVER['HTTP_IF_MODIFIED_SINCE'] ) )
        {
            $ifModifiedSince = $_SERVER['HTTP_IF_MODIFIED_SINCE'];

            // Internet Explorer specific
            $pos = strpos($ifModifiedSince,';');
            if ( $pos !== false )
                $ifModifiedSince = substr( $ifModifiedSince, 0, $pos );

            if( strcmp( $lastModified, $ifModifiedSince ) == 0 )
            {
                header( 'HTTP/1.1 304 Not Modified' );
                header( 'Last-Modified: ' . $lastModified );
                header( 'X-Powered-By: ' . eZPublishSDK::EDITION );
                eZExecution::cleanExit();
           }
        }
        $rssContent = $cacheFile->fetchContents();
    }
}

// A document that could not be produced leaves nothing to send: a 404, never an empty 200
if ( !is_string( $rssContent ) || trim( $rssContent ) === '' )
{
    eZDebug::writeError( 'Nothing to serve for RSS feed ' . $feedName );
    return $Module->handleError( eZError::KERNEL_NOT_AVAILABLE, 'kernel' );
}

// Set header settings
$httpCharset = eZTextCodec::httpCharset();
header( 'Last-Modified: ' . $lastModified );

if ( $RSSExport->attribute( 'rss_version' ) === 'ATOM' )
    header( 'Content-Type: application/xml; charset=' . $httpCharset );
else
    header( 'Content-Type: application/rss+xml; charset=' . $httpCharset );

// A feed is the same for every visitor: a shared cache in front of the site (the web
// server's response cache, a proxy) may keep it for [RSSSettings] HTTPCacheMaxAge seconds
// (empty: CacheTime), less the age of the copy sent, so no copy outlives that lifetime.
// 0 keeps the no-cache headers.
$httpMaxAge = $config->hasVariable( 'RSSSettings', 'HTTPCacheMaxAge' ) ? trim( $config->variable( 'RSSSettings', 'HTTPCacheMaxAge' ) ) : '';
$httpMaxAge = ( $httpMaxAge === '' ? $cacheTime : (int)$httpMaxAge ) - $feedAge;
if ( $httpMaxAge > 0 )
{
    header( 'Cache-Control: public, max-age=' . $httpMaxAge );
    header( 'Expires: ' . gmdate( 'D, d M Y H:i:s', time() + $httpMaxAge ) . ' GMT' );
    header_remove( 'Pragma' );
}

header( 'Content-Length: ' . strlen( $rssContent ) );
header( 'X-Powered-By: ' . eZPublishSDK::EDITION );

for ( $i = 0, $obLevel = ob_get_level(); $i < $obLevel; ++$i )
{
    ob_end_clean();
}

echo $rssContent;

eZExecution::cleanExit();


?>
