<?php
/**
 * ezpedia tag fetch functions (see ezpediaTagList):
 *   fetch( 'tags', 'cloud', hash( 'limit', 0 ) ), fetch( 'tags', 'top', hash( 'limit', 12 ) ),
 *   fetch( 'tags', 'articles', hash( 'slug', 'caching', 'offset', 0, 'limit', 25 ) )
 * @license GNU General Public License v2.0 (or any later version)
 */
$FunctionList = array();
$FunctionList['cloud'] = array( 'name' => 'cloud', 'operation_types' => array( 'read' ),
                                'call_method' => array( 'class' => 'ezpediaTagList', 'method' => 'fetchCloud' ),
                                'parameter_type' => 'standard',
                                'parameters' => array( array( 'name' => 'limit', 'type' => 'integer', 'required' => false, 'default' => 0 ) ) );
$FunctionList['top'] = array( 'name' => 'top', 'operation_types' => array( 'read' ),
                              'call_method' => array( 'class' => 'ezpediaTagList', 'method' => 'fetchTop' ),
                              'parameter_type' => 'standard',
                              'parameters' => array( array( 'name' => 'limit', 'type' => 'integer', 'required' => false, 'default' => 12 ) ) );
$FunctionList['articles'] = array( 'name' => 'articles', 'operation_types' => array( 'read' ),
                                   'call_method' => array( 'class' => 'ezpediaTagList', 'method' => 'fetchArticles' ),
                                   'parameter_type' => 'standard',
                                   'parameters' => array( array( 'name' => 'slug', 'type' => 'string', 'required' => true ),
                                                          array( 'name' => 'offset', 'type' => 'integer', 'required' => false, 'default' => 0 ),
                                                          array( 'name' => 'limit', 'type' => 'integer', 'required' => false, 'default' => 25 ) ) );
