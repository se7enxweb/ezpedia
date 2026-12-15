<?php
/**
 * exportmirror.php - consistent capture for the public eZpedia mirror pair.
 *
 * Called by extension/ezpedia/bin/shell/exportMirrorEzpediaData.sh from the
 * site root:  php extension/ezpedia/bin/php/exportmirror.php <workdir>
 *
 * One database connection, one transaction: the consistency point T is taken
 * on the local clock immediately BEFORE "START TRANSACTION WITH CONSISTENT
 * SNAPSHOT", so every row written comes from one snapshot no later than T.
 * Inside that same snapshot it writes:
 *   <workdir>/mirror.sql   public database mirror (allow-list, scrubbed)
 *   <workdir>/var/...      copies of exactly the storage files the dump's
 *                          ezimagefile / ezbinaryfile / ezmedia rows reference
 *   <workdir>/capture.json T, GTID, server, row counts, files with sha256
 * A referenced file whose mtime is newer than T, that changes while it is
 * copied, or that disappeared after T (its directory changed after T) aborts
 * the capture with exit code 3: nothing is published, the next run retries.
 * A referenced file that was already gone before T (directory unchanged since)
 * is a stale row: the row is left out of the dump, so dump and files agree.
 *
 * Reads the database access from settings/override/site.ini like the 2017
 * exportMirrorDB.sh; never prints it.
 */

error_reporting( E_ALL );
mysqli_report( MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT );

function fail( $msg, $code = 1 ) { fwrite( STDERR, "ERROR: $msg\n" ); exit( $code ); }
function info( $msg ) { fwrite( STDERR, "INFO: $msg\n" ); }

$work = isset( $argv[1] ) ? rtrim( $argv[1], '/' ) : '';
if ( $work === '' || !is_dir( $work ) ) fail( 'usage: exportmirror.php <workdir>' );
$iniFile = 'settings/override/site.ini';
if ( !is_file( $iniFile ) ) fail( "File '$iniFile' not found (run from the site root)" );
$ini = array();
foreach ( file( $iniFile, FILE_IGNORE_NEW_LINES ) as $line )
    if ( preg_match( '/^(Server|Port|User|Password|Database)=(.*)$/', $line, $m ) && !isset( $ini[$m[1]] ) )
        $ini[$m[1]] = $m[2];
foreach ( array( 'Server', 'User', 'Password', 'Database' ) as $k )
    if ( !isset( $ini[$k] ) || $ini[$k] === '' ) fail( "Failed to extract db-access-information out of '$iniFile'" );

$db = mysqli_init();
$db->real_connect( $ini['Server'], $ini['User'], $ini['Password'], $ini['Database'], isset( $ini['Port'] ) ? (int)$ini['Port'] : 3306 );
$db->set_charset( 'utf8mb4' );
$db->query( "SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ" );
$db->query( "SET SESSION sql_mode = ''" );

// ---- consistency point ------------------------------------------------------
clearstatcache();
$T = microtime( true );
$db->query( "START TRANSACTION WITH CONSISTENT SNAPSHOT, READ ONLY" );
$srv = $db->query( "SELECT @@hostname h, @@port p, @@read_only ro, @@gtid_binlog_pos g, @@gtid_current_pos gc, NOW(6) n, @@version v" )->fetch_assoc();
if ( (int)$srv['ro'] === 1 ) fail( 'connected server is read-only (a replica), refusing: the mirror is taken from the primary' );

function col( $db, $sql ) { $r = array(); $q = $db->query( $sql ); while ( $row = $q->fetch_row() ) $r[] = $row[0]; return $r; }
function one( $db, $sql ) { $r = col( $db, $sql ); return $r ? $r[0] : null; }

$userClasses = one( $db, "SELECT GROUP_CONCAT(DISTINCT contentclass_id) FROM ezcontentclass_attribute WHERE data_type_string='ezuser'" ) ?: '4';
$keepUserAttrs = one( $db, "SELECT GROUP_CONCAT(id) FROM ezcontentclass_attribute WHERE contentclass_id IN ($userClasses) AND identifier IN ('first_name','last_name')" ) ?: '0';
$dropTypes = "'ezuser','ezemail','ezinisetting','ezsubtreesubscription'";
$userObjects = "SELECT id FROM ezcontentobject WHERE contentclass_id IN ($userClasses)";
$publicVersions = "SELECT contentobject_id, version FROM ezcontentobject_version WHERE status IN (1,3)";
// Attributes whose files may be published: public versions of non-user objects.
$keptFileAttrs = "SELECT a.id, a.version FROM ezcontentobject_attribute a
    JOIN ezcontentobject_version v ON v.contentobject_id=a.contentobject_id AND v.version=a.version AND v.status IN (1,3)
    JOIN ezcontentobject o ON o.id=a.contentobject_id AND o.contentclass_id NOT IN ($userClasses)
    WHERE a.data_type_string NOT IN ($dropTypes)";

// Tables whose rows are copied whole (public content, structure and roles).
$dataTables = array( 'ezcobj_state', 'ezcobj_state_group', 'ezcobj_state_group_language', 'ezcobj_state_language',
    'ezcobj_state_link', 'ezcontentclass', 'ezcontentclassgroup', 'ezcontentclass_attribute', 'ezcontentclass_classgroup',
    'ezcontentclass_name', 'ezcontentobject', 'ezcontentobject_link', 'ezcontentobject_tree', 'ezcontent_language',
    'ezkeyword', 'ezkeyword_attribute_link', 'eznode_assignment', 'ezsection',
    'ezurlalias', 'ezurlalias_ml', 'ezurlalias_ml_incr', 'ezurl_object_link', 'ezurlwildcard',
    'ezrole', 'ezpolicy', 'ezpolicy_limitation', 'ezpolicy_limitation_value', 'ezuser_role',
    'ezrss_export', 'ezrss_export_item', 'ezpackage', 'ezview_counter',
    'ezisbn_group', 'ezisbn_group_range', 'ezisbn_registrant_range', 'ezorder_status' );
// Tables copied with a row filter.
$filtered = array(
    'ezcontentobject_version'   => "status IN (1,3)",
    'ezcontentobject_attribute' => "data_type_string NOT IN ($dropTypes) AND (contentobject_id, version) IN ($publicVersions)
                                    AND (contentobject_id NOT IN ($userObjects) OR contentclassattribute_id IN ($keepUserAttrs))",
    'ezcontentobject_name'      => "(contentobject_id, content_version) IN ($publicVersions)",
    'ezgmaplocation'            => "(contentobject_attribute_id, contentobject_version) IN (SELECT id, version FROM ($keptFileAttrs) k)",
    'ezurl'                     => "url NOT REGEXP '[?&;#](access_?token|api_?key|apikey|key|token|secret|pass(word|wd)?|pwd|sig|signature|auth|session|sessid|sid|code|hash)='",
    'ezsite_data'               => "name IN ('ezpublish-version','ezpublish-release') OR name LIKE 'ezpedia\\_book:%'",
);
// File tables: filtered rows, and their files are captured (see below).
$fileTables = array(
    'ezimagefile'  => "contentobject_attribute_id IN (SELECT id FROM ($keptFileAttrs) k)",
    'ezbinaryfile' => "(contentobject_attribute_id, version) IN (SELECT id, version FROM ($keptFileAttrs) k)",
    'ezmedia'      => "(contentobject_attribute_id, version) IN (SELECT id, version FROM ($keptFileAttrs) k)",
);

$allTables = col( $db, "SELECT table_name FROM information_schema.tables WHERE table_schema=DATABASE() AND table_type='BASE TABLE' AND table_name NOT LIKE 'bak\\_%' ORDER BY table_name" );
$has = array_flip( $allTables );

$out = fopen( "$work/mirror.sql", 'w' );
$counts = array();
fwrite( $out, "-- eZpedia public database mirror\n-- Consistency point: " . gmdate( 'Y-m-d H:i:s', (int)$T ) . sprintf( '.%06d', ( $T - floor( $T ) ) * 1e6 ) . " UTC, GTID " . $srv['g'] . "\n"
    . "-- https://ezpedia.se7enx.com/download/ - personal data, secrets and site-private tables are left out or blanked;\n"
    . "-- every table's structure is included. Pair: ezpedia-var-<same timestamp>.tar.gz holds the storage files.\n"
    . "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n\n" );

foreach ( $allTables as $t )
{
    $c = $db->query( "SHOW CREATE TABLE `$t`" )->fetch_row();
    fwrite( $out, "DROP TABLE IF EXISTS `$t`;\n" . $c[1] . ";\n\n" );
}

/** Writes the rows of $t matching $where (or the rows given) as INSERT statements. */
function dumpRows( $db, $out, $t, $where = null, $rows = null )
{
    if ( $rows === null )
    {
        $res = $db->query( "SELECT * FROM `$t`" . ( $where ? " WHERE $where" : '' ), MYSQLI_USE_RESULT );
        $fields = $res->fetch_fields();
    }
    else
    {
        $res = null;
        $fields = $rows['fields'];
        $rows = $rows['rows'];
    }
    $n = 0; $batch = array();
    $numeric = array( MYSQLI_TYPE_TINY, MYSQLI_TYPE_SHORT, MYSQLI_TYPE_LONG, MYSQLI_TYPE_LONGLONG, MYSQLI_TYPE_INT24,
                      MYSQLI_TYPE_DECIMAL, MYSQLI_TYPE_NEWDECIMAL, MYSQLI_TYPE_FLOAT, MYSQLI_TYPE_DOUBLE, MYSQLI_TYPE_YEAR );
    $flush = function () use ( &$batch, $out, $t ) {
        if ( $batch ) fwrite( $out, "INSERT INTO `$t` VALUES " . implode( ",", $batch ) . ";\n" );
        $batch = array();
    };
    $i = 0;
    while ( true )
    {
        if ( $res ) { $row = $res->fetch_row(); if ( $row === null ) break; }
        else { if ( $i >= count( $rows ) ) break; $row = $rows[$i++]; }
        $vals = array();
        foreach ( $row as $k => $v )
        {
            $f = $fields[$k];
            if ( $v === null ) $vals[] = 'NULL';
            elseif ( in_array( $f->type, $numeric, true ) && is_numeric( $v ) ) $vals[] = $v;
            elseif ( $f->charsetnr == 63 && in_array( $f->type, array( MYSQLI_TYPE_BLOB, MYSQLI_TYPE_TINY_BLOB, MYSQLI_TYPE_MEDIUM_BLOB, MYSQLI_TYPE_LONG_BLOB, MYSQLI_TYPE_STRING, MYSQLI_TYPE_VAR_STRING ), true ) )
                $vals[] = $v === '' ? "''" : '0x' . bin2hex( $v );
            else $vals[] = "'" . $db->real_escape_string( $v ) . "'";
        }
        $batch[] = '(' . implode( ',', $vals ) . ')';
        $n++;
        if ( count( $batch ) >= 200 ) $flush();
    }
    $flush();
    if ( $res ) $res->free();
    return $n;
}

foreach ( $dataTables as $t ) if ( isset( $has[$t] ) ) $counts[$t] = dumpRows( $db, $out, $t );
foreach ( $filtered as $t => $w ) if ( isset( $has[$t] ) ) $counts[$t] = dumpRows( $db, $out, $t, $w );

// ---- storage files, from the same snapshot ----------------------------------
$files = array(); $stale = 0;
$storageRe = '#^var/(plain_site/|site/)?storage/(images|original)/[^\x00]+$#';
$forbidRe = '#(\.(key|pem|p12|pfx|crt|env|ini|php|phtml|log|sql|gz|tgz|zip|bak|orig)|~)$|/\.[^/]+$|/(images-versioned|cache|log|tmp|secrets|request-shield|autoload)/|credential|secret|passw#i';

/** Captures one referenced file; returns true if captured, false if stale-before-T. Exits on a race. */
function capture( $path, $T, $work, &$files, $storageRe, $forbidRe )
{
    if ( !preg_match( $storageRe, $path ) || preg_match( $forbidRe, $path ) || strpos( $path, '..' ) !== false ) return false;
    if ( isset( $files[$path] ) ) return true;
    clearstatcache();
    $real = realpath( $path );
    if ( $real === false || !is_file( $real ) )
    {
        // Gone: only acceptable if it was gone before T (nearest existing directory unchanged since T).
        $d = dirname( $path );
        while ( $d !== '.' && $d !== '/' && !is_dir( $d ) ) $d = dirname( $d );
        $st = stat( $d );
        if ( $st['mtime'] > $T || $st['ctime'] > $T ) fail( "storage changed after the consistency point: $d (retry)", 3 );
        return false;
    }
    $before = stat( $real );
    if ( $before['mtime'] > $T ) fail( "referenced file newer than the consistency point: $path (retry)", 3 );
    $dest = "$work/var-tree/$path";
    if ( !is_dir( dirname( $dest ) ) ) mkdir( dirname( $dest ), 0755, true );
    if ( !copy( $real, $dest ) ) fail( "cannot copy $path" );
    clearstatcache();
    $after = stat( $real );
    if ( $after['ino'] != $before['ino'] || $after['size'] != $before['size'] || $after['mtime'] != $before['mtime'] || $after['ctime'] != $before['ctime'] )
        fail( "file changed while it was copied: $path (retry)", 3 );
    touch( $dest, $before['mtime'] );
    chmod( $dest, 0644 );
    $files[$path] = array( 'size' => $before['size'], 'mtime' => $before['mtime'], 'sha256' => hash_file( 'sha256', $dest ) );
    return true;
}

foreach ( $fileTables as $t => $w )
{
    if ( !isset( $has[$t] ) ) continue;
    $res = $db->query( "SELECT * FROM `$t` WHERE $w" );
    $fields = $res->fetch_fields();
    $names = array(); foreach ( $fields as $f ) $names[] = $f->name;
    $keep = array();
    while ( $row = $res->fetch_row() )
    {
        $r = array_combine( $names, $row );
        if ( $t === 'ezimagefile' ) $path = $r['filepath'];
        else
        {
            $group = explode( '/', $r['mime_type'] )[0];
            $path = null;
            foreach ( array( 'var/plain_site/storage/original', 'var/storage/original' ) as $base )
                if ( file_exists( "$base/$group/{$r['filename']}" ) ) { $path = "$base/$group/{$r['filename']}"; break; }
            if ( $path === null ) $path = "var/plain_site/storage/original/$group/{$r['filename']}";
        }
        if ( capture( $path, $T, $work, $files, $storageRe, $forbidRe ) ) $keep[] = $row;
        else $stale++;
    }
    $res->free();
    $counts[$t] = dumpRows( $db, $out, $t, null, array( 'fields' => $fields, 'rows' => $keep ) );
}

// ---- ezuser, rewritten as ezmirror.sh did ------------------------------------
fwrite( $out, "-- ezuser: logins replaced by user<id>, emails blank, hashes dropped (as ezmirror.sh did)\n" );
$n = 0;
$q = $db->query( "SELECT contentobject_id, login FROM ezuser ORDER BY contentobject_id" );
while ( $r = $q->fetch_row() )
{
    $id = (int)$r[0];
    $login = in_array( $r[1], array( 'admin', 'anonymous' ), true ) ? $r[1] : "user$id";
    $hash = $r[1] === 'admin' ? 'publish' : '';
    $type = $r[1] === 'admin' ? 5 : 0;
    fwrite( $out, "INSERT INTO `ezuser` (contentobject_id,login,email,password_hash,password_hash_type) VALUES ($id,'$login','','$hash',$type);\n" );
    $n++;
}
$counts['ezuser'] = $n;
fwrite( $out, "SET FOREIGN_KEY_CHECKS=1;\n-- end of mirror\n" );
fclose( $out );
$db->query( "COMMIT" );
$db->close();

ksort( $files );
file_put_contents( "$work/capture.json", json_encode( array(
    'consistency_point_epoch' => sprintf( '%.6f', $T ),
    'consistency_point_utc'   => gmdate( 'Y-m-d\TH:i:s', (int)$T ) . sprintf( '.%06dZ', ( $T - floor( $T ) ) * 1e6 ),
    'db_server'               => 'MariaDB primary',  // 2026-12-14: no internal host:port in the public manifest
    'db_version'              => $srv['v'],
    'db_server_time_at_snapshot' => $srv['n'],
    'gtid_binlog_pos'         => $srv['g'],
    'gtid_current_pos'        => $srv['gc'],
    'tables_with_structure'   => count( $allTables ),
    'rows'                    => $counts,
    'stale_file_rows_left_out' => $stale,
    'files'                   => $files,
), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) );
info( sprintf( 'captured %d tables, %d rows, %d files (%d stale rows left out) at %s',
    count( $allTables ), array_sum( $counts ), count( $files ), $stale, gmdate( 'Y-m-d H:i:s', (int)$T ) . ' UTC' ) );
