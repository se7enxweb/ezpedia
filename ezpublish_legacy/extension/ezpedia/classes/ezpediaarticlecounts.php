<?php
/**
 * ezpedia_article_counts(): the number of published wiki articles in English (eng-US) and the number of articles
 * that have at least one non-English translation (2026-12-14). One query, cached for 10 minutes per node.
 * Template: {def $c=ezpedia_article_counts()} {$c.english} {$c.nonenglish}
 *
 * @license GNU General Public License v2.0 (or any later version)
 */
class ezpediaArticleCounts
{
    const CACHE_TTL = 600;

    function operatorList()
    {
        return array( 'ezpedia_article_counts' );
    }

    function namedParameterPerOperator()
    {
        return true;
    }

    function namedParameterList()
    {
        return array( 'ezpedia_article_counts' => array() );
    }

    function modify( $tpl, $operatorName, $operatorParameters, $rootNamespace, $currentNamespace, &$operatorValue, $namedParameters )
    {
        $operatorValue = self::counts();
    }

    /**
     * @return array( 'english' => int, 'nonenglish' => int )
     */
    static function counts()
    {
        $file = eZSys::cacheDirectory() . '/ezpedia-article-counts.php';
        if ( is_file( $file ) && ( time() - filemtime( $file ) ) < self::CACHE_TTL )
        {
            $cached = include $file;
            if ( is_array( $cached ) && isset( $cached['english'], $cached['nonenglish'] ) )
            {
                return $cached;
            }
        }
        $counts = self::compute();
        eZFile::create( basename( $file ), dirname( $file ), '<?php return ' . var_export( $counts, true ) . ';' );
        return $counts;
    }

    protected static function compute()
    {
        $db = eZDB::instance();
        $class = eZContentClass::fetchByIdentifier( 'wiki_article' );
        $english = eZContentLanguage::fetchByLocale( 'eng-US' );
        if ( !$class || !$english )
        {
            return array( 'english' => 0, 'nonenglish' => 0 );
        }
        $classID = (int)$class->attribute( 'id' );
        $englishBit = (int)$english->attribute( 'id' );
        // bit 0 is "always available"; every other bit except eng-US is a non-English language
        $otherMask = 0;
        foreach ( eZContentLanguage::fetchList() as $language )
        {
            if ( (int)$language->attribute( 'id' ) !== $englishBit )
            {
                $otherMask |= (int)$language->attribute( 'id' );
            }
        }
        // published articles that have a visible location in the content tree (node 2 and below)
        $base = "FROM ezcontentobject o WHERE o.contentclass_id = $classID AND o.status = 1
                 AND EXISTS ( SELECT 1 FROM ezcontentobject_tree t WHERE t.contentobject_id = o.id
                              AND t.path_string LIKE '/1/2/%' AND t.is_invisible = 0 )";
        $rowsEnglish = $db->arrayQuery( "SELECT COUNT(*) AS n $base AND ( o.language_mask & $englishBit ) > 0" );
        $rowsOther = $db->arrayQuery( "SELECT COUNT(*) AS n $base AND ( o.language_mask & $otherMask ) > 0" );
        return array(
            'english' => (int)$rowsEnglish[0]['n'],
            'nonenglish' => (int)$rowsOther[0]['n'],
        );
    }
}
