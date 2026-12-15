<?php
/** Removes the temporary notification test object (NOTIFY_OBJECT_ID) for good, through the content API; refuses any
 *  object that is not the test article under node 125. */
$id = (int)getenv( 'NOTIFY_OBJECT_ID' );
$o = eZContentObject::fetch( $id );
if ( !$o ) { echo "PASS: object $id is gone\n"; return; }
if ( $o->attribute( 'name' ) !== 'Notification mail test (temporary)' || !$o->mainNode() || $o->mainNode()->attribute( 'parent_node_id' ) != 125 )
{ echo "FAIL: $id is not the test object\n"; return; }
eZUser::setCurrentlyLoggedInUser( eZUser::fetch( 14 ), 14 );
$node = $o->attribute( 'main_node_id' );
eZContentObjectTreeNode::removeSubtrees( array( $node ), false );
eZContentObject::clearCache();
echo eZContentObject::fetch( $id ) ? "FAIL: still there\n" : "PASS: object $id (node $node) removed\n";
$db = eZDB::instance();
$r = $db->arrayQuery( "SELECT COUNT(*) n FROM eznotificationevent WHERE status=0 AND data_int1=$id" );
echo "pending events for it: ", $r[0]['n'], "\n";
