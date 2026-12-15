<?php
/**
 * Read-only: list the RSS export sources of ezpedia's rss/updated feeds (class, source node, mapped attributes).
 * runuser -u ze -- /opt/plesk/php/8.5/bin/php bin/php/ezexec.php <copy of this file> -s en
 */
foreach ( preg_split( '/\s+/', trim( getenv( 'FEEDS' ) ?: 'discussion updated' ) ) as $feedName )
{
    $e = ezpediaRSSExport::fetchUpdatedByName( $feedName );
    if ( !$e ) { echo "FAIL $feedName\n"; continue; }
    printf( "%s id=%d url=%s rss_version=%s number_of_objects=%s main_node_only=%s\n", $feedName, $e->ID,
        $e->attribute( 'url' ), $e->attribute( 'rss_version' ), $e->attribute( 'number_of_objects' ), $e->attribute( 'main_node_only' ) );
    foreach ( eZRSSExportItem::fetchFilteredList( array( 'rssexport_id' => $e->ID, 'status' => $e->Status ) ) as $s )
    {
        $class = eZContentClass::fetch( $s->ClassID );
        $attrs = array();
        foreach ( array( 'title', 'description', 'category', 'enclosure' ) as $k )
        {
            $id = $s->attribute( $k );
            if ( !$id ) continue;
            $ca = $class ? $class->fetchAttributeByIdentifier( $id ) : null;
            $attrs[] = "$k=$id" . ( $ca ? '(' . $ca->attribute( 'data_type_string' ) . ')' : '' );
        }
        printf( "  source node=%d class=%s subnodes=%d %s\n", $s->SourceNodeID, $class ? $class->attribute( 'identifier' ) : '?', $s->Subnodes, implode( ' ', $attrs ) );
        if ( $class )
        {
            $all = array();
            foreach ( $class->fetchAttributes() as $ca )
                $all[] = $ca->attribute( 'identifier' ) . ':' . $ca->attribute( 'data_type_string' );
            echo '    class attributes: ' . implode( ', ', $all ) . "\n";
        }
    }
}
