<?php
/** Owner decision 2026-12-13: the old pending notification events are not sent. Backs up the pending rows (up to the
 *  current max id) to var/tmp/eznotificationevent-backlog-<time>.json, then marks them handled. NOTIFY_APPLY=1 applies. */
$db = eZDB::instance();
$max = (int)$db->arrayQuery( "SELECT MAX(id) m FROM eznotificationevent WHERE status=0" )[0]['m'];
$rows = $db->arrayQuery( "SELECT * FROM eznotificationevent WHERE status=0 AND id<=$max ORDER BY id" );
echo "pending up to id $max: ", count( $rows ), "\n";
if ( getenv( 'NOTIFY_APPLY' ) !== '1' ) { echo "dry run\n"; return; }
$file = 'var/tmp/eznotificationevent-backlog-' . date( 'Ymd-His' ) . '.json';
if ( !file_put_contents( $file, json_encode( $rows ) ) ) { echo "FAIL: backup\n"; return; }
$db->query( "UPDATE eznotificationevent SET status=1 WHERE status=0 AND id<=$max" );
$left = (int)$db->arrayQuery( "SELECT COUNT(*) n FROM eznotificationevent WHERE status=0 AND id<=$max" )[0]['n'];
echo $left === 0 ? "PASS" : "FAIL", ": backup $file, left pending $left (undo: status=0 for the ids in the backup)\n";
