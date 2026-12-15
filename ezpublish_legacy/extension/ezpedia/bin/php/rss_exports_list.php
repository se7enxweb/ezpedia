<?php
/** Read-only: every RSS export of ezpedia (id, access_url, version, active, limit, main node only, sources). */
foreach ( eZRSSExport::fetchList() as $e )
{
    $src = array();
    foreach ( $e->attribute( 'item_list' ) as $i )
    {
        $c = eZContentClass::fetch( $i->attribute( 'class_id' ) );
        $src[] = $i->attribute( 'source_node_id' ) . ':' . ( $c ? $c->attribute( 'identifier' ) : '?' ) . ':sub' . $i->attribute( 'subnodes' )
               . ':' . $i->attribute( 'title' ) . '/' . $i->attribute( 'description' ) . '/' . $i->attribute( 'category' ) . '/' . $i->attribute( 'enclosure' );
    }
    printf( "%d\t%s\t%s\tactive=%d\tn=%d\tmain=%d\tsa=%s\t%s\t%s\n", $e->ID, $e->attribute( 'access_url' ), $e->attribute( 'rss_version' ),
        $e->attribute( 'active' ), $e->attribute( 'number_of_objects' ), $e->attribute( 'main_node_only' ), $e->attribute( 'site_access' ),
        $e->attribute( 'title' ), implode( ' ', $src ) );
}
