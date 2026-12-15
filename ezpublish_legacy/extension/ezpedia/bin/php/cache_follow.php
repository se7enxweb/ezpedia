<?php
/**
 * Keeps this node's caches in step with publishes made on another node (2026-12-13, owner).
 *
 * ezpedia is served by two nodes that share the database but keep their caches apart (each has its own var/ and
 * Valkey). A publish clears the caches of the node it ran on only, so the other node kept old namespace pages and
 * lists, and once (a language added on the first node) hid every new article. Run often on the node that does not
 * take the edits (a systemd timer on web): one cheap query reads a signature of the content; when it changed since
 * the last run, all view caches and cache-blocks of this node expire (and the language list when languages changed).
 *
 *   php extension/ezpedia/bin/php/cache_follow.php -s en [--dry-run]
 *
 * @license GNU General Public License v2.0 (or any later version)
 */

require_once 'autoload.php';

$cli = eZCLI::instance();
$script = eZScript::instance( array( 'description' => 'ezpedia: expire this node\'s content caches after a publish elsewhere',
                                     'use-session' => false, 'use-modules' => false, 'use-extensions' => true ) );
$script->startup();
$options = $script->getOptions( '[dry-run]', '', array( 'dry-run' => 'Report a change, expire nothing' ) );
$script->initialize();

$db = eZDB::instance();
$rows = $db->arrayQuery( 'SELECT ( SELECT MAX( modified ) FROM ezcontentobject ) AS newest,
                                 ( SELECT COUNT( * ) FROM ezcontentobject_tree ) AS nodes,
                                 ( SELECT SUM( is_invisible ) FROM ezcontentobject_tree ) AS hidden,
                                 ( SELECT CONCAT( COUNT( * ), \'-\', MAX( id ) ) FROM ezcontent_language ) AS languages' );
if ( !$rows )
{
    $cli->error( 'FAIL: no answer from the database' );
    $script->shutdown( 1 );
}
$content = $rows[0]['newest'] . '/' . $rows[0]['nodes'] . '/' . $rows[0]['hidden'];
$languages = (string)$rows[0]['languages'];

$stateFile = eZSys::cacheDirectory() . '/ezpedia-cache-follow.txt';
$previous = is_file( $stateFile ) ? explode( "\n", (string)file_get_contents( $stateFile ) ) : array();
$changedContent = !isset( $previous[0] ) || $previous[0] !== $content;
$changedLanguages = !isset( $previous[1] ) || $previous[1] !== $languages;

if ( !$previous )
{
    // first run: only remember what was seen
    file_put_contents( $stateFile, $content . "\n" . $languages );
    $cli->output( "PASS: first run, signature recorded ($content, languages $languages)" );
    $script->shutdown( 0 );
}

if ( !$changedContent && !$changedLanguages )
{
    $script->shutdown( 0 );
}

if ( $options['dry-run'] )
{
    $cli->output( 'PASS (dry run): would expire ' . ( $changedContent ? 'view caches and cache-blocks ' : '' ) . ( $changedLanguages ? 'the language list' : '' ) );
    $script->shutdown( 0 );
}

if ( $changedLanguages )
    eZContentLanguage::expireCache();
if ( $changedContent || $changedLanguages )
    eZContentCacheManager::clearAllContentCache( true );

file_put_contents( $stateFile, $content . "\n" . $languages );
$cli->output( 'PASS: expired ' . ( $changedContent ? 'content caches ' : '' ) . ( $changedLanguages ? 'and the language list ' : '' ) . "($content, languages $languages)" );
$script->shutdown( 0 );
