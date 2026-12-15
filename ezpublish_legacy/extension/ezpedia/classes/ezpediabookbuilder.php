<?php
/**
 * The eZpedia Book: builds the PDF of one language with mPDF (extension/ezpedia/lib/book, its own Composer vendor so
 * the installation's composer.json is untouched).
 *
 * Why mPDF: a PHP library (no browser on the server, nothing to keep running), with the fonts for every script of the
 * 45 languages in the package (DejaVu, FreeSerif for Devanagari/Bengali/Gurmukhi/Gujarati/Tamil/Malayalam, Pothana
 * for Telugu, Lohit for Kannada, XB Riyaz for Arabic/Persian/Urdu, Taamey David for Hebrew, Sun-ExtA for Chinese and
 * Japanese, UnBatang for Korean, Garuda for Thai, Tharlon for Myanmar), its own OpenType layout engine for the complex
 * scripts (Indic conjuncts, Arabic joining, Thai/Myanmar line breaking), right-to-left pages, a table of contents with
 * page numbers, bookmarks and {PAGENO}/{nbpg} headers and footers. dompdf has no RTL or complex shaping; TCPDF has no
 * Indic shaping; a headless browser would shape best but is not on the build node and would be one more service.
 *
 * Layout: A4, cover, contents by namespace (menu order) with page numbers, one part page per namespace, one chapter
 * per article (title, namespace, last updated, author, the content), running header (title, edition) and footer
 * (page x of y). Content in the book's language where a translation exists, the English (else the original) text
 * otherwise, marked with a small note. RTL books (ar, fa, he, ur) are laid out right to left; English chapters in
 * them stay left to right.
 *
 * Metadata: Title, Author, Subject, Keywords, Creator, Producer, Lang, outline (bookmarks) and XMP, the last three
 * written as an incremental update after mPDF (which writes XMP only for PDF/A and always names itself Producer).
 *
 * @license GNU General Public License v2.0 (or any later version)
 */

class ezpediaBookBuilder
{
    const AUTHOR = 'eZpedia community / 7x';

    protected $Locale;
    protected $Siteaccess;
    protected $Log;
    /** node_id => true for every article in the book (internal links) */
    protected $InBook = array();
    /** object_id => main node_id of articles in the book */
    protected $ObjectNode = array();
    protected $URLs = array();
    protected $Stats = array( 'chapters' => 0, 'translated' => 0, 'fallback' => 0, 'images' => 0 );

    function __construct( $locale, $log = null )
    {
        $this->Locale = $locale;
        $this->Siteaccess = ezpediaBook::siteaccessFor( $locale );
        $this->Log = $log;
    }

    protected function log( $text )
    {
        if ( is_callable( $this->Log ) )
            call_user_func( $this->Log, $text );
    }

    static function loadLibrary()
    {
        $autoload = __DIR__ . '/../lib/book/vendor/autoload.php';
        if ( !is_file( $autoload ) )
            throw new RuntimeException( 'mPDF is not installed: run composer install in extension/ezpedia/lib/book' );
        require_once $autoload;
    }

    /**
     * The whole book: the namespaces in menu order, each with its articles depth first (children by name).
     * @return array list of hash( node_id, name, key, articles => list of hash( node, depth ) )
     */
    function collect()
    {
        $namespaces = eZContentObjectTreeNode::subTreeByNodeID( array( 'Depth' => 1, 'DepthOperator' => 'eq',
            'ClassFilterType' => 'include', 'ClassFilterArray' => array( 'wiki_namespace' ),
            'SortBy' => array( array( 'priority', true ) ), 'LoadDataMap' => false, 'Language' => $this->languageList() ), 2 );
        $skip = (array)ezpediaBook::setting( 'SkipNamespaces', array( 'updated', 'new' ) );
        $book = array();
        foreach ( is_array( $namespaces ) ? $namespaces : array() as $ns )
        {
            $key = strtolower( (string)$ns->attribute( 'url_alias' ) );
            if ( in_array( $key, $skip, true ) )
                continue;
            $nodes = eZContentObjectTreeNode::subTreeByNodeID( array( 'ClassFilterType' => 'include', 'ClassFilterArray' => array( 'wiki_article' ),
                'MainNodeOnly' => true, 'LoadDataMap' => false, 'Language' => $this->languageList(),
                'SortBy' => array( array( 'path', true ) ) ), $ns->attribute( 'node_id' ) );
            if ( !$nodes )
                continue;
            // depth first, children by name
            $children = array();
            $byID = array();
            foreach ( $nodes as $node )
            {
                $byID[(int)$node->attribute( 'node_id' )] = $node;
                $children[(int)$node->attribute( 'parent_node_id' )][] = $node;
            }
            $articles = array();
            $walk = function ( $parentID, $depth ) use ( &$walk, &$children, &$articles )
            {
                if ( empty( $children[$parentID] ) )
                    return;
                $list = $children[$parentID];
                usort( $list, function ( $a, $b ) { return strnatcasecmp( (string)$a->attribute( 'name' ), (string)$b->attribute( 'name' ) ); } );
                foreach ( $list as $node )
                {
                    $articles[] = array( 'node' => $node, 'depth' => $depth );
                    $walk( (int)$node->attribute( 'node_id' ), $depth + 1 );
                }
            };
            $walk( (int)$ns->attribute( 'node_id' ), 0 );
            // articles whose parent is not an article (a folder in between): after the rest, by name
            $seen = array();
            foreach ( $articles as $a )
                $seen[(int)$a['node']->attribute( 'node_id' )] = true;
            $rest = array_filter( $nodes, function ( $n ) use ( $seen ) { return !isset( $seen[(int)$n->attribute( 'node_id' )] ); } );
            usort( $rest, function ( $a, $b ) { return strnatcasecmp( (string)$a->attribute( 'name' ), (string)$b->attribute( 'name' ) ); } );
            foreach ( $rest as $node )
                $articles[] = array( 'node' => $node, 'depth' => 0 );
            // a short book for tests: EZPEDIA_BOOK_LIMIT articles per namespace
            $limit = (int)getenv( 'EZPEDIA_BOOK_LIMIT' );
            if ( $limit > 0 )
                $articles = array_slice( $articles, 0, $limit );
            foreach ( $articles as $a )
            {
                $this->InBook[(int)$a['node']->attribute( 'node_id' )] = true;
                $this->ObjectNode[(int)$a['node']->attribute( 'contentobject_id' )] = (int)$a['node']->attribute( 'node_id' );
            }
            $book[] = array( 'node_id' => (int)$ns->attribute( 'node_id' ), 'name' => (string)$ns->attribute( 'name' ), 'key' => $key, 'articles' => $articles );
        }
        return $book;
    }

    protected function languageList()
    {
        return array_values( array_unique( array( $this->Locale, 'eng-US' ) ) );
    }

    /** The language an article is printed in: the book's, else English, else the object's main language */
    protected function articleLanguage( eZContentObject $object )
    {
        $have = array();
        foreach ( eZContentLanguage::languagesByMask( (int)$object->attribute( 'language_mask' ) ) as $language )
            $have[] = $language->attribute( 'locale' );
        if ( in_array( $this->Locale, $have, true ) )
            return $this->Locale;
        if ( in_array( 'eng-US', $have, true ) )
            return 'eng-US';
        $initial = $object->initialLanguageCode();
        return $initial ? $initial : ( $have ? $have[0] : 'eng-US' );
    }

    /** name and content of the article in $language, from the current version */
    protected function articleText( eZContentObject $object, $language )
    {
        $db = eZDB::instance();
        $rows = $db->arrayQuery( "SELECT ca.identifier, a.data_text FROM ezcontentobject_attribute a
            JOIN ezcontentclass_attribute ca ON ca.id = a.contentclassattribute_id AND ca.version = 0
            WHERE a.contentobject_id = " . (int)$object->attribute( 'id' ) . " AND a.version = " . (int)$object->attribute( 'current_version' ) .
            " AND a.language_code = '" . $db->escapeString( $language ) . "' AND ca.identifier IN ( 'name', 'content' )" );
        $text = array( 'name' => '', 'content' => '' );
        foreach ( $rows as $row )
            $text[$row['identifier']] = (string)$row['data_text'];
        return $text;
    }

    /** every ezurl in one query (links of url_id) */
    protected function loadURLs()
    {
        $db = eZDB::instance();
        foreach ( $db->arrayQuery( 'SELECT id, url FROM ezurl' ) as $row )
            $this->URLs[(int)$row['id']] = (string)$row['url'];
    }

    /** node_id => nice URL (cached), and the nodes that had no alias of their own */
    protected $NodeURLs = array();
    public $NoAlias = array();

    /**
     * The node's nice URL on the canonical host with the book's siteaccess prefix:
     * https://<SiteHost>/<siteaccess>/<URL alias in the book's language, else English, else always available>.
     * A node without an alias gets its nearest aliased ancestor's (logged); never a /content/view address, which
     * the request shield refuses.
     */
    function nodeURL( $nodeID )
    {
        $nodeID = (int)$nodeID;
        if ( isset( $this->NodeURLs[$nodeID] ) )
            return $this->NodeURLs[$nodeID];
        $base = ezpediaBook::siteURL() . '/' . $this->Siteaccess;
        $url = $base;
        $id = $nodeID;
        for ( $hop = 0; $id > 2 && $hop < 12; $hop++ )
        {
            $node = eZContentObjectTreeNode::fetch( $id );
            if ( !$node instanceof eZContentObjectTreeNode )
                break;
            $alias = trim( (string)$node->urlAlias(), '/' );
            if ( $alias !== '' && !preg_match( '#^content/view/#', $alias ) )
            {
                $url = $base . '/' . implode( '/', array_map( 'rawurlencode', explode( '/', $alias ) ) );
                break;
            }
            if ( $hop === 0 )
            {
                $this->NoAlias[$nodeID] = true;
                $this->log( "  node $nodeID has no URL alias: linked to its nearest aliased ancestor" );
            }
            $id = (int)$node->attribute( 'parent_node_id' );
        }
        return $this->NodeURLs[$nodeID] = $url;
    }

    /** A link to an article: its chapter in the book, else its nice URL */
    protected function nodeLink( $nodeID, $anchor = '' )
    {
        $nodeID = (int)$nodeID;
        if ( isset( $this->InBook[$nodeID] ) )
            return '#n' . $nodeID;
        return $this->nodeURL( $nodeID ) . ( $anchor !== '' ? '#' . rawurlencode( $anchor ) : '' );
    }

    protected function objectLink( $objectID, $anchor = '' )
    {
        $objectID = (int)$objectID;
        if ( isset( $this->ObjectNode[$objectID] ) )
            return '#n' . $this->ObjectNode[$objectID];
        $object = eZContentObject::fetch( $objectID );
        $nodeID = $object ? (int)$object->attribute( 'main_node_id' ) : 0;
        return $nodeID ? $this->nodeLink( $nodeID, $anchor ) : '';
    }

    /**
     * A URL found in the content: eznode://, ezobject://, /content/view/<mode>/<id> (relative or on one of the site's
     * hosts) become nice URLs; other site paths go to the canonical host; other hosts stay.
     */
    function siteLink( $url )
    {
        $url = trim( (string)$url );
        if ( $url === '' || $url[0] === '#' )
            return '';
        $anchor = '';
        if ( preg_match( '/^(.*?)#(.*)$/s', $url, $m ) )
        {
            $url = $m[1];
            $anchor = $m[2];
        }
        if ( preg_match( '#^eznode://(\d+)#i', $url, $m ) )
            return $this->nodeLink( (int)$m[1], $anchor );
        if ( preg_match( '#^ezobject://(\d+)#i', $url, $m ) )
            return $this->objectLink( (int)$m[1], $anchor );
        $hosts = array_merge( array( ezpediaBook::siteHost() ), (array)ezpediaBook::setting( 'SiteAliasHosts', array( 'ezpedia.se7enx.com' ) ) );
        $hostRe = implode( '|', array_map( function ( $h ) { return preg_quote( strtolower( trim( (string)$h ) ), '#' ); }, $hosts ) );
        $path = null;
        if ( preg_match( '#^https?://(?:www\.)?(?:' . $hostRe . ')(?::\d+)?(/[^?]*)?(\?.*)?$#i', $url, $m ) )
            $path = ( isset( $m[1] ) && $m[1] !== '' ? $m[1] : '/' ) . ( isset( $m[2] ) ? $m[2] : '' );
        elseif ( $url[0] === '/' )
            $path = $url;
        if ( $path === null )
        {
            if ( preg_match( '#^(https?|ftp|mailto):#i', $url ) )
                return $url . ( $anchor !== '' ? '#' . $anchor : '' );
            return preg_match( '#^[a-z0-9.-]+\.[a-z]{2,}(/|$)#i', $url ) ? 'http://' . $url : '';
        }
        if ( preg_match( '#^(?:/[a-z0-9_]+)?/content/view/[a-z0-9_]+/(\d+)#i', $path, $m ) )
            return $this->nodeLink( (int)$m[1], $anchor );
        // a site path without a siteaccess gets the book's (files and static paths stay as they are)
        $first = strtolower( (string)strtok( ltrim( $path, '/' ), '/?' ) );
        if ( !in_array( $first, array_values( ezpediaBook::languages() ), true )
             && !preg_match( '#^/(var|extension|design|share|download|packages|w3c)(/|$)|^/[^/?]+\.[a-z0-9]+(\?|$)#i', $path ) )
            $path = '/' . $this->Siteaccess . ( $path === '/' ? '' : $path );
        return ezpediaBook::siteURL() . $path . ( $anchor !== '' ? '#' . $anchor : '' );
    }

    function resolveLink( $type, $id, $anchor )
    {
        switch ( $type )
        {
            case 'url':
                $url = isset( $this->URLs[$id] ) ? $this->URLs[$id] : '';
                if ( $url !== '' && $anchor !== '' && strpos( $url, '#' ) === false )
                    $url .= '#' . $anchor;
                return $this->siteLink( $url );
            case 'object':
                return $this->objectLink( (int)$id, (string)$anchor );
            case 'node':
                return $this->nodeLink( (int)$id, (string)$anchor );
            case 'href':
                return $this->siteLink( (string)$anchor );
        }
        return '';
    }

    function resolveImage( $objectID, $size )
    {
        $object = eZContentObject::fetch( $objectID );
        if ( !$object )
            return null;
        $alt = (string)$object->attribute( 'name' );
        $caption = '';
        foreach ( $object->dataMap() as $identifier => $attribute )
        {
            if ( $attribute->attribute( 'data_type_string' ) === 'ezxmltext' && $identifier === 'caption' )
                $caption = trim( strip_tags( (string)$attribute->attribute( 'data_text' ) ) );
            if ( $attribute->attribute( 'data_type_string' ) !== 'ezimage' || !$attribute->attribute( 'has_content' ) )
                continue;
            $content = $attribute->content();
            $original = $content ? $content->imageAlias( 'original' ) : null;
            if ( !$original || empty( $original['url'] ) )
                continue;
            $path = (string)$original['url'];
            if ( !is_file( $path ) )
            {
                $file = eZClusterFileHandler::instance( $path );
                if ( $file->exists() )
                    $file->fetch( true );
            }
            if ( !is_file( $path ) || !preg_match( '/\.(jpe?g|png|gif|webp|svg)$/i', $path ) )
                return null;
            $this->Stats['images']++;
            $alt = isset( $original['alternative_text'] ) && $original['alternative_text'] !== '' ? (string)$original['alternative_text'] : $alt;
            return array( 'path' => realpath( $path ), 'width' => (int)$original['width'], 'height' => (int)$original['height'],
                          'alt' => $alt, 'caption' => $caption );
        }
        // not an image: a reference to the object (an embedded article)
        $href = $this->resolveLink( 'object', (int)$objectID, '' );
        return $href !== '' ? array( 'href' => $href, 'title' => $alt ) : null;
    }

    protected function css()
    {
        $rtl = ezpediaBook::isRTL( $this->Locale );
        $start = $rtl ? 'right' : 'left';
        return '
body { font-size: 10pt; line-height: 1.4; color: #1d1d1f; }
p { margin: 0 0 6pt 0; }
div.ltr, div.ltr p, div.ltr li, div.ltr td, div.ltr th, div.ltr h1, div.ltr h2, div.ltr h3, div.ltr h4, div.ltr h5, div.ltr h6, div.ltr div.meta { text-align: left; }
div.rtl, div.rtl p, div.rtl li, div.rtl td, div.rtl th, div.rtl h1, div.rtl h2, div.rtl h3, div.rtl h4, div.rtl h5, div.rtl h6, div.rtl div.meta { text-align: right; }
div.ltr ul, div.ltr ol { padding-left: 16pt; padding-right: 0; }
div.rtl ul, div.rtl ol { padding-right: 16pt; padding-left: 0; }
h1.chapter { font-size: 18pt; line-height: 1.2; margin: 0 0 4pt 0; color: #111; }
h1.chapter.sub { font-size: 15pt; }
.meta { font-size: 8pt; color: #6b6b6b; margin: 0 0 12pt 0; padding-bottom: 5pt; border-bottom: 0.4pt solid #c8c8c8; }
.fallback { font-size: 7.5pt; color: #8a6d3b; }
h2.h { font-size: 13.5pt; margin: 12pt 0 4pt 0; color: #222; }
h3.h { font-size: 12pt; margin: 10pt 0 3pt 0; color: #222; }
h4.h, h5.h, h6.h { font-size: 10.5pt; margin: 8pt 0 3pt 0; color: #333; }
a { color: #b35900; text-decoration: none; }
ul, ol { margin: 0 0 6pt 0; padding-' . $start . ': 16pt; }
li { margin: 0 0 2pt 0; }
table.t { border-collapse: collapse; width: 100%; margin: 4pt 0 8pt 0; font-size: 8.5pt; }
table.t td, table.t th { border: 0.4pt solid #b9b9b9; padding: 2.5pt 4pt; vertical-align: top; }
table.t th { background-color: #f0f0f0; font-weight: bold; }
div.code { font-family: dejavusansmono; font-size: 7.5pt; line-height: 1.3; background-color: #f5f5f4; border: 0.4pt solid #dcdcdc;
           border-' . $start . ': 2pt solid #f7941e; padding: 4pt 6pt; margin: 2pt 0 8pt 0; text-align: left; }
code { font-family: dejavusansmono; font-size: 8.5pt; background-color: #f3f3f3; }
blockquote { margin: 4pt 12pt 8pt 12pt; color: #444; font-style: italic; }
div.figure { margin: 4pt 0 8pt 0; text-align: center; }
div.caption { font-size: 8pt; color: #666; }
img.img { margin: 2pt 0; }
p.embed { margin: 2pt 0 8pt 0; padding: 3pt 6pt; border: 0.4pt solid #e0c9a6; background-color: #fff8ef; }
.part-title { font-size: 30pt; color: #111; margin-top: 70mm; }
.part-count { font-size: 11pt; color: #6b6b6b; margin-top: 6pt; }
.part-rule { border-top: 2pt solid #f7941e; width: 40mm; margin-top: 8pt; }
.cover-title { font-size: 34pt; line-height: 1.15; color: #111; font-weight: bold; }
.cover-sub { font-size: 13pt; color: #5e5e5e; margin-top: 6pt; }
.cover-table td { font-size: 11pt; padding: 3pt 10pt 3pt 0; vertical-align: top; }
.cover-label { color: #6b6b6b; }
.cover-foot { font-size: 8pt; color: #6b6b6b; }
.toc-title { font-size: 20pt; margin-bottom: 8pt; }
div.mpdf_toc { font-size: 9.5pt; }
div.mpdf_toc_level_0 { margin-top: 6pt; font-weight: bold; font-size: 10.5pt; }
span.mpdf_toc_t_level_0 { font-weight: bold; }
span.mpdf_toc_t_level_1, span.mpdf_toc_t_level_2, span.mpdf_toc_t_level_3 { font-style: normal; font-weight: normal; }
a.mpdf_toc_a { color: #1d1d1f; }
div.mpdf_toc_level_1 { padding-' . $start . ': 4mm; }
div.mpdf_toc_level_2 { padding-' . $start . ': 9mm; font-size: 9pt; }
div.mpdf_toc_level_3 { padding-' . $start . ': 14mm; font-size: 9pt; }
.hdr { font-size: 7.5pt; color: #7a7a7a; border-bottom: 0.4pt solid #d0d0d0; }
.ftr { font-size: 7.5pt; color: #7a7a7a; }
';
    }

    /** the eZpedia mark (the two offset squares of the logo) for the cover */
    protected function logoSVG()
    {
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 40" width="40" height="40">'
             . '<rect x="2.5" y="2.5" width="23" height="23" rx="4" fill="none" stroke="#8a8a8a" stroke-width="3"/>'
             . '<rect x="13" y="13" width="24" height="24" rx="4.5" fill="#f7941e"/></svg>';
    }

    protected function strings()
    {
        $t = function ( $s, $args = null ) { return ezpediaBook::tr( $s, $args ); };
        return array(
            'title' => $t( 'The eZpedia Book' ),
            'subtitle' => $t( 'Every article of eZpedia, the community wiki of Exponential' ),
            'edition' => $t( 'Edition' ),
            'version' => $t( 'Version' ),
            'language' => $t( 'Language' ),
            'generated' => $t( 'Generated' ),
            'articles' => $t( 'Articles' ),
            'contents' => $t( 'Contents' ),
            'updated' => $t( 'Last updated' ),
            'author' => $t( 'Author' ),
            'namespace' => $t( 'Namespace' ),
            'page' => $t( 'Page %page of %pages', array( '%page' => '{PAGENO}', '%pages' => '{nbpg}' ) ),
            'fallback' => $t( 'Not translated into this language yet: shown in the original.' ),
            'license' => $t( 'Written by the eZpedia contributors. Contributions are licensed under the GNU Free Documentation License, version 1.3 or any later version. Copyright of the works is assigned to the Exponential Foundation, which maintains this work for the long-term future of Exponential.' ),
            'online' => $t( 'Online edition' ),
        );
    }

    /**
     * Build the book of the language into $target (a temporary file next to the final one).
     * @return array hash( pages, chapters, translated, fallback, images )
     */
    function build( $target )
    {
        self::loadLibrary();
        $locale = $this->Locale;
        $rtl = ezpediaBook::isRTL( $locale );
        $lang = ezpediaBook::bcp47( $locale );
        $mpdfLang = strtolower( substr( $lang, 0, strpos( $lang . '-', '-' ) ) );
        $s = $this->strings();
        $this->loadURLs();
        // URL aliases in the book's language, else English
        eZContentLanguage::setPrioritizedLanguages( $this->languageList() );
        $t0 = microtime( true );
        $book = $this->collect();
        $count = 0;
        foreach ( $book as $ns )
            $count += count( $ns['articles'] );
        $this->log( sprintf( '%s: %d namespaces, %d articles collected in %.1fs', $locale, count( $book ), $count, microtime( true ) - $t0 ) );

        $tmpDir = eZSys::cacheDirectory() . '/ezpedia-book-tmp';
        if ( !is_dir( $tmpDir ) )
            mkdir( $tmpDir, 0775, true );
        $mpdf = new \Mpdf\Mpdf( array(
            'mode' => 'utf-8', 'format' => 'A4', 'orientation' => 'P',
            'margin_left' => 20, 'margin_right' => 20, 'margin_top' => 24, 'margin_bottom' => 22,
            'margin_header' => 10, 'margin_footer' => 10,
            'default_font' => 'dejavusans', 'default_font_size' => 10,
            'autoScriptToLang' => true, 'autoLangToFont' => true, 'baseScript' => 1,
            'autoArabic' => true, 'useSubstitutions' => false,
            'tempDir' => $tmpDir,
            'simpleTables' => false, 'packTableData' => true, 'shrink_tables_to_fit' => 1,
            'use_kwt' => false, 'ignore_invalid_utf8' => true,
            'img_dpi' => 96, 'showImageErrors' => false,
            'exposeVersion' => false,
            'debug' => false,
        ) );
        $mpdf->SetTitle( $s['title'] . ' : ' . ezpediaBook::edition() . ' Edition : ' . ezpediaBook::version() . ' (' . ezpediaBook::languageName( $locale ) . ')' );
        $mpdf->SetAuthor( self::AUTHOR );
        $mpdf->SetSubject( $s['subtitle'] . ' - ' . ezpediaBook::languageName( $locale ) . ' (' . $locale . ')' );
        $mpdf->SetKeywords( 'eZpedia, Exponential, Exponential CMS, wiki, documentation, book, ' . ezpediaBook::edition() . ', ' . ezpediaBook::version() . ', ' . $locale . ', ' . $lang );
        $mpdf->SetCreator( 'eZpedia Book builder (Exponential, extension ezpedia) - ' . ezpediaBook::siteURL() );
        $mpdf->SetDisplayMode( 'fullpage', 'single' );
        $mpdf->SetDirectionality( $rtl ? 'rtl' : 'ltr' );
        $mpdf->h2bookmarks = array();
        $mpdf->h2toc = array();

        $dir = $rtl ? 'rtl' : 'ltr';
        $mpdf->WriteHTML( $this->css(), \Mpdf\HTMLParserMode::HEADER_CSS );

        // cover (no header or footer on it)
        $generated = ezpediaBook::formatDate( time(), $locale, true );
        $cover = '<div lang="' . $mpdfLang . '" dir="' . $dir . '" style="margin-top: 26mm;">'
            . '<img src="data:image/svg+xml;base64,' . base64_encode( $this->logoSVG() ) . '" width="30mm" />'
            . '<div class="cover-title" style="margin-top: 10mm;">' . ezpediaBookXML::text( $s['title'] ) . '</div>'
            . '<div class="cover-sub">' . ezpediaBookXML::text( $s['subtitle'] ) . '</div>'
            . '<div class="part-rule"></div>'
            . '<table class="cover-table" style="margin-top: 14mm;">'
            . '<tr><td class="cover-label">' . ezpediaBookXML::text( $s['edition'] ) . '</td><td>' . ezpediaBookXML::text( ezpediaBook::edition() ) . '</td></tr>'
            . '<tr><td class="cover-label">' . ezpediaBookXML::text( $s['version'] ) . '</td><td>' . ezpediaBookXML::text( ezpediaBook::version() ) . '</td></tr>'
            . '<tr><td class="cover-label">' . ezpediaBookXML::text( $s['language'] ) . '</td><td>' . ezpediaBookXML::text( ezpediaBook::languageName( $locale ) ) . ' (' . $locale . ')</td></tr>'
            . '<tr><td class="cover-label">' . ezpediaBookXML::text( $s['articles'] ) . '</td><td>' . $count . '</td></tr>'
            . '<tr><td class="cover-label">' . ezpediaBookXML::text( $s['generated'] ) . '</td><td>' . ezpediaBookXML::text( $generated ) . '</td></tr>'
            . '<tr><td class="cover-label">' . ezpediaBookXML::text( $s['online'] ) . '</td><td><a href="' . ezpediaBook::siteURL() . '/' . $this->Siteaccess . '">' . ezpediaBook::siteURL() . '/' . $this->Siteaccess . '</a></td></tr>'
            . '</table>'
            . '<div class="cover-foot" style="margin-top: 42mm;">' . ezpediaBookXML::text( $s['license'] ) . '<br />' . self::AUTHOR . '</div>'
            . '</div>';
        $mpdf->WriteHTML( $cover, \Mpdf\HTMLParserMode::HTML_BODY, false, false );

        // contents: mPDF puts the table here once the document is complete
        $mpdf->TOCpagebreakByArray( array(
            'links' => true,
            'toc-preHTML' => '<div class="toc-title" lang="' . $mpdfLang . '">' . ezpediaBookXML::text( $s['contents'] ) . '</div>',
            'toc-bookmarkText' => $s['contents'],
            'outdent' => '0',
        ) );

        // running header and footer from the contents on
        $header = '<table width="100%" class="hdr" dir="' . $dir . '"><tr><td width="60%" style="text-align: ' . ( $rtl ? 'right' : 'left' ) . ';">'
            . ezpediaBookXML::text( $s['title'] ) . '</td><td width="40%" style="text-align: ' . ( $rtl ? 'left' : 'right' ) . ';">'
            . ezpediaBookXML::text( ezpediaBook::edition() . ' · ' . ezpediaBook::version() ) . '</td></tr></table>';
        $footer = '<table width="100%" class="ftr" dir="' . $dir . '"><tr><td width="50%" style="text-align: ' . ( $rtl ? 'right' : 'left' ) . ';">'
            . ezpediaBookXML::text( ezpediaBook::siteHost() . '/' . $this->Siteaccess ) . '</td><td width="50%" style="text-align: ' . ( $rtl ? 'left' : 'right' ) . ';">'
            . ezpediaBookXML::text( $s['page'] ) . '</td></tr></table>';
        $mpdf->SetHTMLHeader( $header, 'O', true );
        $mpdf->SetHTMLFooter( $footer, 'O' );

        $converter = new ezpediaBookXML( array( $this, 'resolveLink' ), array( $this, 'resolveImage' ) );
        $done = 0;
        $first = true;
        foreach ( $book as $ns )
        {
            $nsName = $ns['name'];
            // the contents break already opened a page for the first part
            if ( !$first )
                $mpdf->AddPage();
            $first = false;
            $mpdf->WriteHTML( '<tocentry content="' . ezpediaBookXML::text( $nsName ) . '" level="0" />'
                . '<bookmark content="' . ezpediaBookXML::text( $nsName ) . '" level="0" />'
                . '<div class="part-title">' . ezpediaBookXML::text( $nsName ) . '</div><div class="part-rule"></div>'
                . '<div class="part-count">' . ezpediaBookXML::text( $s['namespace'] ) . ' · ' . count( $ns['articles'] ) . ' ' . ezpediaBookXML::text( $s['articles'] ) . '</div>',
                \Mpdf\HTMLParserMode::HTML_BODY, false, false );
            foreach ( $ns['articles'] as $entry )
            {
                $node = $entry['node'];
                $object = $node->object();
                if ( !$object )
                    continue;
                $language = $this->articleLanguage( $object );
                $text = $this->articleText( $object, $language );
                $name = trim( $text['name'] ) !== '' ? trim( $text['name'] ) : (string)$node->attribute( 'name' );
                $fallback = $language !== $locale;
                $this->Stats['chapters']++;
                $this->Stats[$fallback ? 'fallback' : 'translated']++;
                $nodeID = (int)$node->attribute( 'node_id' );
                $level = min( 3, 1 + (int)$entry['depth'] );
                $owner = $object->owner();
                $meta = ezpediaBookXML::text( $s['namespace'] ) . ': ' . ezpediaBookXML::text( $nsName )
                      . ' · ' . ezpediaBookXML::text( $s['updated'] ) . ': ' . ezpediaBookXML::text( ezpediaBook::formatDate( (int)$object->attribute( 'modified' ), $locale ) )
                      . ( $owner ? ' · ' . ezpediaBookXML::text( $s['author'] ) . ': ' . ezpediaBookXML::text( $owner->attribute( 'name' ) ) : '' )
                      . ' · <a href="' . ezpediaBookXML::text( $this->nodeURL( $nodeID ) ) . '">' . ezpediaBookXML::text( preg_replace( '#^https?://#', '', rawurldecode( $this->nodeURL( $nodeID ) ) ) ) . '</a>';
                $chapterDir = ( $fallback && !ezpediaBook::isRTL( $language ) ) ? 'ltr' : ( ezpediaBook::isRTL( $language ) ? 'rtl' : 'ltr' );
                $chapterLang = strtolower( substr( ezpediaBook::bcp47( $language ), 0, strpos( ezpediaBook::bcp47( $language ) . '-', '-' ) ) );
                $content = '';
                try
                {
                    $content = $converter->toHTML( $text['content'], 'n' . $nodeID . '-' );
                }
                catch ( Throwable $e )
                {
                    $this->log( "  node $nodeID: content not converted: " . $e->getMessage() );
                }
                $html = '<tocentry content="' . ezpediaBookXML::text( $name ) . '" level="' . $level . '" />'
                      . '<bookmark content="' . ezpediaBookXML::text( $name ) . '" level="' . $level . '" />'
                      . '<a name="n' . $nodeID . '"></a>'
                      . '<div class="' . $chapterDir . '" lang="' . $chapterLang . '" dir="' . $chapterDir . '">'
                      . '<h1 class="chapter' . ( $level > 1 ? ' sub' : '' ) . '">' . ezpediaBookXML::text( $name ) . '</h1>'
                      . '<div class="meta">' . $meta
                      . ( $fallback ? '<br /><span class="fallback" lang="' . $mpdfLang . '" dir="' . $dir . '">' . ezpediaBookXML::text( $s['fallback'] ) . '</span>' : '' )
                      . '</div>' . $content . '</div>';
                $mpdf->AddPage();
                try
                {
                    $mpdf->WriteHTML( $html, \Mpdf\HTMLParserMode::HTML_BODY, false, false );
                }
                catch ( Throwable $e )
                {
                    // one broken article never stops the book: print it as plain text
                    $this->log( "  node $nodeID: printed as plain text: " . $e->getMessage() );
                    $plain = trim( preg_replace( '/\s+/u', ' ', strip_tags( str_replace( '<', ' <', $text['content'] ) ) ) );
                    $mpdf->WriteHTML( '<div dir="' . $chapterDir . '"><p>' . ezpediaBookXML::text( $plain ) . '</p></div>', \Mpdf\HTMLParserMode::HTML_BODY, false, false );
                }
                $done++;
                if ( $done % 100 === 0 )
                    $this->log( sprintf( '  %d/%d articles, page %d, %.0fs, %d MB', $done, $count, $mpdf->page, microtime( true ) - $t0, memory_get_usage( true ) / 1048576 ) );
                // the object cache grows with every article: keep memory flat
                if ( $done % 50 === 0 )
                    eZContentObject::clearCache();
            }
        }
        $mpdf->Output( $target, \Mpdf\Output\Destination::FILE );
        $pages = (int)$mpdf->page;
        unset( $mpdf );
        $this->finishMetadata( $target, $s, $lang );
        return array_merge( $this->Stats, array( 'pages' => $pages, 'no_alias' => count( $this->NoAlias ) ) );
    }

    /**
     * The metadata mPDF cannot write: Producer (mPDF names itself), Lang of the document and the XMP packet (mPDF
     * writes XMP only in PDF/A mode). Appended as an incremental update (new Info, new Metadata stream, the catalog
     * again with /Metadata and /Lang), which every reader applies over the original.
     */
    protected function finishMetadata( $file, array $s, $lang )
    {
        $pdf = file_get_contents( $file );
        // mPDF 8.3 writes /Border [0 0 0] of internal links after the dictionary has been closed, so viewers draw a
        // black box around every contents entry and cross reference; moved inside, same length (offsets unchanged)
        $fixed = 0;
        $pdf = str_replace( "]>>\n /Border [0 0 0]endobj", "] /Border [0 0 0]>>\nendobj", $pdf, $fixed );
        if ( !preg_match( '/startxref\s+(\d+)\s+%%EOF\s*$/', $pdf, $m ) )
            throw new RuntimeException( 'no startxref in the PDF' );
        $prev = (int)$m[1];
        $trailerPos = strrpos( $pdf, 'trailer' );
        $trailer = substr( $pdf, $trailerPos, strrpos( $pdf, 'startxref' ) - $trailerPos );
        if ( !preg_match( '#/Size (\d+)#', $trailer, $size ) || !preg_match( '#/Root (\d+) 0 R#', $trailer, $root )
             || !preg_match( '#/Info (\d+) 0 R#', $trailer, $info ) )
            throw new RuntimeException( 'unexpected trailer in the PDF' );
        $size = (int)$size[1];
        $rootID = (int)$root[1];
        $infoID = (int)$info[1];
        $id = preg_match( '#/ID \[(<[0-9a-fA-F]+>\s*<[0-9a-fA-F]+>)\]#', $trailer, $idm ) ? $idm[1] : '';

        // the catalog as mPDF wrote it
        $offsets = $this->xrefOffsets( $pdf, $prev );
        if ( !isset( $offsets[$rootID] ) )
            throw new RuntimeException( 'catalog not found in the xref table' );
        $start = $offsets[$rootID];
        $end = strpos( $pdf, 'endobj', $start );
        $catalog = substr( $pdf, $start, $end - $start );
        $catalog = preg_replace( '/^\d+ 0 obj\s*/', '', $catalog );
        $catalog = rtrim( $catalog );
        if ( substr( $catalog, -2 ) !== '>>' )
            throw new RuntimeException( 'unexpected catalog in the PDF' );
        $catalog = preg_replace( '#/Lang \([^)]*\)#', '', $catalog );
        $catalog = preg_replace( '#/Metadata \d+ 0 R#', '', $catalog );
        $metaID = $size;
        $catalog = substr( $catalog, 0, -2 ) . '/Lang (' . $lang . ') /Metadata ' . $metaID . ' 0 R /MarkInfo << /Marked false >> >>';

        $title = $s['title'] . ' : ' . ezpediaBook::edition() . ' Edition : ' . ezpediaBook::version() . ' (' . ezpediaBook::languageName( $this->Locale ) . ')';
        $subject = $s['subtitle'] . ' - ' . ezpediaBook::languageName( $this->Locale ) . ' (' . $this->Locale . ')';
        $keywords = 'eZpedia, Exponential, Exponential CMS, wiki, documentation, book, ' . ezpediaBook::edition() . ', ' . ezpediaBook::version() . ', ' . $this->Locale . ', ' . $lang;
        $creator = 'eZpedia Book builder (Exponential, extension ezpedia) - ' . ezpediaBook::siteURL();
        $producer = 'Exponential ' . ( class_exists( 'eZPublishSDK' ) ? eZPublishSDK::version() : '6' ) . ' / eZpedia Book builder with mPDF ' . \Mpdf\Mpdf::VERSION;
        $now = time();
        $pdfDate = 'D:' . gmdate( 'YmdHis', $now ) . "Z00'00'";
        $isoDate = gmdate( 'Y-m-d\TH:i:s\Z', $now );

        $infoDict = '<< /Title ' . self::pdfString( $title ) . ' /Author ' . self::pdfString( self::AUTHOR ) . ' /Subject ' . self::pdfString( $subject )
                  . ' /Keywords ' . self::pdfString( $keywords ) . ' /Creator ' . self::pdfString( $creator ) . ' /Producer ' . self::pdfString( $producer )
                  . ' /CreationDate (' . $pdfDate . ') /ModDate (' . $pdfDate . ')'
                  . ' /Edition ' . self::pdfString( ezpediaBook::edition() ) . ' /BookVersion ' . self::pdfString( ezpediaBook::version() )
                  . ' /Language ' . self::pdfString( $this->Locale ) . ' >>';
        $x = function ( $v ) { return htmlspecialchars( $v, ENT_QUOTES | ENT_XML1, 'UTF-8' ); };
        $xmp = '<?xpacket begin="' . "\xEF\xBB\xBF" . '" id="W5M0MpCehiHzreSzNTczkc9d"?>' . "\n"
             . '<x:xmpmeta xmlns:x="adobe:ns:meta/"><rdf:RDF xmlns:rdf="http://www.w3.org/1999/02/22-rdf-syntax-ns#">' . "\n"
             . '<rdf:Description rdf:about="" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:pdf="http://ns.adobe.com/pdf/1.3/" xmlns:xmp="http://ns.adobe.com/xap/1.0/" xmlns:xmpRights="http://ns.adobe.com/xap/1.0/rights/">' . "\n"
             . '<dc:format>application/pdf</dc:format>' . "\n"
             . '<dc:title><rdf:Alt><rdf:li xml:lang="x-default">' . $x( $title ) . '</rdf:li><rdf:li xml:lang="' . $x( $lang ) . '">' . $x( $title ) . '</rdf:li></rdf:Alt></dc:title>' . "\n"
             . '<dc:creator><rdf:Seq><rdf:li>' . $x( self::AUTHOR ) . '</rdf:li></rdf:Seq></dc:creator>' . "\n"
             . '<dc:description><rdf:Alt><rdf:li xml:lang="x-default">' . $x( $subject ) . '</rdf:li></rdf:Alt></dc:description>' . "\n"
             . '<dc:subject><rdf:Bag>' . implode( '', array_map( function ( $k ) use ( $x ) { return '<rdf:li>' . $x( trim( $k ) ) . '</rdf:li>'; }, explode( ',', $keywords ) ) ) . '</rdf:Bag></dc:subject>' . "\n"
             . '<dc:language><rdf:Bag><rdf:li>' . $x( $lang ) . '</rdf:li></rdf:Bag></dc:language>' . "\n"
             . '<dc:publisher><rdf:Bag><rdf:li>7x</rdf:li></rdf:Bag></dc:publisher>' . "\n"
             . '<dc:rights><rdf:Alt><rdf:li xml:lang="x-default">' . $x( $s['license'] ) . '</rdf:li></rdf:Alt></dc:rights>' . "\n"
             . '<pdf:Producer>' . $x( $producer ) . '</pdf:Producer><pdf:Keywords>' . $x( $keywords ) . '</pdf:Keywords>' . "\n"
             . '<xmp:CreatorTool>' . $x( $creator ) . '</xmp:CreatorTool><xmp:CreateDate>' . $isoDate . '</xmp:CreateDate><xmp:ModifyDate>' . $isoDate . '</xmp:ModifyDate><xmp:MetadataDate>' . $isoDate . '</xmp:MetadataDate>' . "\n"
             . '<xmpRights:Marked>True</xmpRights:Marked><xmpRights:WebStatement>' . $x( ezpediaBook::siteURL() . '/' . $this->Siteaccess . '/ezpedia/book' ) . '</xmpRights:WebStatement>' . "\n"
             . '</rdf:Description></rdf:RDF></x:xmpmeta>' . "\n" . '<?xpacket end="w"?>';

        $append = "\n";
        $base = strlen( $pdf ) + 1;
        $objects = array();
        $objects[$infoID] = $base + strlen( $append );
        $append .= $infoID . " 0 obj\n" . $infoDict . "\nendobj\n";
        $objects[$metaID] = $base + strlen( $append );
        $append .= $metaID . " 0 obj\n<< /Type /Metadata /Subtype /XML /Length " . strlen( $xmp ) . " >>\nstream\n" . $xmp . "\nendstream\nendobj\n";
        $objects[$rootID] = $base + strlen( $append );
        $append .= $rootID . " 0 obj\n" . $catalog . "\nendobj\n";
        ksort( $objects );
        $xrefPos = $base + strlen( $append );
        $xref = "xref\n";
        foreach ( $objects as $num => $offset )
            $xref .= $num . " 1\n" . sprintf( '%010d 00000 n ', $offset - 1 ) . "\n";
        $append .= $xref . 'trailer' . "\n" . '<< /Size ' . ( $size + 1 ) . ' /Root ' . $rootID . ' 0 R /Info ' . $infoID . ' 0 R'
                 . ( $id !== '' ? ' /ID [' . $id . ']' : '' ) . ' /Prev ' . $prev . " >>\nstartxref\n" . ( $xrefPos - 1 ) . "\n%%EOF\n";
        file_put_contents( $file, $pdf . $append );
    }

    /** object number => byte offset, from the classic xref table at $pos */
    protected function xrefOffsets( $pdf, $pos )
    {
        $offsets = array();
        if ( substr( $pdf, $pos, 4 ) !== 'xref' )
            return $offsets;
        $p = $pos + 4;
        $len = strlen( $pdf );
        while ( $p < $len )
        {
            if ( !preg_match( '/\G\s*(\d+) (\d+)\s*\n/', $pdf, $m, 0, $p ) )
                break;
            $first = (int)$m[1];
            $n = (int)$m[2];
            $p += strlen( $m[0] );
            for ( $i = 0; $i < $n; $i++ )
            {
                $line = substr( $pdf, $p, 20 );
                $p += 20;
                if ( $line[17] === 'n' )
                    $offsets[$first + $i] = (int)substr( $line, 0, 10 );
            }
        }
        return $offsets;
    }

    /** a PDF text string: UTF-16BE with BOM, hex */
    static function pdfString( $s )
    {
        return '<FEFF' . strtoupper( bin2hex( mb_convert_encoding( (string)$s, 'UTF-16BE', 'UTF-8' ) ) ) . '>';
    }

    /* ---- running builds: one language per process (mPDF keeps the whole book in memory) ---- */

    /**
     * Why $locale needs a build now ('' when it does not): requested (admin), missing, failed, or content changed
     * and the last build is older than MinRebuildAge seconds.
     */
    static function reason( $locale, array $requests, $force = false )
    {
        if ( $force )
            return 'forced';
        // a language that is switched off is only built when it is asked for by name (a check from the admin)
        if ( isset( $requests[$locale] ) )
            return 'requested';
        if ( !ezpediaBook::isEnabled( $locale ) )
            return '';
        if ( isset( $requests['all'] ) )
            return 'requested';
        $state = ezpediaBook::state( $locale );
        $status = isset( $state['status'] ) ? $state['status'] : 'missing';
        // the queue runner holds the lock: a "building" it did not start is a build that was stopped (a manual
        // --build in progress is not seen as one; it ends with its own state)
        if ( $status === 'building' )
            return 'stopped before';
        if ( $status === 'failed' )
            return ( time() - ( isset( $state['started'] ) ? (int)$state['started'] : 0 ) ) > 6 * 3600 ? 'failed before' : '';
        if ( !ezpediaBook::localFile( $locale ) )
            return 'missing';
        $minAge = (int)ezpediaBook::setting( 'MinRebuildAge', 86400 );
        if ( isset( $state['signature'] ) && $state['signature'] !== ezpediaBook::contentSignature( $locale )
             && time() - ( isset( $state['built'] ) ? (int)$state['built'] : 0 ) >= $minAge )
            return 'content changed';
        return '';
    }

    /**
     * Build every language that needs it, each in a child process of its own siteaccess (its translations), one after
     * the other. Takes the admin's requests. Only one runner at a time (lock file).
     * @param callable $out fn( string )
     * @param string[] $only locales to consider (empty: all)
     * @return array locale => hash( reason, ok, seconds )
     */
    static function runQueue( $out, array $only = array(), $force = false, $php = null, $max = 0 )
    {
        $dir = ezpediaBook::directory();
        if ( !is_dir( $dir ) )
            mkdir( $dir, 0775, true );
        $lock = fopen( $dir . '/.builder.lock', 'c' );
        if ( !$lock || !flock( $lock, LOCK_EX | LOCK_NB ) )
        {
            $out( 'another builder is running: nothing done' );
            return array();
        }
        $php = $php ? $php : ( defined( 'PHP_BINARY' ) && PHP_BINARY ? PHP_BINARY : 'php' );
        $memory = (string)ezpediaBook::setting( 'MemoryLimit', '6G' );
        $requests = ezpediaBook::requests();
        $done = array();
        foreach ( ezpediaBook::languages() as $locale => $sa )
        {
            if ( $only && !in_array( $locale, $only, true ) )
                continue;
            $reason = self::reason( $locale, $requests, $force );
            if ( $reason === '' )
                continue;
            // --max: stop after that many builds (the timer script copies each book before the next one)
            if ( $max > 0 && count( $done ) >= $max )
                break;
            // the request is taken now: a new click while it builds asks for one more build
            if ( isset( $requests[$locale] ) )
                ezpediaBook::clearRequest( $locale );
            $out( "$locale ($sa): build, $reason" );
            $t = microtime( true );
            // lowest CPU and I/O priority, whoever started the runner: the build node serves the site
            $cmd = 'nice -n 19 ionice -c 3 ' . escapeshellarg( $php ) . ' -d memory_limit=' . escapeshellarg( $memory ) . ' '
                 . escapeshellarg( 'extension/ezpedia/bin/php/book.php' ) . ' -s ' . escapeshellarg( $sa )
                 . ' --build=' . escapeshellarg( $locale ) . ' 2>&1';
            $proc = popen( $cmd, 'r' );
            while ( $proc && !feof( $proc ) )
            {
                $line = fgets( $proc );
                if ( $line !== false && trim( $line ) !== '' )
                    $out( '  ' . preg_replace( '/^\d\d:\d\d:\d\d /', '', rtrim( $line ) ) );
            }
            $code = $proc ? pclose( $proc ) : 1;
            $done[$locale] = array( 'reason' => $reason, 'ok' => $code === 0, 'seconds' => round( microtime( true ) - $t, 1 ) );
            $out( sprintf( '%s: %s in %.0fs', $locale, $code === 0 ? 'PASS' : 'FAIL (exit ' . $code . ')', microtime( true ) - $t ) );
        }
        // an "all" request becomes one request per language, so a run cut short by --max keeps the rest
        if ( isset( $requests['all'] ) )
        {
            foreach ( ezpediaBook::languages() as $locale => $sa )
                if ( !isset( $done[$locale] ) && ezpediaBook::isEnabled( $locale ) && ( !$only || in_array( $locale, $only, true ) ) )
                    ezpediaBook::requestRebuild( $locale );
            ezpediaBook::clearRequest( 'all' );
        }
        flock( $lock, LOCK_UN );
        fclose( $lock );
        return $done;
    }

    /**
     * Build one language in this process: state "building", the PDF into a temporary file, its sidecar, then renamed
     * over the old one (readers get the old or the new file, never half of one). The old file stays when it fails.
     */
    static function buildLocale( $locale, $out )
    {
        $dir = ezpediaBook::directory();
        if ( !is_dir( $dir ) )
            mkdir( $dir, 0775, true );
        $final = ezpediaBook::filePath( $locale );
        $tmp = $dir . '/.' . basename( $final ) . '.' . getmypid() . '.tmp';
        $previous = ezpediaBook::state( $locale );
        $started = time();
        $signature = ezpediaBook::contentSignature( $locale );
        ezpediaBook::setState( $locale, array_merge( $previous, array( 'status' => 'building', 'started' => $started, 'error' => '' ) ) );
        $t = microtime( true );
        try
        {
            $builder = new ezpediaBookBuilder( $locale, $out );
            $stats = $builder->build( $tmp );
            $seconds = round( microtime( true ) - $t, 1 );
            $state = array( 'status' => 'ok', 'file' => basename( $final ), 'locale' => $locale, 'siteaccess' => ezpediaBook::siteaccessFor( $locale ), 'size' => filesize( $tmp ), 'pages' => $stats['pages'],
                            'chapters' => $stats['chapters'], 'translated' => $stats['translated'], 'fallback' => $stats['fallback'],
                            'images' => $stats['images'], 'built' => time(), 'started' => $started, 'seconds' => $seconds,
                            'signature' => $signature, 'edition' => ezpediaBook::edition(), 'version' => ezpediaBook::version(),
                            'node' => php_uname( 'n' ), 'memory_mb' => round( memory_get_peak_usage( true ) / 1048576 ), 'error' => '' );
            file_put_contents( $final . '.json.tmp', json_encode( $state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
            chmod( $tmp, 0644 );
            chmod( $final . '.json.tmp', 0644 );
            rename( $tmp, $final );
            rename( $final . '.json.tmp', $final . '.json' );
            ezpediaBook::setState( $locale, $state );
            $out( sprintf( '%s: %d pages, %.1f MB, %d chapters (%d translated, %d in English), %d images, %.0fs, peak %d MB',
                           $locale, $state['pages'], $state['size'] / 1048576, $state['chapters'], $state['translated'],
                           $state['fallback'], $state['images'], $seconds, $state['memory_mb'] ) );
            return true;
        }
        catch ( Throwable $e )
        {
            if ( is_file( $tmp ) )
                unlink( $tmp );
            $error = get_class( $e ) . ': ' . $e->getMessage() . ' (' . basename( $e->getFile() ) . ':' . $e->getLine() . ')';
            ezpediaBook::setState( $locale, array_merge( $previous, array( 'status' => 'failed', 'started' => $started, 'error' => $error ) ) );
            $out( "$locale: FAIL: $error" );
            return false;
        }
    }
}
