#!/usr/bin/env php
<?php
/**
 * The eZpedia Book: build the PDF books (one per language) in the background. Run in the ezpedia root as the site user:
 *
 *   php extension/ezpedia/bin/php/book.php -s en --queue              every language that needs a build (the timer)
 *   php extension/ezpedia/bin/php/book.php -s en --queue --force      every language, now
 *   php extension/ezpedia/bin/php/book.php -s en --queue --only=eng-US,ger-DE
 *   php extension/ezpedia/bin/php/book.php -s de --build=ger-DE       one language in this process (its siteaccess)
 *   php extension/ezpedia/bin/php/book.php -s en --request=all        ask for a rebuild (as the admin button does)
 *   php extension/ezpedia/bin/php/book.php -s en --status             state of every language
 *
 * A build runs with the siteaccess of its language (its translations of the book's strings); --queue starts one child
 * process per language for that. See classes/ezpediabook.php and classes/ezpediabookbuilder.php.
 *
 * @license GNU General Public License v2.0 (or any later version)
 */
require_once 'autoload.php';

$cli = eZCLI::instance();
$script = eZScript::instance( array( 'description' => 'The eZpedia Book: build the PDF of each language',
                                     'use-session' => false, 'use-modules' => true, 'use-extensions' => true ) );
$script->startup();
$options = $script->getOptions( '[queue][force][only:][max:][build:][request:][status]', '',
    array( 'queue' => 'build every language that needs it (requested, missing, content changed)',
           'force' => 'with --queue: every language, whatever its state',
           'only' => 'with --queue: these locales only (comma separated)',
           'max' => 'with --queue: stop after this many builds',
           'build' => 'build this locale in this process (run with its siteaccess)',
           'request' => 'ask for a rebuild of a locale or "all"',
           'status' => 'state of every language' ) );
$script->initialize();

$out = function ( $text ) use ( $cli ) { $cli->output( date( 'H:i:s ' ) . $text ); };
$exit = 0;

if ( $options['build'] )
{
    $locale = (string)$options['build'];
    $sa = ezpediaBook::siteaccessFor( $locale );
    if ( !$sa )
    {
        $cli->error( "unknown book language: $locale" );
        $script->shutdown( 1 );
    }
    $current = isset( $GLOBALS['eZCurrentAccess']['name'] ) ? $GLOBALS['eZCurrentAccess']['name'] : '';
    if ( $current !== $sa )
        $cli->warning( "running with siteaccess $current, the book of $locale is $sa: its strings may not be translated" );
    $exit = ezpediaBookBuilder::buildLocale( $locale, $out ) ? 0 : 2;
}
elseif ( $options['queue'] )
{
    $only = $options['only'] ? array_filter( array_map( 'trim', explode( ',', (string)$options['only'] ) ) ) : array();
    $php = (string)ezpediaBook::setting( 'PhpBinary', '' );
    $done = ezpediaBookBuilder::runQueue( $out, $only, (bool)$options['force'], $php !== '' ? $php : null, (int)$options['max'] );
    $failed = array_filter( $done, function ( $r ) { return !$r['ok']; } );
    $out( sprintf( 'queue: %d built, %d failed', count( $done ) - count( $failed ), count( $failed ) ) );
    $exit = $failed ? 2 : 0;
}
elseif ( $options['request'] )
{
    $locale = (string)$options['request'];
    $exit = ezpediaBook::requestRebuild( $locale ) ? 0 : 1;
    $out( $exit ? "unknown book language: $locale" : "rebuild requested: $locale" );
}
else
{
    foreach ( ezpediaBook::overview() as $row )
        $cli->output( sprintf( '%-7s %-4s %-9s %5d p %7.1f MB %5d ch %5d tr %s %6.0fs %s%s', $row['locale'], $row['siteaccess'], $row['status'],
            $row['pages'], $row['size'] / 1048576, $row['chapters'], $row['translated'],
            $row['built'] ? date( 'Y-m-d H:i', $row['built'] ) : '----------------', $row['seconds'],
            $row['here'] ? 'here' : 'not here', $row['error'] !== '' ? ' ' . $row['error'] : '' ) );
}

$script->shutdown( $exit );
