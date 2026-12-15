<?php
/** Renders the change notification mail of an object's current version to var/tmp/ezpedia-change-mail-render-<id>.html
 *  without sending anything (NOTIFY_OBJECT_ID). */
$id = (int)getenv( 'NOTIFY_OBJECT_ID' );
$object = eZContentObject::fetch( $id );
if ( !$object ) { echo "FAIL: no object $id\n"; exit( 1 ); }
$tpl = eZTemplate::factory();
$tpl->resetVariables();
$tpl->setVariable( 'object', $object );
$tpl->setVariable( 'sender', 'notifications@se7enx.com' );
$html = $tpl->fetch( 'design:notification/handler/ezsubtree/view/plain.tpl' );
$file = "var/tmp/ezpedia-change-mail-render-$id.html";
file_put_contents( $file, $html );
if ( $tpl->hasVariable( 'body_text' ) ) file_put_contents( "var/tmp/ezpedia-change-mail-render-$id.txt", $tpl->variable( 'body_text' ) );
echo "PASS: $file ", strlen( $html ), " bytes, subject: ", $tpl->variable( 'subject' ), "\n";
