<?php
/**
 * ezpedia's tags (2026-12-13): /tags (every tag, sized by use) and /tags/tag/<slug> (the articles of a tag, newest
 * change first, 25 a page). Data: ezpediaTagList. Readable by everybody (site.ini PolicyOmitList[]=tags).
 * @license GNU General Public License v2.0 (or any later version)
 */
$Module = array( 'name' => 'ezpedia tags' );

$ViewList = array();
$ViewList['cloud'] = array( 'script' => 'cloud.php',
                            'functions' => array(),
                            'params' => array() );
$ViewList['tag'] = array( 'script' => 'tag.php',
                          'functions' => array(),
                          'params' => array( 'Slug' ),
                          'unordered_params' => array( 'offset' => 'Offset' ) );

$FunctionList = array();
