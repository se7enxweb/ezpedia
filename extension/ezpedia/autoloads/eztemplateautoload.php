<?php
/**
 * ezpedia's template operators (2026-12-13): tag_slug, a tag's part of a URL ("legacy 4.x" -> legacy-4-x),
 * the same as ezpediaTagList::slug(), for links to /tags/tag/<slug>.
 * @license GNU General Public License v2.0 (or any later version)
 */
$eZTemplateOperatorArray = array();
$eZTemplateOperatorArray[] = array( 'script' => 'extension/ezpedia/classes/ezpediatagoperators.php',
                                    'class' => 'ezpediaTagOperators',
                                    'operator_names' => array( 'tag_slug' ) );
// ezpedia_change( $object ): the facts and the diff of a change notification mail (2026-12-13)
$eZTemplateOperatorArray[] = array( 'script' => 'extension/ezpedia/classes/ezpediachangemail.php',
                                    'class' => 'ezpediaChangeMail',
                                    'operator_names' => array( 'ezpedia_change' ) );
// ezpedia_translation_urls( $node ): the translation tabs, each translation's own nice URL, native name, flag (2026-12-13)
$eZTemplateOperatorArray[] = array( 'script' => 'extension/ezpedia/classes/ezpediatranslationtabs.php',
                                    'class' => 'ezpediaTranslationTabs',
                                    'operator_names' => array( 'ezpedia_translation_urls' ) );
// ezpedia_article_counts(): English and non-English article counts for the front page (2026-12-14)
$eZTemplateOperatorArray[] = array( 'script' => 'extension/ezpedia/classes/ezpediaarticlecounts.php',
                                    'class' => 'ezpediaArticleCounts',
                                    'operator_names' => array( 'ezpedia_article_counts' ) );
// ezpedia_book(): the offered eZpedia Book (title, edition, version, address, other switched-on languages) for the
// main page's custom tag "ezpediabook" (2026-12-14)
$eZTemplateOperatorArray[] = array( 'script' => 'extension/ezpedia/classes/ezpediabookoperator.php',
                                    'class' => 'ezpediaBookOperator',
                                    'operator_names' => array( 'ezpedia_book' ) );
