<?php
/**
 * tags/cloud (/tags): every tag of the articles, sized by how many articles carry it.
 * @license GNU General Public License v2.0 (or any later version)
 */
$tpl = eZTemplate::factory();
$Result = array();
$Result['content'] = $tpl->fetch( 'design:tags/cloud.tpl' );
$Result['path'] = array( array( 'text' => ezpI18n::tr( 'design/ezpedia/tags', 'Tags' ), 'url' => false ) );
$Result['title'] = ezpI18n::tr( 'design/ezpedia/tags', 'Tags' );
