<?php
/**
 * Cronjob part "ezpediabook": build the eZpedia Book of every language that needs it (requested in the admin,
 * missing, or content changed and older than [BookSettings] MinRebuildAge), each in its own process.
 *   php runcronjobs.php -q -s en ezpediabook
 * @license GNU General Public License v2.0 (or any later version)
 */
$php = (string)ezpediaBook::setting( 'PhpBinary', '' );
$done = ezpediaBookBuilder::runQueue( function ( $text ) use ( $cli ) { $cli->output( $text ); }, array(), false, $php !== '' ? $php : null );
$cli->output( sprintf( 'ezpediabook: %d language(s) built', count( $done ) ) );
