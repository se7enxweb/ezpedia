<?php
// ezpedia: put the <ecosystemfeeds> custom tag (the live list of recent posts from the Exponential ecosystem feeds,
// extension/ezpedia/classes/ezpediaecosystemfeeds.php) right after the main page's "Ecosystem" paragraph, as a new
// published version of the main page. Idempotent. Dry run unless APPLY=1.
//   cd <ezpedia root>; [APPLY=1] runuser -u ze --preserve-environment -- /opt/plesk/php/8.5/bin/php bin/php/ezexec.php extension/ezpedia/bin/php/ecosystem_feeds_tag_apply.php -s en
// The database is shared by cluster and web: run it once, on one node.
$cli = eZCLI::instance();
$apply = getenv( 'APPLY' ) === '1';
$cli->output( $apply ? 'MODE apply' : 'MODE dry run (APPLY=1 applies)' );
$admin = eZUser::fetch( 14 );
eZUser::setCurrentlyLoggedInUser( $admin, 14 );
// the main page: the published object whose current XML text holds the "Ecosystem" heading
$rows = eZDB::instance()->arrayQuery( "SELECT DISTINCT o.id FROM ezcontentobject o, ezcontentobject_attribute a
    WHERE a.contentobject_id = o.id AND a.version = o.current_version AND o.status = 1
      AND a.data_type_string = 'ezxmltext' AND a.data_text LIKE '%>Ecosystem</header>%'" );
if ( count( $rows ) !== 1 )
{
    $cli->output( 'FAIL: expected one object with an "Ecosystem" heading, found ' . count( $rows ) );
    return;
}
$object = eZContentObject::fetch( (int)$rows[0]['id'] );
$node = $object->attribute( 'main_node' );
$cli->output( 'main page: object ' . $object->attribute( 'id' ) . ', node ' . $node->attribute( 'node_id' ) . ', version ' . $object->attribute( 'current_version' ) . ', ' . $object->attribute( 'name' ) );
$tag = '<custom name="ecosystemfeeds"/>';
$found = false;
foreach ( $object->contentObjectAttributes( true, false, false ) as $attr )
{
    if ( $attr->attribute( 'data_type_string' ) !== 'ezxmltext' )
        continue;
    $xml = $attr->attribute( 'data_text' );
    if ( strpos( $xml, '>Ecosystem<' ) === false )
        continue;
    $found = true;
    $lang = $attr->attribute( 'language_code' );
    if ( strpos( $xml, 'name="ecosystemfeeds"' ) !== false )
    {
        $cli->output( "SKIP $lang attribute " . $attr->attribute( 'id' ) . ': tag already there' );
        continue;
    }
    // the paragraph after the "Ecosystem" heading: <header ...>Ecosystem</header><paragraph>...</paragraph>
    if ( !preg_match( '#(>Ecosystem</header>\s*<paragraph[^>]*>.*?</paragraph>)#s', $xml, $m ) )
    {
        $cli->output( "FAIL $lang: no paragraph after the Ecosystem heading" );
        $i = strpos( $xml, '>Ecosystem<' );
        $cli->output( substr( $xml, max( 0, $i - 200 ), 900 ) );
        continue;
    }
    $cli->output( "$lang attribute " . $attr->attribute( 'id' ) . ": after\n  " . $m[1] );
    $new = str_replace( $m[1], $m[1] . '<paragraph>' . $tag . '</paragraph>', $xml );
    if ( !$apply )
        continue;
    $db = eZDB::instance();
    $db->begin();
    $version = $object->createNewVersion( false, true, $lang );
    foreach ( $version->contentObjectAttributes( $lang ) as $va )
    {
        if ( $va->attribute( 'contentclassattribute_id' ) == $attr->attribute( 'contentclassattribute_id' ) )
        {
            $va->setAttribute( 'data_text', $new );
            $va->store();
        }
    }
    $db->commit();
    $result = eZOperationHandler::execute( 'content', 'publish', array( 'object_id' => $object->attribute( 'id' ), 'version' => $version->attribute( 'version' ) ) );
    $cli->output( '  published version ' . $version->attribute( 'version' ) . ': ' . print_r( $result['status'], true ) );
}
if ( !$found )
    $cli->output( 'FAIL: no XML text with an "Ecosystem" heading on the main page' );
