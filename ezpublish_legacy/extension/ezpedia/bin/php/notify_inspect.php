<?php
/** eZpedia change notifications: read-only state of the subscriber (user id 134 by default) and the content tree. */
$uid = (int)( getenv( 'NOTIFY_USER_ID' ) ?: 134 );
$db = eZDB::instance();
$u = eZUser::fetch( $uid );
echo "user $uid: ", $u ? 'login=' . $u->attribute( 'login' ) . ' email_set=' . ( $u->attribute( 'email' ) ? 'yes' : 'no' ) : 'MISSING', "\n";
$s = eZUserSetting::fetch( $uid ); echo "enabled=", $s ? $s->attribute( 'is_enabled' ) : '?', "\n";
$o = eZContentObject::fetch( $uid ); echo "user node visible=", $o && $o->mainNode() ? ( $o->mainNode()->attribute( 'is_invisible' ) ? 'no' : 'yes' ) : '?', "\n";
print_r( $db->arrayQuery( "SELECT node_id, use_digest FROM ezsubtree_notification_rule WHERE user_id=$uid" ) );
print_r( $db->arrayQuery( "SELECT * FROM ezgeneral_digest_user_settings WHERE user_id=$uid" ) );
if ( class_exists( 'expNotificationMailCategoryHandler' ) )
    echo "content category allowed=", var_export( expNotificationMailCategoryHandler::allowsUser( $uid, expNotificationMailCategoryHandler::CONTENT ), true ), "\n";
foreach ( array( 1, 2, 5, 43 ) as $n ) { $nd = eZContentObjectTreeNode::fetch( $n ); echo "node $n: ", $nd ? $nd->attribute( 'name' ) . ' [' . $nd->attribute( 'class_identifier' ) . '] children=' . $nd->attribute( 'children_count' ) : '-', "\n"; }
foreach ( eZContentObjectTreeNode::subTreeByNodeID( array( 'Depth' => 1, 'Limit' => 30 ), 2 ) as $c ) echo "  2/", $c->attribute( 'node_id' ), ' ', $c->attribute( 'name' ), ' [', $c->attribute( 'class_identifier' ), "]\n";
print_r( $db->arrayQuery( "SELECT c.identifier, COUNT(*) n FROM ezcontentobject o JOIN ezcontentclass c ON c.id=o.contentclass_id AND c.version=0 WHERE o.status=1 GROUP BY c.identifier ORDER BY n DESC LIMIT 12" ) );
print_r( $db->arrayQuery( "SELECT COUNT(*) n FROM eznotificationevent WHERE status=0" ) );
print_r( $db->arrayQuery( "SELECT COUNT(*) n FROM eznotificationcollection_item" ) );
print_r( $db->arrayQuery( "SELECT event_type_string, MIN(id) first_id, MAX(id) last_id, COUNT(*) n FROM eznotificationevent WHERE status=0 GROUP BY event_type_string" ) );
print_r( $db->arrayQuery( "SELECT COUNT(DISTINCT r.user_id) subscribers, COUNT(*) rules FROM ezsubtree_notification_rule r JOIN ezuser_setting s ON s.user_id=r.user_id AND s.is_enabled=1" ) );
print_r( $db->arrayQuery( "SELECT MAX(id) last_handled_id, COUNT(*) handled FROM eznotificationevent WHERE status=1" ) );
