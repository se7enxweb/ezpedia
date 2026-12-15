<?php
/**
 * ezpedia/book: the eZpedia Book of the siteaccess's language as a PDF (/en/ezpedia/book, /de/ezpedia/book ...);
 * ezpedia/book/<locale> names another language. The PDF is never made here: the builder makes it in the background
 * (bin/php/book.php). While a language has none yet, a short page says it is being prepared (200, not cached).
 *
 * The file is sent with its name (the-ezpedia-book-2027-01-v0.0.1.1-<locale>.pdf), inline, with Last-Modified and an
 * ETag, so readers and caches ask again with a conditional GET and get a 304 while the book is the same.
 *
 * @license GNU General Public License v2.0 (or any later version)
 */

$Module = $Params['Module'];
$locale = isset( $Params['Locale'] ) ? (string)$Params['Locale'] : '';
if ( $locale === '' || !ezpediaBook::siteaccessFor( $locale ) )
{
    if ( $locale !== '' )
        return $Module->handleError( eZError::KERNEL_NOT_AVAILABLE, 'kernel' );
    $locale = ezpediaBook::currentLocale();
}

// a language whose book is switched off (owner 2026-12-14: the books that would be almost all English) sends
// readers to the English book; its files stay for checks in the admin
if ( !ezpediaBook::isEnabled( $locale ) )
{
    $fallback = ezpediaBook::fallbackLocale();
    header( 'Cache-Control: public, max-age=300, s-maxage=0' );
    header( 'Cloudflare-CDN-Cache-Control: max-age=300' );
    header( 'X-Accel-Expires: 0' );
    header( 'Location: /' . ezpediaBook::siteaccessFor( $fallback ) . '/ezpedia/book', true, 302 );
    header( 'Content-Type: text/plain; charset=utf-8' );
    eZExecution::cleanExit();
}

$file = ezpediaBook::localFile( $locale );

if ( !$file )
{
    // not built yet: a friendly page instead of an error, a document of its own so no cache keeps it
    $state = ezpediaBook::state( $locale );
    $tpl = eZTemplate::factory();
    $tpl->setVariable( 'locale', $locale );
    $tpl->setVariable( 'http_locale', ezpediaBook::bcp47( $locale ) );
    $tpl->setVariable( 'dir', ezpediaBook::isRTL( $locale ) ? 'rtl' : 'ltr' );
    $tpl->setVariable( 'language_name', ezpediaBook::languageName( $locale ) );
    $tpl->setVariable( 'book_title', ezpediaBook::tr( 'The eZpedia Book' ) );
    $tpl->setVariable( 'edition', ezpediaBook::edition() );
    $tpl->setVariable( 'version', ezpediaBook::version() );
    $tpl->setVariable( 'file_name', ezpediaBook::fileName( $locale ) );
    $tpl->setVariable( 'status', isset( $state['status'] ) ? $state['status'] : 'missing' );
    $html = $tpl->fetch( 'design:ezpedia/book_preparing.tpl' );
    header_remove( 'Expires' );
    header_remove( 'Last-Modified' );
    header_remove( 'Cloudflare-CDN-Cache-Control' );
    header( 'Cache-Control: no-store, max-age=0' );
    header( 'X-Accel-Expires: 0' );
    header( 'Content-Type: text/html; charset=utf-8' );
    header( 'Content-Length: ' . strlen( $html ) );
    if ( !isset( $_SERVER['REQUEST_METHOD'] ) || $_SERVER['REQUEST_METHOD'] !== 'HEAD' )
        echo $html;
    eZExecution::cleanExit();
}

// Velocity passes a PHP worker's 15 MB body slowly (~20 s against 0.16 s under PHP-FPM); its static files go out at
// once. There (Delivery=auto) or always (redirect) the answer is a redirect to the file itself, its build time in
// the query so no cache keeps an older book under the same name.
$delivery = (string)ezpediaBook::setting( 'Delivery', 'auto' );
if ( $delivery === 'redirect' || ( $delivery === 'auto' && defined( 'QBIX_SERVER_VERSION' ) ) )
{
    $target = '/' . ltrim( $file['path'], '/' ) . '?built=' . $file['mtime'];
    header_remove( 'Expires' );
    header_remove( 'Last-Modified' );
    header( 'Cache-Control: public, max-age=300, s-maxage=0' );
    header( 'Cloudflare-CDN-Cache-Control: max-age=300' );
    header( 'X-Accel-Expires: 0' );
    header( 'Content-Language: ' . ezpediaBook::bcp47( $locale ) );
    header( 'Location: ' . $target, true, 302 );
    header( 'Content-Type: text/plain; charset=utf-8' );
    if ( !isset( $_SERVER['REQUEST_METHOD'] ) || $_SERVER['REQUEST_METHOD'] !== 'HEAD' )
        echo $target, "\n";
    eZExecution::cleanExit();
}

$etag = '"book-' . substr( md5( $file['file'] . '|' . $file['size'] . '|' . $file['mtime'] ), 0, 20 ) . '"';
$lastModified = gmdate( 'D, d M Y H:i:s', $file['mtime'] ) . ' GMT';
$maxAge = max( 0, (int)ezpediaBook::setting( 'HTTPMaxAge', 3600 ) );

header_remove( 'Pragma' );
header_remove( 'Set-Cookie' );
// browsers keep it HTTPMaxAge and revalidate with the ETag; Cloudflare's edge keeps it as long; the node's own caches
// (Velocity's response cache: s-maxage=0, nginx's micro cache: X-Accel-Expires 0) do not keep 15 MB files, so a new
// build is served by the node at once
header( 'Cache-Control: public, max-age=' . $maxAge . ', s-maxage=0, stale-if-error=86400' );
header( 'Expires: ' . gmdate( 'D, d M Y H:i:s', time() + $maxAge ) . ' GMT' );
header( 'Cloudflare-CDN-Cache-Control: max-age=' . $maxAge . ', stale-if-error=86400' );
header( 'X-Accel-Expires: 0' );
header( 'Last-Modified: ' . $lastModified );
header( 'ETag: ' . $etag );
header( 'Content-Language: ' . ezpediaBook::bcp47( $locale ) );
header( 'X-Content-Type-Options: nosniff' );

$ifNoneMatch = isset( $_SERVER['HTTP_IF_NONE_MATCH'] ) ? (string)$_SERVER['HTTP_IF_NONE_MATCH'] : '';
$ifModifiedSince = isset( $_SERVER['HTTP_IF_MODIFIED_SINCE'] ) ? strtotime( (string)$_SERVER['HTTP_IF_MODIFIED_SINCE'] ) : false;
if ( ( $ifNoneMatch !== '' && in_array( $etag, array_map( 'trim', explode( ',', $ifNoneMatch ) ), true ) )
     || ( $ifNoneMatch === '' && $ifModifiedSince !== false && $ifModifiedSince >= $file['mtime'] ) )
{
    header( 'HTTP/1.1 304 Not Modified' );
    eZExecution::cleanExit();
}

$name = $file['file'];
header( 'Content-Type: application/pdf' );
header( 'Content-Disposition: inline; filename="' . $name . '"; filename*=UTF-8\'\'' . rawurlencode( $name ) );
header( 'Content-Length: ' . $file['size'] );
if ( !isset( $_SERVER['REQUEST_METHOD'] ) || $_SERVER['REQUEST_METHOD'] !== 'HEAD' )
{
    $fp = fopen( $file['path'], 'rb' );
    if ( $fp )
    {
        // in pieces, each flushed: Velocity sends a flushed piece at once instead of holding the whole file
        while ( !feof( $fp ) )
        {
            echo fread( $fp, 1048576 );
            flush();
        }
        fclose( $fp );
    }
}
eZExecution::cleanExit();
