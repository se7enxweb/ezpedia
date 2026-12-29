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
