<?php
/** Subscribes a user to the subtree notifications of a node (default: user 245360 "7x", node 1). Idempotent. */
$uid = (int)( getenv( 'NOTIFY_USER_ID' ) ?: 245360 );
$nodeID = (int)( getenv( 'NOTIFY_NODE_ID' ) ?: 1 );
$u = eZUser::fetch( $uid );
if ( !$u ) { echo "FAIL: no user $uid\n"; exit( 1 ); }
$s = eZUserSetting::fetch( $uid );
echo "user $uid login=", $u->attribute( 'login' ), " email_set=", $u->attribute( 'email' ) ? 'yes' : 'no', " enabled=", $s ? $s->attribute( 'is_enabled' ) : '?', "\n";
if ( class_exists( 'expNotificationMailCategoryHandler' ) )
    echo "content mails allowed=", var_export( expNotificationMailCategoryHandler::allowsUser( $uid, expNotificationMailCategoryHandler::CONTENT ), true ), "\n";
$existing = eZPersistentObject::fetchObjectList( eZSubtreeNotificationRule::definition(), null, array( 'user_id' => $uid, 'node_id' => $nodeID ), null, null, true );
if ( $existing ) echo "PASS: already subscribed to node $nodeID\n";
else { $r = eZSubtreeNotificationRule::create( $nodeID, $uid ); $r->store(); echo "PASS: subscribed to node $nodeID\n"; }
$d = eZGeneralDigestUserSettings::fetchByUserId( $uid );
echo "digest=", $d ? $d->attribute( 'receive_digest' ) : 'none (immediate)', "\n";
