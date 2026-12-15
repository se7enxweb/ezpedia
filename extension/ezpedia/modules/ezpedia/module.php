<?php
/**
 * ezpedia module: fetch functions (function_definition.php) and the views of the eZpedia Book (2026-12-14):
 *   ezpedia/book   /<siteaccess>/ezpedia/book: the PDF book of the siteaccess's language (or a "being prepared" page)
 *   ezpedia/books  the admin page: every language's book, its state, and a rebuild button (policy ezpedia/book_admin)
 * @license GNU General Public License v2.0 (or any later version)
 */
$Module = array( 'name' => 'ezpedia' );

$ViewList = array();
$ViewList['book'] = array(
    'script' => 'book.php',
    'functions' => array( 'book' ),
    'params' => array( 'Locale' ) );

$ViewList['books'] = array(
    'script' => 'books.php',
    'functions' => array( 'book_admin' ),
    'default_navigation_part' => 'ezsetupnavigationpart',
    'single_post_actions' => array( 'RebuildButton' => 'Rebuild', 'RebuildAllButton' => 'RebuildAll' ),
    'post_action_parameters' => array( 'Rebuild' => array( 'Locale' => 'Locale' ) ),
    'params' => array() );

$FunctionList = array();
// everybody may read the book (the anonymous role gets ezpedia/book); only administrators rebuild it
$FunctionList['book'] = array();
$FunctionList['book_admin'] = array();
