<?php
/**
 * ezpediausers fetch functions (2026-12-13), see ezpediaUserDirectory:
 *   fetch( 'ezpediausers', 'directory', hash( 'sort', 'active'|'newest'|'name', 'q', '', 'letter', '', 'offset', 0, 'limit', 24 ) )
 *   fetch( 'ezpediausers', 'profile', hash( 'user_id', 123, 'offset', 0, 'limit', 25 ) )
 * The class is loaded here as well, so the functions work before the autoload array is regenerated.
 * @license GNU General Public License v2.0 (or any later version)
 */
if ( !class_exists( 'ezpediaUserDirectory', false ) )
    require_once __DIR__ . '/../../classes/ezpediauserdirectory.php';

$FunctionList = array();
$FunctionList['directory'] = array( 'name' => 'directory',
                                    'operation_types' => array( 'read' ),
                                    'call_method' => array( 'class' => 'ezpediaUserDirectory',
                                                            'method' => 'fetchDirectory' ),
                                    'parameter_type' => 'standard',
                                    'parameters' => array( array( 'name' => 'sort', 'type' => 'string', 'required' => false, 'default' => 'active' ),
                                                           array( 'name' => 'q', 'type' => 'string', 'required' => false, 'default' => '' ),
                                                           array( 'name' => 'letter', 'type' => 'string', 'required' => false, 'default' => '' ),
                                                           array( 'name' => 'offset', 'type' => 'integer', 'required' => false, 'default' => 0 ),
                                                           array( 'name' => 'limit', 'type' => 'integer', 'required' => false, 'default' => 24 ) ) );
$FunctionList['profile'] = array( 'name' => 'profile',
                                  'operation_types' => array( 'read' ),
                                  'call_method' => array( 'class' => 'ezpediaUserDirectory',
                                                          'method' => 'fetchProfile' ),
                                  'parameter_type' => 'standard',
                                  'parameters' => array( array( 'name' => 'user_id', 'type' => 'integer', 'required' => true ),
                                                         array( 'name' => 'offset', 'type' => 'integer', 'required' => false, 'default' => 0 ),
                                                         array( 'name' => 'limit', 'type' => 'integer', 'required' => false, 'default' => 25 ) ) );
