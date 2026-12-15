<?php
/**
 * The template operator ezpedia_translation_urls (ezpedia2027 translation tabs, owner 2026-12-13):
 *
 *   {def $tabs=ezpedia_translation_urls( $node )}
 *
 * One entry per translation of the node's object that has a site (wiki.ini [RegionalSettings] SiteURLList), in the
 * order of the language menu (LanguageMenu[]): hash( locale, http_locale, name (the native language name without the
 * country), full_name (as the sidebar shows it), intl_name, dir (ltr|rtl), url (the translation's own nice URL on its siteaccess, host-relative: the path of SiteURLList +
 * the node's URL alias in that language; the switchlanguage address only if the node has no alias), direct (true
 * when the URL is the nice alias), flag (the flag image URL, LanguageMenuFlag[] or the kernel's share/icons/flags),
 * family (a language family key for the tab's color), current (the language of this siteaccess) ).
 *
 * The list is kept in a small cache file per node until content changes (the content view cache expiry, which
 * every publish, move or new translation sets); only "current" is worked out per request.
 *
 * @license GNU General Public License v2.0 (or any later version)
 */
class ezpediaTranslationTabs
{
    /** locale prefix => language family (the tab's color) */
    static $Families = array(
        'eng' => 'germanic', 'ger' => 'germanic', 'dut' => 'germanic', 'swe' => 'germanic', 'dan' => 'germanic', 'nor' => 'germanic',
        'fre' => 'romance', 'esl' => 'romance', 'por' => 'romance', 'ita' => 'romance', 'ron' => 'romance', 'fil' => 'romance',
        'pol' => 'slavic', 'rus' => 'slavic', 'ukr' => 'slavic', 'cze' => 'slavic',
        'chi' => 'eastasian', 'jpn' => 'eastasian', 'kor' => 'eastasian',
        'hin' => 'indic', 'ben' => 'indic', 'urd' => 'indic', 'mar' => 'indic', 'tel' => 'indic', 'tam' => 'indic',
        'pan' => 'indic', 'guj' => 'indic', 'kan' => 'indic', 'mal' => 'indic',
        'ara' => 'westasian', 'fas' => 'westasian', 'heb' => 'westasian', 'tur' => 'westasian',
        'ind' => 'seasian', 'msa' => 'seasian', 'vie' => 'seasian', 'tha' => 'seasian', 'mya' => 'seasian',
        'swa' => 'african', 'hau' => 'african',
        'ell' => 'other', 'hun' => 'other', 'fin' => 'other',
    );

    function operatorList()
    {
        return array( 'ezpedia_translation_urls' );
    }

    function namedParameterPerOperator()
    {
        return true;
    }

    function namedParameterList()
    {
        return array( 'ezpedia_translation_urls' => array( 'node' => array( 'type' => 'object', 'required' => false, 'default' => null ) ) );
    }

    function modify( $tpl, $operatorName, $operatorParameters, $rootNamespace, $currentNamespace, &$operatorValue, $namedParameters )
    {
        $node = $namedParameters['node'] !== null ? $namedParameters['node'] : $operatorValue;
        $operatorValue = $node instanceof eZContentObjectTreeNode ? self::forNode( $node ) : array();
    }

    /** The tabs of a node, see the class comment. */
    static function forNode( eZContentObjectTreeNode $node )
    {
        $here = eZINI::instance()->variable( 'RegionalSettings', 'ContentObjectLocale' );
        $list = self::cached( $node );
        foreach ( $list as $i => $tab )
            $list[$i]['current'] = $tab['locale'] === $here;
        return $list;
    }

    protected static function cached( eZContentObjectTreeNode $node )
    {
        static $memo = array();
        $nodeID = (int)$node->attribute( 'node_id' );
        if ( isset( $memo[$nodeID] ) )
            return $memo[$nodeID];
        $path = eZSys::cacheDirectory() . '/ezpedia-trtabs/' . $nodeID . '.php';
        $expiry = max( (int)eZExpiryHandler::getTimestamp( 'content-view-cache', 0 ),
                       (int)eZExpiryHandler::getTimestamp( 'template-block-cache', 0 ),
                       (int)filemtime( __FILE__ ),
                       (int)$node->object()->attribute( 'modified' ) );
        $file = eZClusterFileHandler::instance( $path );
        if ( $file->exists() && $file->mtime() > $expiry )
        {
            $value = @unserialize( (string)$file->fetchContents(), array( 'allowed_classes' => false ) );
            if ( is_array( $value ) )
                return $memo[$nodeID] = $value;
        }
        $value = self::build( $node );
        $file->storeContents( serialize( $value ), 'ezpedia-trtabs', 'php' );
        return $memo[$nodeID] = $value;
    }

    protected static function build( eZContentObjectTreeNode $node )
    {
        $wiki = eZINI::instance( 'wiki.ini' );
        $siteURLs = $wiki->hasVariable( 'RegionalSettings', 'SiteURLList' ) ? $wiki->variable( 'RegionalSettings', 'SiteURLList' ) : array();
        $menu = $wiki->hasVariable( 'RegionalSettings', 'LanguageMenu' ) ? array_values( array_filter( (array)$wiki->variable( 'RegionalSettings', 'LanguageMenu' ) ) ) : array();
        $flags = $wiki->hasVariable( 'RegionalSettings', 'LanguageMenuFlag' ) ? $wiki->variable( 'RegionalSettings', 'LanguageMenuFlag' ) : array();
        $have = array();
        // every translation the object has (its language mask), not only the languages of this siteaccess
        // (eZContentObject::languages() is filtered by SiteLanguageList: /en lists 8 of the main page's 45)
        foreach ( eZContentLanguage::languagesByMask( (int)$node->object()->attribute( 'language_mask' ) ) as $language )
            $have[$language->attribute( 'locale' )] = true;
        // menu order first, then any other translation that has a site
        $order = array_merge( $menu, array_diff( array_keys( $have ), $menu ) );
        $nodeID = (int)$node->attribute( 'node_id' );
        $alias = $node->attribute( 'url_alias' );
        $list = array();
        foreach ( $order as $locale )
        {
            if ( !isset( $have[$locale] ) || empty( $siteURLs[$locale] ) )
                continue;
            // host-relative: the visitor stays on the host they came by (SiteURLList names one host; only its path counts)
            $base = '/' . trim( (string)parse_url( $siteURLs[$locale], PHP_URL_PATH ), '/' ) . '/';
            $sa = basename( rtrim( (string)parse_url( $siteURLs[$locale], PHP_URL_PATH ), '/' ) );
            $path = self::aliasIn( $nodeID, $locale, $sa );
            $direct = is_string( $path ) && $path !== '';
            if ( $direct )
                $url = $base . implode( '/', array_map( 'rawurlencode', explode( '/', $path ) ) );
            else
            {
                // no alias in that language: the kernel's switchlanguage module finds the page there
                $parts = explode( '/', trim( parse_url( $base, PHP_URL_PATH ), '/' ) );
                $url = $base . 'switchlanguage/to/' . end( $parts ) . '/' . $alias;
            }
            $loc = eZLocale::instance( $locale );
            $prefix = substr( $locale, 0, 3 );
            $list[] = array( 'locale' => $locale,
                             'http_locale' => $loc->httpLocaleCode(),
                             // the native name without the country ("Deutsch (Deutschland)" -> "Deutsch"); the full one is full_name
                             'name' => preg_replace( '/\s*\(.*\)$/u', '', $loc->languageName() ),
                             'full_name' => $loc->languageName(),
                             'intl_name' => $loc->internationalLanguageName(),
                             'dir' => $loc->attribute( 'text_direction' ) === 'rtl' ? 'rtl' : 'ltr',
                             'url' => $url, 'direct' => $direct,
                             'flag' => self::flag( $locale, $flags ),
                             'family' => isset( self::$Families[$prefix] ) ? self::$Families[$prefix] : 'other',
                             'current' => false );
        }
        return $list;
    }

    /**
     * The node's URL alias as the language site of $locale shows it: what the kernel's language switcher works out
     * (the alias elements with the destination siteaccess's SiteLanguageList as prioritized languages, then the path
     * in $locale). '' when the node has no alias there.
     */
    protected static function aliasIn( $nodeID, $locale, $sa )
    {
        $languages = array( $locale );
        $saIni = $sa !== '' ? eZSiteAccess::getIni( $sa, 'site.ini' ) : null;
        if ( $saIni && $saIni->hasVariable( 'RegionalSettings', 'SiteLanguageList' ) )
            $languages = array_values( array_unique( array_merge( array( $locale ), (array)$saIni->variable( 'RegionalSettings', 'SiteLanguageList' ) ) ) );
        eZContentLanguage::setPrioritizedLanguages( $languages );
        $elements = eZURLAliasML::fetchByAction( 'eznode', $nodeID, false, true );
        // fetchByAction gives one element per language: pick the one that belongs to $locale (its lang_mask has the
        // language's bit), not simply the first one -- the first was the Ukrainian alias for every language (bug 2026-12-14)
        $language = eZContentLanguage::fetchByLocale( $locale );
        $langID = $language ? (int)$language->attribute( 'id' ) : 0;
        $pick = null;
        foreach ( (array)$elements as $element )
        {
            if ( $element instanceof eZURLAliasML && $langID && ( (int)$element->attribute( 'lang_mask' ) & $langID ) )
            {
                $pick = $element;
                break;
            }
        }
        $path = $pick ? (string)$pick->getPath( $locale, $languages ) : '';
        eZContentLanguage::clearPrioritizedLanguages();
        return trim( $path, '/' );
    }

    /** The flag image URL: LanguageMenuFlag[] (design images of extension/ezpedia, design ezpedia) or share/icons/flags. */
    protected static function flag( $locale, array $flags )
    {
        $root = eZSys::wwwDir();
        if ( isset( $flags[$locale] ) && is_file( 'extension/ezpedia/design/ezpedia/images/' . $flags[$locale] ) )
            return $root . '/extension/ezpedia/design/ezpedia/images/' . $flags[$locale];
        if ( is_file( 'share/icons/flags/' . $locale . '.gif' ) )
            return $root . '/share/icons/flags/' . $locale . '.gif';
        return '';
    }
}
