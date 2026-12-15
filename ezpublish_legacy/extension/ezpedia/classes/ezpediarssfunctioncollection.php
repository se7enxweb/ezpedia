<?php
/**
 * ezpedia's rss fetch functions: subtree_list.
 * Ported 2026-12-09 from the kernel class override in extension/ezpedia (no kernel override any more).
 * @license GNU General Public License v2.0 (or any later version)
 */

class ezpediaRSSFunctionCollection extends eZRSSFunctionCollection
{
    /**
     * fetch( 'rss', 'list' ): every active, valid export, by title. The page heads link each feed from it.
     */
    function fetchList()
    {
        $list = eZPersistentObject::fetchObjectList( ezpediaRSSExport::definition(), null,
                                                     array( 'status' => eZRSSExport::STATUS_VALID, 'active' => 1 ),
                                                     array( 'title' => 'asc', 'access_url' => 'asc' ) );
        return array( 'result' => is_array( $list ) ? $list : array() );
    }

    function fetchSubtreeList( $nodeID, $maxDepth = false )
    {
        $node = eZContentObjectTreeNode::fetch( (int)$nodeID );
        if ( !$node instanceof eZContentObjectTreeNode )
        {
            return array( 'result' => array() );
        }
        $db = eZDB::instance();
        $pathString = $db->escapeString( $node->attribute( 'path_string' ) );
        $subQuery = "SELECT i.rssexport_id FROM ezrss_export_item i, ezcontentobject_tree n
                    WHERE
                        i.rssexport_id=e.id AND
                        i.source_node_id=n.node_id AND
                        n.path_string LIKE '$pathString%'";
        if ( is_numeric( $maxDepth ) )
        {
            $maxQueryDepth = (int)$node->attribute( 'depth' ) + (int)$maxDepth;
            $subQuery .= " AND n.depth <= $maxQueryDepth";
        }
        $result = $db->arrayQuery( "SELECT * FROM ezrss_export e WHERE EXISTS( $subQuery ) ORDER BY title" );
        $rssExports = array();
        foreach ( $result as $row )
        {
            $rssExports[] = new ezpediaRSSExport( $row );
        }
        return array( 'result' => $rssExports );
    }
}
