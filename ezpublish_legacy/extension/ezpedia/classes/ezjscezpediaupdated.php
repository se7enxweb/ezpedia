<?php
/**
 * ezjscore server function for the "Updated" page's live updates (ezpedia2027, owner 2026-12-13):
 *
 *   GET /ezjscore/call/ezpediaupdated::signature[::<namespace>]?ContentType=json
 *   GET /ezjscore/call/ezpediaupdated::newest[::<namespace>]?ContentType=json       (/new, 2026-12-13)
 *   GET /ezjscore/call/ezpediaupdated::nspage::<node id>[::name]?ContentType=json  (namespace pages)
 *   GET /ezjscore/call/ezpediaupdated::discussions[::<filter>]?ContentType=json   (/discussion, 2026-12-13)
 *   -> { "sig": "...", "newest": <timestamp>, "count": <n>, "namespace": "exp" }
 *
 * The answer is the signature of the list /updated shows (forum topics and replies left out), read from a small cache
 * file (ezpediaRecentList::signature). It carries an ETag; a poll with a matching If-None-Match gets 304 and no body.
 * Public data (only what the visitor may read), so no Functions[] limit in ezjscore.ini.
 *
 * @license GNU General Public License v2.0 (or any later version)
 */
class ezjscEzpediaUpdated extends ezjscServerFunctions
{
    public static function signature( $args = array() )
    {
        $namespace = isset( $args[0] ) ? (string)$args[0] : '';
        return self::answer( ezpediaRecentList::signature( 'modified', array( 'forum_topic', 'forum_reply' ), 'exclude', $namespace ) );
    }

    /** /new: ezpediaupdated::newest[::<namespace>], the list sorted by first publication */
    public static function newest( $args = array() )
    {
        return self::answer( ezpediaRecentList::signature( 'published', array(), 'include', isset( $args[0] ) ? (string)$args[0] : '' ) );
    }

    /** a namespace page: ezpediaupdated::nspage::<node id>[::name] */
    public static function nspage( $args = array() )
    {
        return self::answer( ezpediaRecentList::namespacePageSignature( isset( $args[0] ) ? (int)$args[0] : 0, isset( $args[1] ) ? (string)$args[1] : '' ) );
    }

    /** /discussion: ezpediaupdated::discussions[::<filter>] (unanswered or f<forum node id>), the same answer shape */
    public static function discussions( $args = array() )
    {
        return self::answer( ezpediaRecentList::discussionSignature( isset( $args[0] ) ? (string)$args[0] : '' ) );
    }

    /** The signature with its ETag; a matching If-None-Match is answered 304 without a body. */
    protected static function answer( array $result )
    {
        $etag = '"upd-' . $result['sig'] . '"';
        if ( !headers_sent() )
        {
            header( 'ETag: ' . $etag );
            header( 'Cache-Control: private, max-age=20, must-revalidate' );
            $match = isset( $_SERVER['HTTP_IF_NONE_MATCH'] ) ? trim( (string)$_SERVER['HTTP_IF_NONE_MATCH'] ) : '';
            if ( $match !== '' && ( $match === $etag || $match === 'W/' . $etag ) )
            {
                http_response_code( 304 );
                eZExecution::cleanExit();
            }
        }
        return $result;
    }
}
