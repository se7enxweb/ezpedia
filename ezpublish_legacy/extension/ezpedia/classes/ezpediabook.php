<?php
/**
 * The eZpedia Book (owner order 2026-12-14): every article of eZpedia as one printable PDF per language, built in the
 * background (bin/php/book.php, cronjob part "ezpediabook", systemd timer ezpedia-book.timer on the build node) and
 * served by the view ezpedia/book (/<siteaccess>/ezpedia/book). This class knows the languages, the file names, where
 * the files live and the state of each build; ezpediaBookBuilder makes the PDF.
 *
 * State of each language: a JSON row in ezsite_data ("ezpedia_book:<locale>", shared by every node through the database)
 * and a sidecar <file>.json next to the PDF on each node (what that node actually has). Rebuild requests from the admin
 * are rows "ezpedia_book_request:<locale>" (or ":all"), taken by the next run of the builder.
 *
 * @license GNU General Public License v2.0 (or any later version)
 */

class ezpediaBook
{
    const STATE_PREFIX = 'ezpedia_book:';
    const REQUEST_PREFIX = 'ezpedia_book_request:';
    const TR_CONTEXT = 'extension/ezpedia/book';

    /** @var array|null locale => siteaccess */
    protected static $Languages = null;

    static function ini()
    {
        return eZINI::instance( 'ezpediabook.ini' );
    }

    static function setting( $name, $default = '' )
    {
        $ini = self::ini();
        return $ini->hasVariable( 'BookSettings', $name ) ? $ini->variable( 'BookSettings', $name ) : $default;
    }

    /** The host the books name for the online edition and every link to the site ([BookSettings] SiteHost) */
    static function siteHost()
    {
        $host = strtolower( trim( (string)self::setting( 'SiteHost', 'ezpedia.exponential.earth' ) ) );
        return preg_match( '/^[a-z0-9.-]+$/', $host ) ? $host : 'ezpedia.exponential.earth';
    }

    static function siteURL()
    {
        return 'https://' . self::siteHost();
    }

    /** A link to one of the site's other host names ([BookSettings] SiteAliasHosts[]) on the canonical host */
    static function canonicalURL( $url )
    {
        $aliases = (array)self::setting( 'SiteAliasHosts', array( 'ezpedia.se7enx.com' ) );
        foreach ( $aliases as $alias )
        {
            $alias = preg_quote( strtolower( trim( (string)$alias ) ), '#' );
            if ( $alias !== '' )
                $url = preg_replace( '#^https?://(www\.)?' . $alias . '(?=[/:?\#]|$)#i', self::siteURL(), $url );
        }
        return $url;
    }

    static function title()   { return (string)self::setting( 'Title', 'The eZpedia Book' ); }
    static function edition() { return (string)self::setting( 'Edition', '2027/01' ); }
    static function version() { return (string)self::setting( 'Version', 'v0.0.1.1' ); }

    /**
     * Every book language: the content languages that have a language siteaccess (wiki.ini SiteURLList), in the order
     * of the language menu, English first. locale => siteaccess.
     */
    static function languages()
    {
        if ( self::$Languages !== null )
            return self::$Languages;
        $wiki = eZINI::instance( 'wiki.ini' );
        $urls = $wiki->hasVariable( 'RegionalSettings', 'SiteURLList' ) ? (array)$wiki->variable( 'RegionalSettings', 'SiteURLList' ) : array();
        $menu = $wiki->hasVariable( 'RegionalSettings', 'LanguageMenu' ) ? (array)$wiki->variable( 'RegionalSettings', 'LanguageMenu' ) : array();
        $order = array_values( array_unique( array_merge( $menu, array_keys( $urls ) ) ) );
        $list = array();
        foreach ( $order as $locale )
        {
            if ( empty( $urls[$locale] ) || !preg_match( '/^[a-z]{3}-[A-Z]{2}$/', $locale ) )
                continue;
            $sa = basename( rtrim( (string)parse_url( $urls[$locale], PHP_URL_PATH ), '/' ) );
            if ( $sa === '' || !preg_match( '/^[a-z0-9_]+$/', $sa ) )
                continue;
            if ( !eZContentLanguage::fetchByLocale( $locale ) )
                continue;
            $list[$locale] = $sa;
        }
        return self::$Languages = $list;
    }

    /**
     * Whether the book of $locale is offered (owner 2026-12-14: only books that are really in their language).
     * [BookSettings] EnabledLanguages[] names the languages that are on; with MinTranslatedShare above 0 a language
     * whose last build had at least that share of chapters in its own language is on as well (off by default).
     */
    static function isEnabled( $locale )
    {
        $enabled = (array)self::setting( 'EnabledLanguages', array( 'eng-US' ) );
        if ( in_array( $locale, $enabled, true ) )
            return true;
        $min = (float)self::setting( 'MinTranslatedShare', 0 );
        if ( $min > 0 )
        {
            $share = self::translatedShare( $locale );
            return $share !== null && $share >= $min;
        }
        return false;
    }

    /** Share of the last build's chapters that were in the book's own language (0..1), null before a build */
    static function translatedShare( $locale )
    {
        $state = self::state( $locale );
        if ( empty( $state['chapters'] ) )
            return null;
        return (int)( isset( $state['translated'] ) ? $state['translated'] : 0 ) / (int)$state['chapters'];
    }

    /** The locale whose book is offered instead of a switched off one: the first enabled language (English) */
    static function fallbackLocale()
    {
        foreach ( self::languages() as $locale => $sa )
            if ( self::isEnabled( $locale ) )
                return $locale;
        return 'eng-US';
    }

    static function siteaccessFor( $locale )
    {
        $list = self::languages();
        return isset( $list[$locale] ) ? $list[$locale] : null;
    }

    static function localeForSiteaccess( $siteaccess )
    {
        $found = array_search( (string)$siteaccess, self::languages(), true );
        return $found === false ? null : $found;
    }

    /** The locale of the current request: its siteaccess's language site, else its ContentObjectLocale, else eng-US. */
    static function currentLocale()
    {
        $access = isset( $GLOBALS['eZCurrentAccess']['name'] ) ? $GLOBALS['eZCurrentAccess']['name'] : '';
        $locale = self::localeForSiteaccess( $access );
        if ( $locale )
            return $locale;
        $ini = eZINI::instance();
        $locale = (string)$ini->variable( 'RegionalSettings', 'ContentObjectLocale' );
        return isset( self::languages()[$locale] ) ? $locale : 'eng-US';
    }

    /** the-ezpedia-book-2027-01-v0.0.1.1-<locale>.pdf */
    static function fileName( $locale )
    {
        $edition = preg_replace( '/[^0-9a-z]+/i', '-', self::edition() );
        $version = preg_replace( '/[^0-9a-z.]+/i', '-', self::version() );
        return 'the-ezpedia-book-' . trim( $edition, '-' ) . '-' . $version . '-' . $locale . '.pdf';
    }

    /** var/<site>/ezpedia/book: the PDFs and their sidecars, on each node that serves the site */
    static function directory()
    {
        $dir = (string)self::setting( 'Directory', '' );
        // download/ is sent by Velocity and the web server themselves, without PHP (see modules/ezpedia/book.php)
        if ( $dir === '' )
            $dir = 'download/ezpedia-book';
        return rtrim( $dir, '/' );
    }

    static function filePath( $locale )
    {
        return self::directory() . '/' . self::fileName( $locale );
    }

    /** What this node has for $locale: hash( file, path, size, mtime, pages, built, ... ) or null when no PDF is here. */
    static function localFile( $locale )
    {
        $path = self::filePath( $locale );
        if ( !is_file( $path ) || filesize( $path ) < 1000 )
            return null;
        $info = array();
        if ( is_file( $path . '.json' ) )
        {
            $info = json_decode( (string)file_get_contents( $path . '.json' ), true );
            if ( !is_array( $info ) )
                $info = array();
        }
        clearstatcache( true, $path );
        return array_merge( $info, array( 'file' => basename( $path ), 'path' => $path,
                                          'size' => (int)filesize( $path ), 'mtime' => (int)filemtime( $path ) ) );
    }

    /** RTL scripts get a right-to-left book */
    static function isRTL( $locale )
    {
        return in_array( substr( $locale, 0, 3 ), array( 'ara', 'fas', 'heb', 'urd' ), true );
    }

    /** BCP 47 tag of an eZ locale (eng-US -> en-US, chi-HK -> zh-HK, fil-PH -> fil-PH) */
    static function bcp47( $locale )
    {
        static $map = array( 'eng' => 'en', 'ger' => 'de', 'fre' => 'fr', 'esl' => 'es', 'dut' => 'nl', 'pol' => 'pl',
            'por' => 'pt', 'chi' => 'zh', 'swa' => 'sw', 'hin' => 'hi', 'ara' => 'ar', 'ben' => 'bn', 'rus' => 'ru',
            'urd' => 'ur', 'ind' => 'id', 'jpn' => 'ja', 'tur' => 'tr', 'kor' => 'ko', 'vie' => 'vi', 'ita' => 'it',
            'fas' => 'fa', 'mar' => 'mr', 'tel' => 'te', 'tam' => 'ta', 'fil' => 'fil', 'tha' => 'th', 'pan' => 'pa',
            'guj' => 'gu', 'kan' => 'kn', 'mal' => 'ml', 'hau' => 'ha', 'ukr' => 'uk', 'ron' => 'ro', 'ell' => 'el',
            'cze' => 'cs', 'hun' => 'hu', 'swe' => 'sv', 'heb' => 'he', 'dan' => 'da', 'fin' => 'fi', 'nor' => 'no',
            'msa' => 'ms', 'mya' => 'my' );
        $parts = explode( '-', $locale );
        $lang = isset( $map[$parts[0]] ) ? $map[$parts[0]] : $parts[0];
        return $lang . ( isset( $parts[1] ) ? '-' . $parts[1] : '' );
    }

    /** Native name of the language ("Deutsch"), its English name as fallback */
    static function languageName( $locale )
    {
        $loc = eZLocale::instance( $locale );
        $name = $loc ? preg_replace( '/\s*\(.*\)$/u', '', (string)$loc->languageName() ) : '';
        if ( $name === '' )
        {
            $language = eZContentLanguage::fetchByLocale( $locale );
            $name = $language ? (string)$language->attribute( 'name' ) : $locale;
        }
        return $name;
    }

    /** A date in the language of $locale (ICU), ISO 8601 when intl is missing */
    static function formatDate( $timestamp, $locale, $withTime = false )
    {
        if ( class_exists( 'IntlDateFormatter' ) )
        {
            $fmt = new IntlDateFormatter( str_replace( '-', '_', self::bcp47( $locale ) ), IntlDateFormatter::LONG,
                                          $withTime ? IntlDateFormatter::SHORT : IntlDateFormatter::NONE, 'UTC' );
            $text = $fmt->format( (int)$timestamp );
            if ( is_string( $text ) && $text !== '' )
                return $text . ( $withTime ? ' UTC' : '' );
        }
        return gmdate( $withTime ? 'Y-m-d H:i \U\T\C' : 'Y-m-d', (int)$timestamp );
    }

    /** ezpI18n::tr in the book's context */
    static function tr( $source, $arguments = null )
    {
        return ezpI18n::tr( self::TR_CONTEXT, $source, null, $arguments );
    }

    /* ---- state shared through the database (ezsite_data) ---- */

    protected static function readData( $name )
    {
        $db = eZDB::instance();
        $rows = $db->arrayQuery( "SELECT value FROM ezsite_data WHERE name = '" . $db->escapeString( $name ) . "'" );
        return $rows ? (string)$rows[0]['value'] : null;
    }

    protected static function writeData( $name, $value )
    {
        $db = eZDB::instance();
        $n = $db->escapeString( $name );
        $v = $db->escapeString( $value );
        $db->begin();
        $db->query( "DELETE FROM ezsite_data WHERE name = '$n'" );
        if ( $value !== null )
            $db->query( "INSERT INTO ezsite_data ( name, value ) VALUES ( '$n', '$v' )" );
        $db->commit();
    }

    /** hash( status, file, size, pages, built, seconds, chapters, translated, fallback, signature, error, started ) */
    static function state( $locale )
    {
        $state = json_decode( (string)self::readData( self::STATE_PREFIX . $locale ), true );
        return is_array( $state ) ? $state : array( 'status' => 'missing' );
    }

    static function setState( $locale, array $state )
    {
        self::writeData( self::STATE_PREFIX . $locale, json_encode( $state, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
    }

    /** Ask for a rebuild of $locale ('all' for every language), taken by the builder's next run. */
    static function requestRebuild( $locale, $userID = 0 )
    {
        if ( $locale !== 'all' && !self::siteaccessFor( $locale ) )
            return false;
        self::writeData( self::REQUEST_PREFIX . $locale, json_encode( array( 'time' => time(), 'user' => (int)$userID ) ) );
        return true;
    }

    /** locale => request time (locale 'all' for every language) */
    static function requests()
    {
        $db = eZDB::instance();
        $rows = $db->arrayQuery( "SELECT name, value FROM ezsite_data WHERE name LIKE '" . $db->escapeString( self::REQUEST_PREFIX ) . "%'" );
        $list = array();
        foreach ( $rows as $row )
        {
            $data = json_decode( (string)$row['value'], true );
            $list[substr( $row['name'], strlen( self::REQUEST_PREFIX ) )] = is_array( $data ) && isset( $data['time'] ) ? (int)$data['time'] : time();
        }
        return $list;
    }

    static function clearRequest( $locale )
    {
        self::writeData( self::REQUEST_PREFIX . $locale, null );
    }

    /**
     * Signature of the book's content in $locale: changes when an article is published, moved, hidden or removed,
     * when the book's strings change and when the builder changes. Cheap (two grouped queries).
     */
    static function contentSignature( $locale )
    {
        $db = eZDB::instance();
        $rows = $db->arrayQuery( "SELECT COUNT(*) AS n, MAX(o.modified) AS m, SUM(o.current_version) AS v, SUM(t.priority) AS p, SUM(t.is_invisible) AS h
            FROM ezcontentobject_tree t JOIN ezcontentobject o ON o.id = t.contentobject_id
            JOIN ezcontentclass c ON c.id = o.contentclass_id AND c.version = 0
            WHERE t.path_string LIKE '/1/2/%' AND t.node_id = t.main_node_id AND c.identifier IN ( 'wiki_article', 'wiki_namespace' )" );
        $row = $rows ? $rows[0] : array();
        $files = array( __FILE__, __DIR__ . '/ezpediabookbuilder.php', __DIR__ . '/ezpediabookxml.php' );
        $ts = 'extension/ezpedia/translations/' . $locale . '/translation.ts';
        if ( is_file( $ts ) )
            $files[] = $ts;
        $mtimes = array();
        foreach ( $files as $file )
            $mtimes[] = is_file( $file ) ? filemtime( $file ) : 0;
        return substr( md5( $locale . '|' . implode( ',', $row ) . '|' . implode( ',', $mtimes ) . '|' . self::edition() . '|' . self::version() ), 0, 16 );
    }

    /** One row per language for the admin page: locale, siteaccess, name, state, local file, requested */
    static function overview()
    {
        $requests = self::requests();
        $list = array();
        foreach ( self::languages() as $locale => $sa )
        {
            $state = self::state( $locale );
            $local = self::localFile( $locale );
            $status = isset( $state['status'] ) ? $state['status'] : 'missing';
            if ( $status !== 'building' && ( isset( $requests[$locale] ) || isset( $requests['all'] ) ) )
                $status = 'queued';
            $share = self::translatedShare( $locale );
            $list[] = array( 'locale' => $locale, 'siteaccess' => $sa, 'name' => self::languageName( $locale ),
                             'enabled' => self::isEnabled( $locale ),
                             'share' => $share === null ? -1 : (int)round( $share * 100 ),
                             'file' => self::fileName( $locale ), 'url' => '/' . $sa . '/ezpedia/book',
                             'status' => $status,
                             'size' => $local ? $local['size'] : ( isset( $state['size'] ) ? (int)$state['size'] : 0 ),
                             'pages' => isset( $state['pages'] ) ? (int)$state['pages'] : 0,
                             'chapters' => isset( $state['chapters'] ) ? (int)$state['chapters'] : 0,
                             'translated' => isset( $state['translated'] ) ? (int)$state['translated'] : 0,
                             'built' => isset( $state['built'] ) ? (int)$state['built'] : 0,
                             'seconds' => isset( $state['seconds'] ) ? (float)$state['seconds'] : 0,
                             'error' => isset( $state['error'] ) ? (string)$state['error'] : '',
                             'here' => $local !== null );
        }
        return $list;
    }
}
