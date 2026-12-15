<?php
// ezpedia: an Atom export "<name>-atom" next to every RSS 2.0 export (same sources, attributes, limit, main node only,
// URL, site access, image), the kernel way: rss/feed/<name>-atom. Idempotent. Dry run unless APPLY=1.
//   cd <ezpedia root>; [APPLY=1] runuser -u ze --preserve-environment -- /opt/plesk/php/8.5/bin/php bin/php/ezexec.php <copy of this file> -s en
// The database is shared by cluster and web: run it once, on one node.
$cli = eZCLI::instance();
$apply = getenv( 'APPLY' ) === '1';
$cli->output( $apply ? 'MODE apply' : 'MODE dry run (APPLY=1 applies)' );
$admin = eZUser::fetch( 14 );
eZUser::setCurrentlyLoggedInUser( $admin, 14 );
$db = eZDB::instance();
$created = 0;
foreach ( eZRSSExport::fetchList() as $rss )
{
    $name = $rss->attribute( 'access_url' );
    if ( $rss->attribute( 'rss_version' ) === 'ATOM' || substr( $name, -5 ) === '-atom' )
        continue;
    $atomName = $name . '-atom';
    if ( eZRSSExport::fetchByName( $atomName ) )
    {
        $cli->output( "SKIP $atomName: exists" );
        continue;
    }
    $items = $rss->attribute( 'item_list' );
    $cli->output( "CREATE $atomName (ATOM) from $name: " . count( $items ) . ' source(s), ' . $rss->attribute( 'number_of_objects' ) . ' items' );
    if ( !$apply )
        continue;
    $db->begin();
    $e = eZRSSExport::create( 14 );
    foreach ( array( 'title', 'description', 'url', 'site_access', 'image_id', 'active', 'number_of_objects', 'main_node_only' ) as $a )
        $e->setAttribute( $a, $rss->attribute( $a ) );
    $e->setAttribute( 'rss_version', 'ATOM' );
    $e->setAttribute( 'access_url', $atomName );
    $e->setAttribute( 'status', eZRSSExport::STATUS_VALID );
    $e->store();
    foreach ( $items as $item )
    {
        $i = eZRSSExportItem::create( $e->attribute( 'id' ) );
        foreach ( array( 'source_node_id', 'class_id', 'title', 'description', 'category', 'enclosure', 'subnodes' ) as $a )
            if ( $item->hasAttribute( $a ) )
                $i->setAttribute( $a, $item->attribute( $a ) );
        $i->setAttribute( 'status', eZRSSExport::STATUS_VALID );
        $i->store();
    }
    $db->commit();
    ++$created;
    $cli->output( '  created id ' . $e->attribute( 'id' ) );
}
$cli->output( "DONE: $created created" );
