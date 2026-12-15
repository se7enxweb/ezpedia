<?php
/**
 * The newest posts of the Exponential ecosystem's news and blogs (wiki.ini [EcosystemFeedSettings]) for the main
 * page's "Ecosystem" block (custom tag <ecosystemfeeds>):
 *
 *   fetch( 'ezpedia', 'ecosystem', hash( 'limit', 5 ) )
 *   -> array of hash( key, name, home, feed, feed_type ('rss'|'atom'), initial, ok, checked, items )
 *      items: array of hash( title, link, date (unix time, 0 if the feed has none) ), newest first
 *   fetch( 'ezpedia', 'ecosystem_latest', hash( 'limit', 8 ) )
 *   -> the newest posts of all sources merged: array of hash( title, link, date, source, name, initial, home )
 *
 * The page never goes to the network: refresh() (cronjob part "ecosystemfeeds", run by a systemd timer every 20
 * minutes on each node) fetches every feed with a short timeout and writes one JSON file; fetchList() only reads it.
 * A source that is slow, down or answers garbage keeps its last good posts (ok false), so one bad source neither
 * slows the page nor empties the block. Without the file yet, each source shows its links only.
 *
 * @license GNU General Public License v2.0 (or any later version)
 */

class ezpediaEcosystemFeeds
{
    const MAX_ITEMS = 10;
    const MAX_LIMIT = 10;
    const MAX_BYTES = 4194304;
    const CONNECT_TIMEOUT = 4;
    const TIMEOUT = 10;
    const USER_AGENT = 'Mozilla/5.0 (compatible; FeedReader/1.0)';

    /** the configured sources: array of hash( key, name, home, feed, feed_type, initial, rewrite ) */
    public static function sources()
    {
        $ini = eZINI::instance( 'wiki.ini' );
        $sources = array();
        if ( !$ini->hasVariable( 'EcosystemFeedSettings', 'Sources' ) )
            return $sources;
        foreach ( $ini->variable( 'EcosystemFeedSettings', 'Sources' ) as $key )
        {
            $group = 'EcosystemFeed_' . $key;
            if ( !$ini->hasGroup( $group ) )
                continue;
            $g = $ini->group( $group );
            if ( empty( $g['Feed'] ) || empty( $g['Name'] ) )
                continue;
            $sources[$key] = array( 'key' => $key,
                                    'name' => $g['Name'],
                                    'home' => isset( $g['Home'] ) ? $g['Home'] : $g['Feed'],
                                    'feed' => $g['Feed'],
                                    'feed_type' => ( isset( $g['FeedType'] ) && $g['FeedType'] === 'atom' ) ? 'atom' : 'rss',
                                    'initial' => isset( $g['Initial'] ) ? $g['Initial'] : mb_substr( $g['Name'], 0, 1 ),
                                    'rewrite' => ( isset( $g['LinkRewrite'] ) && is_array( $g['LinkRewrite'] ) ) ? $g['LinkRewrite'] : array() );
        }
        return $sources;
    }

    public static function cacheFile()
    {
        return eZSys::varDirectory() . '/ezpedia/ecosystem-feeds.json';
    }

    /** reads the cached posts; never touches the network */
    public static function fetchList( $limit = 3 )
    {
        $limit = max( 1, min( self::MAX_LIMIT, (int)$limit ) );
        $cached = self::readCache();
        $list = array();
        foreach ( self::sources() as $key => $source )
        {
            $entry = isset( $cached[$key] ) ? $cached[$key] : array();
            unset( $source['rewrite'] );
            $source['ok'] = !empty( $entry['ok'] );
            $source['checked'] = isset( $entry['checked'] ) ? (int)$entry['checked'] : 0;
            $source['items'] = isset( $entry['items'] ) && is_array( $entry['items'] ) ? array_slice( $entry['items'], 0, $limit ) : array();
            $list[] = $source;
        }
        return array( 'result' => $list );
    }

    /**
     * The newest posts of all sources merged, newest first: array of hash( title, link, date, source (key), name,
     * initial, home ). Reads the cached posts only.
     */
    public static function fetchLatest( $limit = 8 )
    {
        $limit = max( 1, min( 30, (int)$limit ) );
        $all = array();
        foreach ( self::fetchList( self::MAX_LIMIT ) as $list )
        {
            foreach ( $list as $source )
            {
                foreach ( $source['items'] as $item )
                {
                    $item['source'] = $source['key'];
                    $item['name'] = $source['name'];
                    $item['initial'] = $source['initial'];
                    $item['home'] = $source['home'];
                    $all[] = $item;
                }
            }
        }
        usort( $all, function( $a, $b ) { return $b['date'] - $a['date']; } );
        return array( 'result' => array_slice( $all, 0, $limit ) );
    }

    protected static function readCache()
    {
        $file = self::cacheFile();
        if ( !is_file( $file ) )
            return array();
        $data = json_decode( (string)file_get_contents( $file ), true );
        return ( is_array( $data ) && isset( $data['sources'] ) && is_array( $data['sources'] ) ) ? $data['sources'] : array();
    }

    /**
     * Fetches every feed (in parallel, short timeouts) and writes the cache file. $overrides: key => feed URL, to test
     * a source that cannot be reached. Returns hash( key => hash( ok, count, error ) ) and whether anything changed.
     */
    public static function refresh( array $overrides = array(), &$changed = null )
    {
        $sources = self::sources();
        $old = self::readCache();
        $multi = curl_multi_init();
        $handles = array();
        foreach ( $sources as $key => $source )
        {
            $url = isset( $overrides[$key] ) ? $overrides[$key] : $source['feed'];
            $ch = curl_init( $url );
            curl_setopt_array( $ch, array( CURLOPT_RETURNTRANSFER => true,
                                           CURLOPT_FOLLOWLOCATION => true,
                                           CURLOPT_MAXREDIRS => 3,
                                           CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
                                           CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
                                           CURLOPT_CONNECTTIMEOUT => self::CONNECT_TIMEOUT,
                                           CURLOPT_TIMEOUT => self::TIMEOUT,
                                           CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                                           CURLOPT_USERAGENT => self::USER_AGENT,
                                           CURLOPT_HTTPHEADER => array( 'Accept: application/rss+xml, application/atom+xml, application/xml;q=0.9, */*;q=0.5' ),
                                           CURLOPT_ENCODING => '',
                                           CURLOPT_NOPROGRESS => false,
                                           CURLOPT_PROGRESSFUNCTION => function( $ch, $dlTotal, $dl ) { return $dl > self::MAX_BYTES ? 1 : 0; } ) );
            curl_multi_add_handle( $multi, $ch );
            $handles[$key] = $ch;
        }
        do
        {
            $status = curl_multi_exec( $multi, $running );
            if ( $running )
                curl_multi_select( $multi, 1.0 );
        } while ( $running && $status == CURLM_OK );

        $now = time();
        $new = array();
        $report = array();
        foreach ( $sources as $key => $source )
        {
            $ch = $handles[$key];
            $body = curl_multi_getcontent( $ch );
            $code = (int)curl_getinfo( $ch, CURLINFO_RESPONSE_CODE );
            $error = curl_error( $ch );
            curl_multi_remove_handle( $multi, $ch );
            curl_close( $ch );
            $items = false;
            if ( $error === '' && $code === 200 && is_string( $body ) && $body !== '' )
            {
                $items = self::parse( $body, $source['rewrite'] );
                if ( $items === false )
                    $error = 'not a feed';
            }
            elseif ( $error === '' )
                $error = $code ? 'HTTP ' . $code : 'no answer (timeout, DNS or connection)';

            if ( $items !== false )
            {
                $new[$key] = array( 'ok' => true, 'checked' => $now, 'items' => $items );
                $report[$key] = array( 'ok' => true, 'count' => count( $items ), 'error' => '' );
            }
            else
            {
                // keep the last good posts
                $new[$key] = array( 'ok' => false, 'checked' => $now, 'error' => $error,
                                    'items' => isset( $old[$key]['items'] ) ? $old[$key]['items'] : array() );
                $report[$key] = array( 'ok' => false, 'count' => count( $new[$key]['items'] ), 'error' => $error );
            }
        }
        curl_multi_close( $multi );

        $changed = false;
        foreach ( $new as $key => $entry )
        {
            if ( !isset( $old[$key]['items'] ) || $old[$key]['items'] != $entry['items'] )
                $changed = true;
        }
        if ( count( $old ) != count( $new ) )
            $changed = true;

        $file = self::cacheFile();
        if ( !is_dir( dirname( $file ) ) )
            eZDir::mkdir( dirname( $file ), false, true );
        $tmp = $file . '.' . getmypid() . '.tmp';
        file_put_contents( $tmp, json_encode( array( 'written' => $now, 'sources' => $new ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT ) );
        @chmod( $tmp, 0644 );
        rename( $tmp, $file );
        return $report;
    }

    /** RSS 2.0, RSS 1.0 or Atom -> items newest first, or false if it is not a feed */
    public static function parse( $body, array $rewrite = array() )
    {
        $previous = libxml_use_internal_errors( true );
        $xml = simplexml_load_string( $body, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA );
        libxml_clear_errors();
        libxml_use_internal_errors( $previous );
        if ( $xml === false )
            return false;
        $items = array();
        $root = $xml->getName();
        if ( $root === 'rss' || $root === 'RDF' )
        {
            $entries = ( $root === 'rss' ) ? $xml->channel->item : $xml->item;
            if ( $root === 'RDF' && !count( $entries ) )
            {
                $rss1 = $xml->children( 'http://purl.org/rss/1.0/' );
                $entries = $rss1->item;
            }
            foreach ( $entries as $e )
            {
                $date = (string)$e->pubDate;
                if ( $date === '' )
                {
                    $dc = $e->children( 'http://purl.org/dc/elements/1.1/' );
                    $date = (string)$dc->date;
                }
                $link = (string)$e->link;
                if ( $link === '' && (string)$e->guid !== '' )
                    $link = (string)$e->guid;
                $items[] = self::item( (string)$e->title, $link, $date, $rewrite );
            }
        }
        elseif ( $root === 'feed' )
        {
            $entries = $xml->children( 'http://www.w3.org/2005/Atom' )->entry;
            foreach ( $entries as $e )
            {
                $link = '';
                foreach ( $e->link as $l )
                {
                    // unprefixed attributes have no namespace: read them outside the Atom namespace context
                    $attrs = $l->attributes();
                    $rel = (string)$attrs->rel;
                    if ( $rel === '' || $rel === 'alternate' )
                    {
                        $link = (string)$attrs->href;
                        break;
                    }
                }
                $date = (string)$e->published !== '' ? (string)$e->published : (string)$e->updated;
                $items[] = self::item( (string)$e->title, $link, $date, $rewrite );
            }
        }
        else
            return false;

        $items = array_values( array_filter( $items ) );
        usort( $items, function( $a, $b ) { return $b['date'] - $a['date']; } );
        return array_slice( $items, 0, self::MAX_ITEMS );
    }

    protected static function item( $title, $link, $date, array $rewrite )
    {
        $title = trim( preg_replace( '/\s+/u', ' ', html_entity_decode( strip_tags( $title ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
        $link = trim( $link );
        foreach ( $rewrite as $from => $to )
        {
            if ( strpos( $link, $from ) === 0 )
                $link = $to . substr( $link, strlen( $from ) );
        }
        if ( $title === '' || !preg_match( '#^https?://#i', $link ) )
            return null;
        if ( mb_strlen( $title ) > 200 )
            $title = mb_substr( $title, 0, 199 ) . "\u{2026}";
        $time = $date !== '' ? strtotime( $date ) : false;
        return array( 'title' => $title, 'link' => $link, 'date' => $time ? (int)$time : 0 );
    }
}
