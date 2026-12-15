<?php
/** The content-mail preference of a user (default 245360 "7x"): reports the decision; with NOTIFY_SET=1 switches the
 *  content category on through the stock preference API (consent logged, source admin, double opt-in respected). */
$uid = (int)( getenv( 'NOTIFY_USER_ID' ) ?: 245360 );
$r = expMailRecipient::fromUserId( $uid );
if ( !$r ) { echo "FAIL: no recipient for $uid\n"; exit( 1 ); }
$p = expMailPreferences::forRecipient( $r );
echo "decision=", $p->decision( 'content' ), " state=", $p->state( 'content' ), " master=", $p->masterOn() ? 'on' : 'off', " suppressed=", $p->isSuppressed() ? 'yes' : 'no', " frequency=", $p->frequency( 'content' ), "\n";
if ( getenv( 'NOTIFY_SET' ) === '1' )
{
    $ctx = new expConsentContext( 'admin', 'Owner request 2026-12-13: account 7x receives change notifications for the whole eZpedia tree', '', $uid, 'en' );
    echo "set: ", $p->set( 'content', true, $ctx ), "\n";
    $p->reload();
    echo "decision now=", $p->decision( 'content' ), "\n";
}
