<?php
/**
 * Cronjob part "ezpediasitemap": sitemap.xml with the addresses of the wiki's main host, wiki.ini [MainAddress] Host.
 *   php runcronjobs.php -q -s en ezpediasitemap
 * The sitemap extension (bcgooglesitemaps) takes the host from SiteURL of each siteaccess. The wiki is read at several
 * names and SiteURL stays as it is, so the main host is set for this run only, in memory; no settings file is written.
 * @license GNU General Public License v2.0 (or any later version)
 */
$mainHost = trim( (string)eZINI::instance( 'wiki.ini' )->variable( 'MainAddress', 'Host' ) );
if ( $mainHost !== '' )
{
    if ( !preg_match( '/^[a-z0-9]([a-z0-9.-]*[a-z0-9])?$/i', $mainHost ) )
    {
        $cli->error( 'wiki.ini [MainAddress] Host is no host name; sitemap.xml is left as it is.' );
        return;
    }
    foreach ( (array)eZINI::instance( 'bcgooglesitemaps.ini' )->variable( 'SiteAccessSettings', 'SiteAccessArray' ) as $sitemapSiteAccess )
    {
        // the instance the extension reads for this siteaccess
        eZINI::instance( 'site.ini.append.php', 'settings/siteaccess/' . $sitemapSiteAccess )
            ->setVariable( 'SiteSettings', 'SiteURL', $mainHost );
    }
}

include 'extension/bcgooglesitemaps/cronjobs/generate.php';

// The main page (node 4408) as its canonical link names it (parts/canonical.tpl): / in English and /de, /fr ... in the
// other languages, instead of its article address
$sitemapNode = eZContentObjectTreeNode::fetch( 4408 );
$sitemapINI = eZINI::instance( 'bcgooglesitemaps.ini' );
$sitemapFile = $sitemapINI->variable( 'BCGoogleSitemapSettings', 'Path' ) . '/' .
               $sitemapINI->variable( 'BCGoogleSitemapSettings', 'Filename' ) . '_en' .
               $sitemapINI->variable( 'BCGoogleSitemapSettings', 'Filesuffix' );
$sitemapDom = new DOMDocument();
if ( $mainHost !== '' && $sitemapNode && is_file( $sitemapFile ) && @$sitemapDom->load( $sitemapFile ) )
{
    $sitemapFronts = array();
    $sitemapArticle = '';
    foreach ( ezpediaTranslationTabs::forNode( $sitemapNode ) as $sitemapTab )
    {
        if ( !$sitemapTab['direct'] )
            continue;
        list( , $sitemapPrefix, $sitemapPath ) = explode( '/', $sitemapTab['url'], 3 );
        $sitemapEnglish = $sitemapTab['locale'] === 'eng-US';
        if ( $sitemapEnglish )
            $sitemapArticle = "https://$mainHost/$sitemapPath";
        else
            $sitemapFronts[] = "https://$mainHost/$sitemapPrefix";
    }
    foreach ( iterator_to_array( $sitemapDom->getElementsByTagName( 'loc' ) ) as $sitemapLoc )
    {
        if ( $sitemapArticle === '' || $sitemapLoc->textContent !== $sitemapArticle )
            continue;
        $sitemapLoc->textContent = "https://$mainHost/";
        $sitemapEntry = $sitemapLoc->parentNode;
        foreach ( array_reverse( $sitemapFronts ) as $sitemapFront )
        {
            $sitemapCopy = $sitemapEntry->cloneNode( true );
            $sitemapCopy->getElementsByTagName( 'loc' )->item( 0 )->textContent = $sitemapFront;
            $sitemapEntry->parentNode->insertBefore( $sitemapCopy, $sitemapEntry->nextSibling );
        }
        // written beside it and moved, so nobody reads half a file
        $sitemapDom->save( $sitemapFile . '.new' );
        rename( $sitemapFile . '.new', $sitemapFile );
        eZClusterFileHandler::instance()->fileStore( $sitemapFile, 'sitemap', false, 'text/xml' );
        break;
    }
}
