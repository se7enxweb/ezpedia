<?php
/**
 * ezpedia's RSS export item: the nodes of the "updated pages" feed.
 * Ported 2026-12-09 from the kernel class override in extension/ezpedia (no kernel override any more).
 * @license GNU General Public License v2.0 (or any later version)
 */

class ezpediaRSSExportItem extends eZRSSExportItem
{
    static function fetchUpdatedNodeList( $rssSources, $objectListFilter, $limit = 50 )
    {
        // compose parameters for several subtrees
        $nodesParams = array();
        if( is_array( $rssSources ) && count( $rssSources ) )
        {
            foreach( $rssSources as $rssSource )
            {
                // Do not include subnodes
                if ( !intval( $rssSource->Subnodes ) )
                {
                    $depth = 1;
                }
                else // Fetch objects even from subnodes
                {
                    $depth = 0;
                }

                $nodesParams[] = array( 'ParentNodeID' => $rssSource->SourceNodeID,
                                        'ResultID' => $rssSource->ID,
                                        'Depth' => $depth,
                                        'DepthOperator' => 'eq',
                                        'MainNodeOnly' => $objectListFilter['main_node_only'],
                                        'ClassFilterType' => 'include',
                                        'ClassFilterArray' => array( intval( $rssSource->ClassID ) )
                                       );
            }

            // newest first, capped: the feed carries the latest changes, not the whole wiki
            $listParams = array( 'Limit' => max( 1, (int)$limit ),
                                 'SortBy' => array( 'modified', false )
                                );

            $nodeList = eZContentObjectTreeNode::subTreeMultiPaths( $nodesParams, $listParams );
        }
        else
            $nodeList = null;
        return $nodeList;
    }
}
