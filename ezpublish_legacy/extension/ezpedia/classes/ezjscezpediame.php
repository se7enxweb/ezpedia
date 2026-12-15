<?php
/**
 * ezjscore server function for signed-in pages from the shared cache (ezpedia2027, 2026-12-14):
 *
 *   GET /ezjscore/call/ezpediame::state::<node id>::<post object ids, "." separated or "-">::<forum slots or "-">?ContentType=json
 *   -> { "logged_in": true, "user_id": 14, "html": { "account": "...", "create": "...", "users": "..." },
 *        "post_edit": { "<object id>": "<form>" }, "forum_actions": { "<node>-<class>": "<slot>" }, "edit_suffix": "/f/eng-US" }
 *
 * The front cache serves a signed-in visitor the page it keeps for everybody, rendered for nobody; ezpedia2027-me.js
 * asks this once per page for the parts that depend on the visitor and puts them into the page's [data-ezp-me]
 * slots. Every part is rendered by the template a page rendered for the visitor uses (page_top.tpl,
 * menubox/create_box.tpl, menubox/users_box.tpl, parts/forum_actions.tpl, parts/forum_post_edit.tpl), so both
 * ways give the same markup. Anonymous visitors get { "logged_in": false } and nothing else. Never cached
 * (Cache-Control: private, no-store): the answer is the visitor's own.
 *
 * @license GNU General Public License v2.0 (or any later version)
 */
class ezjscEzpediaMe extends ezjscServerFunctions
{
    /** posts and forum slots looked at, at most */
    const MAX_POSTS = 200;
    const MAX_ACTIONS = 10;

    public static function state( $args = array() )
    {
        if ( !headers_sent() )
            header( 'Cache-Control: private, no-store' );

        $user = eZUser::currentUser();
        if ( !$user instanceof eZUser || !$user->isRegistered() )
            return array( 'logged_in' => false );

        $nodeID = isset( $args[0] ) ? (int)$args[0] : 0;
        $node = $nodeID > 0 ? eZContentObjectTreeNode::fetch( $nodeID ) : null;
        if ( !$node instanceof eZContentObjectTreeNode || !$node->canRead() )
            $node = null;

        $tpl = eZTemplate::factory();
        $tpl->setVariable( 'module_result', $node ? array( 'node_id' => (int)$node->attribute( 'node_id' ) ) : array() );

        $result = array( 'logged_in' => true, 'user_id' => (int)$user->attribute( 'contentobject_id' ), 'html' => array() );
        // the namespace pages' remembered page size (ezpreference ezpedia_list_limit, owner 2026-12-14), '' when none
        $limit = (string)eZPreferences::value( 'ezpedia_list_limit', $user );
        $result['list_limit'] = preg_match( '/^(25|50|100|250|500|0)$/', $limit ) ? $limit : '';
        $result['html']['account'] = trim( $tpl->fetch( 'design:page_top.tpl' ) );
        $tpl->setVariable( 'parentClass', 'wiki_namespace' );
        $tpl->setVariable( 'createClassID', 17 );
        $result['html']['create'] = trim( $tpl->fetch( 'design:menubox/create_box.tpl' ) );
        $result['html']['users'] = trim( $tpl->fetch( 'design:menubox/users_box.tpl' ) );
        $result['edit_suffix'] = trim( $tpl->fetch( 'design:parts/me_edit_suffix.tpl' ) );

        // the Edit buttons of the posts the visitor may edit (their own, by the Owner limitation of their role)
        $result['post_edit'] = new stdClass();
        foreach ( array_slice( self::idList( isset( $args[1] ) ? $args[1] : '' ), 0, self::MAX_POSTS ) as $objectID )
        {
            $object = eZContentObject::fetch( $objectID );
            if ( $object instanceof eZContentObject && $object->canEdit() )
            {
                $tpl->setVariable( 'object_id', $objectID );
                $result['post_edit']->{$objectID} = trim( $tpl->fetch( 'design:parts/forum_post_edit.tpl' ) );
            }
        }

        // the forum's posting buttons ("New topic", "Reply", or the login offer), slot included
        $result['forum_actions'] = new stdClass();
        foreach ( array_slice( explode( '.', isset( $args[2] ) ? (string)$args[2] : '' ), 0, self::MAX_ACTIONS ) as $slot )
        {
            if ( !preg_match( '/^(\d+)-(forum_topic|forum_reply)$/', $slot, $m ) )
                continue;
            $slotNode = eZContentObjectTreeNode::fetch( (int)$m[1] );
            if ( !$slotNode instanceof eZContentObjectTreeNode || !$slotNode->canRead() )
                continue;
            $tpl->setVariable( 'node', $slotNode );
            $tpl->setVariable( 'class', $m[2] );
            $tpl->setVariable( 'can_create', $slotNode->object()->canCreate() );
            $result['forum_actions']->{$slot} = trim( $tpl->fetch( 'design:parts/forum_actions.tpl' ) );
        }
        return $result;
    }

    /** "12.13.14" -> array( 12, 13, 14 ), positive and unique */
    protected static function idList( $value )
    {
        $ids = array();
        foreach ( explode( '.', (string)$value ) as $id )
        {
            $id = (int)$id;
            if ( $id > 0 )
                $ids[$id] = $id;
        }
        return array_values( $ids );
    }
}
