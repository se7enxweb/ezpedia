<?php
/**
 * Cronjob part "ecosystemfeeds": fetch the ecosystem news and blog feeds (wiki.ini [EcosystemFeedSettings]) into the
 * cache file the main page's "Ecosystem" block reads, and clear the main page's view cache when a post list changed.
 *   php runcronjobs.php -q -s en ecosystemfeeds
 * ECOSYSTEM_FEED_OVERRIDE="<key>=<url>" fetches one source from another URL (to test a source that is down).
 * @license GNU General Public License v2.0 (or any later version)
 */
$overrides = array();
$env = getenv( 'ECOSYSTEM_FEED_OVERRIDE' );
if ( $env && strpos( $env, '=' ) !== false )
{
    list( $k, $v ) = explode( '=', $env, 2 );
    $overrides[$k] = $v;
}
$start = microtime( true );
$changed = false;
$report = ezpediaEcosystemFeeds::refresh( $overrides, $changed );
foreach ( $report as $key => $r )
    $cli->output( sprintf( '%-4s %-18s %2d posts%s', $r['ok'] ? 'OK' : 'FAIL', $key, $r['count'], $r['ok'] ? '' : ' (kept; ' . $r['error'] . ')' ) );
if ( $changed )
{
    // the block is part of the main page's content view cache
    $db = eZDB::instance();
    $rows = $db->arrayQuery( "SELECT DISTINCT o.id FROM ezcontentobject o, ezcontentobject_attribute a
        WHERE a.contentobject_id = o.id AND a.version = o.current_version AND o.status = 1
          AND a.data_type_string = 'ezxmltext' AND a.data_text LIKE '%name=\"ecosystemfeeds\"%'" );
    foreach ( $rows as $row )
        eZContentCacheManager::clearContentCacheIfNeeded( (int)$row['id'] );
    $cli->output( 'changed: view cache cleared for ' . count( $rows ) . ' object(s)' );
}
$cli->output( sprintf( 'done in %.2f s', microtime( true ) - $start ) );
