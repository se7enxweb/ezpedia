<?php
/**
 * Test of the change notification mail (2026-12-13). As user NOTIFY_USER_ID (default 245360 "7x"): creates a
 * temporary wiki article under node NOTIFY_PARENT (default 125 "Test notifications"), makes a one-word edit and
 * reverts it; after each publish the subtree handler of that one event runs, the mail goes ONLY to the test user
 * (the items of other subscribers are dropped before sending and counted, never named), and the HTML is written to
 * var/tmp/ezpedia-change-mail-v<version>.html. Prints the object and node id for the removal afterwards.
 */
$uid = (int)( getenv( 'NOTIFY_USER_ID' ) ?: 245360 );
$parent = (int)( getenv( 'NOTIFY_PARENT' ) ?: 125 );
$user = eZUser::fetch( $uid );
if ( !$user ) { echo "FAIL: no user\n"; exit( 1 ); }
eZUser::setCurrentlyLoggedInUser( $user, $uid );
// the recipients of the test: NOTIFY_RECIPIENT_IDS (default the test user); every other subscriber is left out
$target = array();
foreach ( explode( ',', getenv( 'NOTIFY_RECIPIENT_IDS' ) ?: (string)$uid ) as $rid )
    if ( ( $ru = eZUser::fetch( (int)$rid ) ) )
        $target[] = strtolower( $ru->attribute( 'email' ) );
echo "RecipientHeader=", eZMailNotificationTransport::recipientHeader( eZINI::instance( 'notification.ini' ) ), "\n";
eZMailNotificationTransport::observe( function ( $addresses, $subject, $body, $parameters, $taken = null ) {
    if ( $taken === null ) return;
    echo "  transport: ", count( $addresses ), " recipient(s), taken=", var_export( $taken, true ), ", text part=", eZMailNotificationTransport::alternativeText( $parameters ) !== '' ? 'yes' : 'no', "\n";
} );

function xml( $text )
{
    return '<?xml version="1.0" encoding="utf-8"?>' . "\n" . '<section xmlns:image="http://ez.no/namespaces/ezpublish3/image/" xmlns:xhtml="http://ez.no/namespaces/ezpublish3/xhtml/" xmlns:custom="http://ez.no/namespaces/ezpublish3/custom/">'
         . '<paragraph>' . htmlspecialchars( $text, ENT_XML1 ) . '</paragraph>'
         . '<paragraph>This temporary page tests the change notification mail of eZpedia. It is removed right after the test.</paragraph></section>';
}

function runEvents( $objectID, $target )
{
    $events = eZPersistentObject::fetchObjectList( eZNotificationEvent::definition(), null,
        array( 'status' => eZNotificationEvent::STATUS_CREATED, 'event_type_string' => 'ezpublish', 'data_int1' => (int)$objectID ), array( 'id' => 'asc' ), null, true );
    foreach ( $events as $event )
    {
        $version = (int)$event->attribute( 'data_int2' );
        // NOTIFY_SEND_VERSIONS=2: only the mail of version 2 (the edit) is sent; the other events are marked handled
        $only = getenv( 'NOTIFY_SEND_VERSIONS' );
        if ( $only && !in_array( (string)$version, explode( ',', $only ), true ) )
        {
            echo "event ", $event->attribute( 'id' ), " v$version: not sent (NOTIFY_SEND_VERSIONS)\n";
            $event->setAttribute( 'status', eZNotificationEvent::STATUS_HANDLED );
            $event->store();
            continue;
        }
        $h = new eZSubTreeHandler();
        $params = array();
        $status = $h->handlePublishEvent( $event, $params );
        if ( $status == eZNotificationEventHandler::EVENT_HANDLED )
        {
            $coll = eZNotificationCollection::fetchForHandler( eZSubTreeHandler::NOTIFICATION_HANDLER_ID, $event->attribute( 'id' ), eZSubTreeHandler::TRANSPORT );
            $file = 'var/tmp/ezpedia-change-mail-v' . $version . '.html';
            file_put_contents( $file, $coll->attribute( 'data_text' ) );
            if ( isset( $params['body_text'] ) ) file_put_contents( 'var/tmp/ezpedia-change-mail-v' . $version . '.txt', $params['body_text'] );
            $mine = 0; $others = 0;
            foreach ( $coll->attribute( 'items' ) as $item )
            {
                if ( in_array( strtolower( $item->attribute( 'address' ) ), $target, true ) ) ++$mine;
                else { $item->remove(); ++$others; }
            }
            echo "event ", $event->attribute( 'id' ), " v$version: subject=\"", $coll->attribute( 'data_subject' ), "\" test-user items=$mine, other subscribers left out=$others, html=$file (", strlen( $coll->attribute( 'data_text' ) ), " bytes)\n";
            $h->sendMessage( $event, $params );
            $left = eZNotificationCollection::fetchForHandler( eZSubTreeHandler::NOTIFICATION_HANDLER_ID, $event->attribute( 'id' ), eZSubTreeHandler::TRANSPORT );
            echo "  sent: ", ( !$left || $left->attribute( 'item_count' ) == 0 ) ? 'PASS (transport took it)' : 'FAIL (item kept)', "\n";
        }
        else
            echo "event ", $event->attribute( 'id' ), " v$version: skipped by the handler (status $status)\n";
        $event->setAttribute( 'status', eZNotificationEvent::STATUS_HANDLED );
        $event->store();
    }
}

$original = 'Notification test: the quick brown fox jumps over the lazy dog.';
$object = eZContentFunctions::createAndPublishObject( array(
    'parent_node_id' => $parent, 'class_identifier' => 'wiki_article', 'creator_id' => $uid,
    'attributes' => array( 'name' => 'Notification mail test (temporary)', 'content' => xml( $original ), 'changelog' => 'Created for a notification mail test' ) ) );
if ( !$object ) { echo "FAIL: create\n"; exit( 1 ); }
$id = $object->attribute( 'id' );
echo "object $id node ", $object->attribute( 'main_node_id' ), "\n";
runEvents( $id, $target );

sleep( 1 );
$object = eZContentObject::fetch( $id );
eZContentFunctions::updateAndPublishObject( $object, array( 'attributes' => array(
    'content' => xml( str_replace( 'lazy', 'sleepy', $original ) ), 'changelog' => 'One-word test change (lazy -> sleepy)' ) ) );
eZContentObject::clearCache();
runEvents( $id, $target );

sleep( 1 );
$object = eZContentObject::fetch( $id );
eZContentFunctions::updateAndPublishObject( $object, array( 'attributes' => array(
    'content' => xml( $original ), 'changelog' => 'Revert the one-word test change' ) ) );
eZContentObject::clearCache();
runEvents( $id, $target );
echo "PASS: done, remove object $id afterwards\n";
