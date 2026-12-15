<?php
/**
 * Template operator ezpedia_book() (2026-12-14): the eZpedia Book as the main page offers it (custom tag "ezpediabook"):
 *   hash( title, edition, version, label, url, pages, size, built, others )
 * - the book offered for the current siteaccess: its language's when that one is switched on, else the English one;
 * - edition and version from the build's own metadata (the .json next to the PDF), the settings before a build;
 * - url: /<siteaccess>/ezpedia/book (relative, give it to |ezroot);
 * - others: hash( locale, name, url ) of every other language that is switched on (EnabledLanguages[],
 *   MinTranslatedShare), the offered one left out.
 * @license GNU General Public License v2.0 (or any later version)
 */
class ezpediaBookOperator
{
    function operatorList()
    {
        return array( 'ezpedia_book' );
    }

    function namedParameterPerOperator()
    {
        return true;
    }

    function namedParameterList()
    {
        return array( 'ezpedia_book' => array() );
    }

    function modify( $tpl, $operatorName, $operatorParameters, $rootNamespace, $currentNamespace, &$operatorValue, $namedParameters )
    {
        $operatorValue = self::info();
    }

    static function info()
    {
        $current = ezpediaBook::currentLocale();
        $locale = ezpediaBook::isEnabled( $current ) ? $current : ezpediaBook::fallbackLocale();
        $sa = ezpediaBook::siteaccessFor( $locale );
        $file = ezpediaBook::localFile( $locale );
        $edition = $file && !empty( $file['edition'] ) ? (string)$file['edition'] : ezpediaBook::edition();
        $version = $file && !empty( $file['version'] ) ? (string)$file['version'] : ezpediaBook::version();
        $title = ezpediaBook::tr( 'The eZpedia Book' );
        $others = array();
        foreach ( ezpediaBook::languages() as $l => $s )
            if ( $l !== $locale && ezpediaBook::isEnabled( $l ) )
                $others[] = array( 'locale' => $l, 'name' => ezpediaBook::languageName( $l ), 'url' => '/' . $s . '/ezpedia/book' );
        return array( 'title' => $title, 'edition' => $edition, 'version' => $version,
                      'label' => $title . ' : ' . $edition . ' ' . ezpediaBook::tr( 'Edition' ) . ' : ' . $version,
                      'locale' => $locale, 'url' => '/' . $sa . '/ezpedia/book',
                      'pages' => $file && isset( $file['pages'] ) ? (int)$file['pages'] : 0,
                      'size' => $file ? (int)$file['size'] : 0,
                      'built' => $file && isset( $file['built'] ) ? (int)$file['built'] : 0,
                      'others' => $others );
    }
}
