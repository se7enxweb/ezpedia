<?php
// ezpedia: every RSS/Atom export's URL (item links, feed ids) from the old http://ezpedia.org to NEW_URL
// (default https://ezpedia.se7enx.com); the export's modified time moves so cached feeds rebuild. Idempotent.
// Dry run unless APPLY=1.  cd <ezpedia root>; [APPLY=1] runuser -u ze --preserve-environment -- /opt/plesk/php/8.5/bin/php bin/php/ezexec.php <copy> -s en
// The database is shared by cluster and web: run it once.
$cli = eZCLI::instance();
$apply = getenv( 'APPLY' ) === '1';
$new = rtrim( getenv( 'NEW_URL' ) ?: 'https://ezpedia.se7enx.com', '/' );
$cli->output( ( $apply ? 'MODE apply' : 'MODE dry run (APPLY=1 applies)' ) . ", new URL $new" );
$changed = 0;
foreach ( eZRSSExport::fetchList() as $e )
{
    $old = (string)$e->attribute( 'url' );
    if ( rtrim( $old, '/' ) === $new )
    {
        $cli->output( 'SKIP ' . $e->attribute( 'access_url' ) . ": $old" );
        continue;
    }
    $cli->output( 'SET  ' . $e->attribute( 'access_url' ) . ": '$old' -> '$new'" );
    if ( !$apply )
        continue;
    $e->setAttribute( 'url', $new );
    $e->setAttribute( 'modified', time() );
    $e->store();
    ++$changed;
}
$cli->output( "DONE: $changed changed" );
