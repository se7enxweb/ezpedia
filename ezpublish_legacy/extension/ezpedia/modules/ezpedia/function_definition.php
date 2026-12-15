<?php
/**
 * ezpedia fetch functions.
 *   fetch( 'ezpedia', 'recent', hash( 'sort', 'modified'|'published', 'offset', 0, 'limit', 50, 'class_filter', array( ... ), 'class_filter_type', 'include'|'exclude' ) )
 *   -> hash( 'items', array of plain hashes, 'count', int ); see ezpediaRecentList.
 * @license GNU General Public License v2.0 (or any later version)
 */
$FunctionList = array();
$FunctionList['recent'] = array( 'name' => 'recent',
                                 'operation_types' => array( 'read' ),
                                 'call_method' => array( 'class' => 'ezpediaRecentList',
                                                         'method' => 'fetchPage' ),
                                 'parameter_type' => 'standard',
                                 'parameters' => array( array( 'name' => 'sort', 'type' => 'string', 'required' => false, 'default' => 'modified' ),
                                                        array( 'name' => 'offset', 'type' => 'integer', 'required' => false, 'default' => 0 ),
                                                        array( 'name' => 'limit', 'type' => 'integer', 'required' => false, 'default' => 50 ),
                                                        array( 'name' => 'class_filter', 'type' => 'array', 'required' => false, 'default' => null ),
                                                        array( 'name' => 'class_filter_type', 'type' => 'string', 'required' => false, 'default' => 'include' ),
                                                        array( 'name' => 'namespace', 'type' => 'string', 'required' => false, 'default' => '' ),
                                                        array( 'name' => 'with_namespaces', 'type' => 'bool', 'required' => false, 'default' => false ) ) );
// fetch( 'ezpedia', 'namespace_list', hash( 'node_id', ..., 'sort_field', 'name', 'sort_asc', true(), 'offset', 0, 'limit', 75 ) ):
// the articles right under a namespace from the cached /updated list (ezpedia2027 namespace pages, 2026-12-13)
$FunctionList['namespace_list'] = array( 'name' => 'namespace_list',
                                         'operation_types' => array( 'read' ),
                                         'call_method' => array( 'class' => 'ezpediaRecentList',
                                                                 'method' => 'fetchNamespacePage' ),
                                         'parameter_type' => 'standard',
                                         'parameters' => array( array( 'name' => 'node_id', 'type' => 'integer', 'required' => true ),
                                                                array( 'name' => 'sort_field', 'type' => 'string', 'required' => false, 'default' => 'name' ),
                                                                array( 'name' => 'sort_asc', 'type' => 'bool', 'required' => false, 'default' => true ),
                                                                array( 'name' => 'offset', 'type' => 'integer', 'required' => false, 'default' => 0 ),
                                                                array( 'name' => 'limit', 'type' => 'integer', 'required' => false, 'default' => 75 ) ) );
// fetch( 'ezpedia', 'discussion_list', hash( 'filter', '', 'offset', 0, 'limit', 24 ) ): the forum topics of /discussion,
// grouped from the cached forum list (ezpedia2027, 2026-12-13); see ezpediaRecentList::fetchDiscussionPage
$FunctionList['discussion_list'] = array( 'name' => 'discussion_list',
                                          'operation_types' => array( 'read' ),
                                          'call_method' => array( 'class' => 'ezpediaRecentList',
                                                                  'method' => 'fetchDiscussionPage' ),
                                          'parameter_type' => 'standard',
                                          'parameters' => array( array( 'name' => 'filter', 'type' => 'string', 'required' => false, 'default' => '' ),
                                                                 array( 'name' => 'offset', 'type' => 'integer', 'required' => false, 'default' => 0 ),
                                                                 array( 'name' => 'limit', 'type' => 'integer', 'required' => false, 'default' => 24 ),
                                                                 array( 'name' => 'forum', 'type' => 'integer', 'required' => false, 'default' => 0 ) ) );
// fetch( 'ezpedia', 'forum_thread', hash( 'node_id', ..., 'offset', 0, 'limit', 20 ) ): a topic and a page of its replies
// from the cached forum list (ezpedia2027 topic pages, 2026-12-13); see ezpediaRecentList::fetchForumThread
$FunctionList['forum_thread'] = array( 'name' => 'forum_thread',
                                       'operation_types' => array( 'read' ),
                                       'call_method' => array( 'class' => 'ezpediaRecentList',
                                                               'method' => 'fetchForumThread' ),
                                       'parameter_type' => 'standard',
                                       'parameters' => array( array( 'name' => 'node_id', 'type' => 'integer', 'required' => true ),
                                                              array( 'name' => 'offset', 'type' => 'integer', 'required' => false, 'default' => 0 ),
                                                              array( 'name' => 'limit', 'type' => 'integer', 'required' => false, 'default' => 20 ) ) );
// fetch( 'ezpedia', 'activity_merge', hash( 'articles', ..., 'git', ..., 'discussions', ..., 'limit', 15 ) ): the main page's
// "All activity" tab, the three lists merged newest first (no query); see ezpediaRecentList::mergeActivity
$FunctionList['activity_merge'] = array( 'name' => 'activity_merge',
                                         'operation_types' => array( 'read' ),
                                         'call_method' => array( 'class' => 'ezpediaRecentList',
                                                                 'method' => 'mergeActivity' ),
                                         'parameter_type' => 'standard',
                                         'parameters' => array( array( 'name' => 'articles', 'type' => 'array', 'required' => false, 'default' => array() ),
                                                                array( 'name' => 'git', 'type' => 'array', 'required' => false, 'default' => array() ),
                                                                array( 'name' => 'discussions', 'type' => 'array', 'required' => false, 'default' => array() ),
                                                                array( 'name' => 'limit', 'type' => 'integer', 'required' => false, 'default' => 15 ) ) );
// fetch( 'ezpedia', 'ecosystem', hash( 'limit', 3 ) ): the newest posts of the Exponential ecosystem's news and blogs,
// read from the file the cronjob part "ecosystemfeeds" writes (never the network); see ezpediaEcosystemFeeds.
$FunctionList['ecosystem'] = array( 'name' => 'ecosystem',
                                    'operation_types' => array( 'read' ),
                                    'call_method' => array( 'class' => 'ezpediaEcosystemFeeds',
                                                            'method' => 'fetchList' ),
                                    'parameter_type' => 'standard',
                                    'parameters' => array( array( 'name' => 'limit', 'type' => 'integer', 'required' => false, 'default' => 3 ) ) );
// fetch( 'ezpedia', 'ecosystem_latest', hash( 'limit', 8 ) ): the newest posts of all those sources merged, newest first
$FunctionList['ecosystem_latest'] = array( 'name' => 'ecosystem_latest',
                                           'operation_types' => array( 'read' ),
                                           'call_method' => array( 'class' => 'ezpediaEcosystemFeeds',
                                                                   'method' => 'fetchLatest' ),
                                           'parameter_type' => 'standard',
                                           'parameters' => array( array( 'name' => 'limit', 'type' => 'integer', 'required' => false, 'default' => 8 ) ) );
