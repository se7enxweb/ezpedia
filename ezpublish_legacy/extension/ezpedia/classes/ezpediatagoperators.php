<?php
/**
 * The template operator tag_slug: {tag_slug( $keyword )} or {$keyword|tag_slug}, see ezpediaTagList::slug().
 * @license GNU General Public License v2.0 (or any later version)
 */
class ezpediaTagOperators
{
    function operatorList()
    {
        return array( 'tag_slug' );
    }

    function namedParameterPerOperator()
    {
        return true;
    }

    function namedParameterList()
    {
        return array( 'tag_slug' => array( 'keyword' => array( 'type' => 'string', 'required' => false, 'default' => null ) ) );
    }

    function modify( $tpl, $operatorName, $operatorParameters, $rootNamespace, $currentNamespace, &$operatorValue, $namedParameters )
    {
        $keyword = $namedParameters['keyword'] !== null ? $namedParameters['keyword'] : $operatorValue;
        $operatorValue = ezpediaTagList::slug( (string)$keyword );
    }
}
