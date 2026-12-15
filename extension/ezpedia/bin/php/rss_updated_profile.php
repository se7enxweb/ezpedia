<?php
/**
 * Read-only profile of ezpedia's rss/updated feed generation (no cache file written).
 * Run from the ezpedia install root, as the site user:
 *   runuser -u ze -- /opt/plesk/php/8.5/bin/php bin/php/ezexec.php <this file> -s en
 * Env FEEDS="discussion updated" (default), FORMAT=rss2|atom (MODE=new), ALL=1 every link, MODE=old|new (new = ezpediaRSSExport::buildUpdatedFeed when present).
 * Prints per feed: wall time, SQL queries, items, bytes, largest description, first 3 item links.
 */

$feeds = preg_split( '/\s+/', trim( getenv( 'FEEDS' ) ?: 'discussion updated' ) );
$mode = getenv( 'MODE' ) ?: 'old';
eZURI::setTransformURIMode( 'full' );
$db = eZDB::instance();

foreach ( $feeds as $feedName )
{
    $export = ezpediaRSSExport::fetchUpdatedByName( $feedName );
    if ( !$export )
    {
        echo "FAIL $feedName: no export\n";
        continue;
    }
    eZContentObject::clearCache();
    $db->setIsSQLOutputEnabled( true );
    $db->NumQueries = 0;
    $t = microtime( true );
    if ( $mode === 'new' && method_exists( $export, 'buildUpdatedFeed' ) )
    {
        $feed = $export->buildUpdatedFeed( getenv( 'FORMAT' ) ?: 'rss2' );
        $xml = $feed['xml'];
    }
    else
    {
        $doc = $export->fetchUpdatedRSS2_0();
        $xml = $doc instanceof DOMDocument ? $doc->saveXML() : (string)$doc;
    }
    $elapsed = microtime( true ) - $t;
    $queries = $db->NumQueries;
    $db->setIsSQLOutputEnabled( false );

    $dom = new DOMDocument();
    $ok = @$dom->loadXML( $xml );
    $items = $ok ? $dom->getElementsByTagName( getenv( 'FORMAT' ) === 'atom' ? 'entry' : 'item' ) : array();
    $maxDesc = 0;
    $links = array();
    foreach ( $items as $i => $item )
    {
        $d = $item->getElementsByTagName( getenv( 'FORMAT' ) === 'atom' ? 'summary' : 'description' )->item( 0 );
        $maxDesc = max( $maxDesc, $d ? strlen( $d->textContent ) : 0 );
        if ( $i < ( getenv( 'ALL' ) ? 1000 : 3 ) )
            $l = $item->getElementsByTagName( 'link' )->item( 0 ); $links[] = $l->hasAttribute( 'href' ) ? $l->getAttribute( 'href' ) : $l->textContent;
    }
    printf( "%s %s mode=%s time=%.3fs queries=%d items=%d bytes=%d max_description=%d wellformed=%s\n",
        $ok ? 'PASS' : 'FAIL', $feedName, $mode, $elapsed, $queries, $ok ? $items->length : 0, strlen( $xml ), $maxDesc, $ok ? 'yes' : 'no' );
    foreach ( $links as $l )
        echo "  $l\n";
}
