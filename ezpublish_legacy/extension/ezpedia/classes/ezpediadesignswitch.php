<?php
/**
 * File containing the ezpediaDesignSwitch class
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package ezpedia
 */

/**
 * The design switch of the preview siteaccess, on top of the kernel's front design switch (expFrontDesignSwitch,
 * site.ini [DesignSettings] SwitchableDesigns[]), which applies the chosen design per request, in memory, keys the
 * caches on it and sends Vary: Cookie / Cache-Control: private.
 *
 * What this class adds, only where the siteaccess switches designs:
 * - request/preinput: /(design)/<name> on any address (a design name, or an alias of
 *   [DesignSettings] SwitchableDesignAlias[<alias>]=<design>, e.g. classic, 2027) stores the choice in the cookie and
 *   sends the browser to the same address without the view parameter (302, private, no-store), so links stay clean.
 * - response/output: a "Design:" box at the bottom of the sidebar (design:ezpedia/design_switch.tpl,
 *   SwitchableDesignSidebar[]) and its small stylesheet before </head>, so no pagelayout of either design has to include it; and the cache headers (sendCacheHeaders()),
 *   as Velocity's response cache and Cloudflare ignore Vary: Cookie.
 */
class ezpediaDesignSwitch extends expFrontDesignSwitch
{
    const STYLESHEET = '/extension/ezpedia/design/wiki/stylesheets/ezpedia-design-switch.css';

    /**
     * The aliases of the designs: alias => design.
     *
     * @return array
     */
    public static function aliases( ?eZINI $ini = null )
    {
        $ini = $ini ?: eZINI::instance();
        $list = array();
        if ( $ini->hasVariable( 'DesignSettings', 'SwitchableDesignAlias' ) )
        {
            foreach ( (array)$ini->variable( 'DesignSettings', 'SwitchableDesignAlias' ) as $alias => $design )
            {
                if ( preg_match( '/^[a-z0-9][a-z0-9_-]{0,31}$/', (string)$alias ) && preg_match( self::DESIGN_PATTERN, (string)$design ) )
                    $list[(string)$alias] = (string)$design;
            }
        }
        return $list;
    }

    /**
     * The alias of a design (the first one configured), the design name without one.
     *
     * @param string $design
     * @return string
     */
    public static function slug( $design, ?eZINI $ini = null )
    {
        $alias = array_search( (string)$design, self::aliases( $ini ), true );
        return $alias !== false ? (string)$alias : (string)$design;
    }

    /**
     * The /preview siteaccess of the ezpedia2027 design review was retired at the launch (2026-12-13): every shared
     * /preview/... address answers 301 with the same address without /preview, query kept.
     */
    public static function redirectRetiredPreview()
    {
        $requestUri = (string)( $_SERVER['REQUEST_URI'] ?? '' );
        $path = (string)parse_url( $requestUri, PHP_URL_PATH );
        if ( !preg_match( '#^/preview(/|$)#i', $path ) || headers_sent() )
            return;
        $target = '/' . ltrim( (string)substr( $path, strlen( '/preview' ) ), '/' );
        $query = (string)parse_url( $requestUri, PHP_URL_QUERY );
        if ( $query !== '' )
            $target .= '?' . $query;
        header( ( $_SERVER['SERVER_PROTOCOL'] ?? 'HTTP/1.1' ) . ' 301 Moved Permanently' );
        header( 'Status: 301 Moved Permanently' );
        header( 'Location: ' . $target );
        header( 'Cache-Control: public, max-age=86400' );
        eZExecution::cleanExit();
    }

    /**
     * request/preinput: a GET or HEAD with /(design)/<name> stores the choice and redirects without it.
     */
    public static function preinput( $uri = null )
    {
        $method = strtoupper( (string)( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) );
        if ( $method !== 'GET' && $method !== 'HEAD' )
            return;
        self::redirectRetiredPreview();
        // A cookie holding an alias (ezpedia_design=classic) counts as its design, for this request only
        $cookieName = self::cookieName();
        if ( isset( $_COOKIE[$cookieName] ) && is_string( $_COOKIE[$cookieName] ) )
        {
            $aliases = self::aliases();
            $value = strtolower( $_COOKIE[$cookieName] );
            if ( isset( $aliases[$value] ) )
                $_COOKIE[$cookieName] = $aliases[$value];
        }
        $requestUri = (string)( $_SERVER['REQUEST_URI'] ?? '' );
        if ( strpos( $requestUri, '/(' . self::VIEW_PARAMETER . ')/' ) === false )
            return;

        // What a request before this one in a persistent worker changed is put back first, so SiteDesign is the
        // siteaccess's own default here (the kernel calls beginRequest() again later; the second call does nothing)
        self::beginRequest();
        $ini = eZINI::instance();
        $designs = self::designs( $ini );
        if ( !$designs )
            return;

        $path = (string)parse_url( $requestUri, PHP_URL_PATH );
        $query = (string)parse_url( $requestUri, PHP_URL_QUERY );
        if ( !preg_match( '#/\(' . self::VIEW_PARAMETER . '\)/([^/]+)#', $path, $m ) )
            return;
        $name = strtolower( rawurldecode( $m[1] ) );
        $aliases = self::aliases( $ini );
        if ( isset( $aliases[$name] ) )
            $name = $aliases[$name];

        $default = (string)$ini->variable( 'DesignSettings', 'SiteDesign' );
        $choice = self::resolve( $designs, $default, '/(' . self::VIEW_PARAMETER . ')/' . $name, null );
        // Sent as a raw header: a setcookie() followed by eZExecution::cleanExit() was lost by Velocity's persistent
        // workers (the 302 went out without its cookie), header() lines are kept
        $cookieHeader = null;
        if ( $choice['design'] === $name && $choice['cookie'] !== null )
        {
            $value = (string)$choice['cookie'];
            $cookiePath = rtrim( eZSys::wwwDir(), '/' ) . '/';
            $cookieHeader = 'Set-Cookie: ' . self::cookieName( $ini ) . '=' . rawurlencode( $value )
                . '; Expires=' . gmdate( 'D, d M Y H:i:s', $value === '' ? time() - 3600 : time() + self::COOKIE_LIFETIME ) . ' GMT'
                . '; Max-Age=' . ( $value === '' ? 0 : self::COOKIE_LIFETIME )
                . '; Path=' . $cookiePath . ( eZSys::isSSLNow() ? '; Secure' : '' ) . '; HttpOnly; SameSite=Lax';
        }

        // the same address without the view parameter (an unknown name is dropped too)
        $target = str_replace( $m[0], '', $path );
        if ( $target === '' )
            $target = '/';
        $target = '/' . ltrim( $target, '/' );
        if ( $query !== '' )
            $target .= '?' . $query;

        if ( headers_sent() )
            return;
        header( ( $_SERVER['SERVER_PROTOCOL'] ?? 'HTTP/1.1' ) . ' 302 Found' );
        header( 'Status: 302 Found' );
        header( 'Location: ' . $target );
        header( 'Cache-Control: private, no-store' );
        header( 'Vary: Cookie' );
        if ( $cookieHeader !== null )
            header( $cookieHeader, false );
        eZExecution::cleanExit();
    }

    /**
     * The cache headers of a page of a switching siteaccess. The same address answers in two designs (by the cookie),
     * and Velocity's response cache and Cloudflare key by address alone:
     * - a request with the design cookie (or a page in a chosen design), and every signed-in request
     *   (isSignedInRequest()): private, no-store, never in a shared cache;
     * - a request without it (the default design): no-cache, s-maxage=0 for browsers and Velocity (the front cache
     *   keeps it for its own 3 minutes), and, once
     *   [DesignSettings] DesignSwitchEdgeCacheControl is set, that value as Cloudflare-CDN-Cache-Control, so the edge
     *   keeps the default page. Set it only while Cloudflare's cache rule bypasses requests with the cookie.
     *   The front cache (enterngx) skips the cookie by its login map.
     * Set here because settings/override [HTTPHeaderSettings] outranks the siteaccess.
     */
    public static function sendCacheHeaders()
    {
        if ( headers_sent() )
            return;
        $ini = eZINI::instance();
        $cookieName = self::cookieName( $ini );
        $hasCookie = isset( $_COOKIE[$cookieName] ) && (string)$_COOKIE[$cookieName] !== '';
        header_remove( 'Expires' );
        if ( self::appliedDesign() !== null || $hasCookie || self::isSignedInRequest() )
        {
            header( 'Cache-Control: private, no-store' );
            header_remove( 'Cloudflare-CDN-Cache-Control' );
            return;
        }
        // Browsers revalidate (the choice shows at once), Velocity's response cache does not store it (s-maxage=0), the
        // front cache does (its lifetime is its own; requests with the cookie skip it)
        header( 'Cache-Control: public, no-cache, max-age=0, s-maxage=0' );
        $edge = $ini->hasVariable( 'DesignSettings', 'DesignSwitchEdgeCacheControl' ) ? trim( (string)$ini->variable( 'DesignSettings', 'DesignSwitchEdgeCacheControl' ) ) : '';
        if ( $edge !== '' && preg_match( '/^[a-z0-9=, -]+$/i', $edge ) )
            header( 'Cloudflare-CDN-Cache-Control: ' . $edge );
        else
            header_remove( 'Cloudflare-CDN-Cache-Control' );
    }

    /**
     * Whether the request belongs to a signed-in visitor: a registered current user, or the is_logged_in cookie the
     * kernel sets at sign-in, or a session cookie of this siteaccess (a sign-in in progress, an editor whose user is
     * not loaded yet). Such a page names the user and must never be kept by a shared cache, whatever the design.
     *
     * @return bool
     */
    public static function isSignedInRequest()
    {
        if ( !empty( $_COOKIE['is_logged_in'] ) )
            return true;
        foreach ( array_keys( $_COOKIE ) as $name )
        {
            if ( strncmp( (string)$name, 'eZSESSID', 8 ) === 0 && (string)$_COOKIE[$name] !== '' )
                return true;
        }
        try
        {
            return class_exists( 'eZSession', false ) && eZSession::hasStarted() && eZUser::isCurrentUserRegistered();
        }
        catch ( Throwable $e )
        {
            return false;
        }
    }

    /**
     * Where the element opened by $marker (e.g. '<div id="leftmenu-design">', '<nav id="leftmenu"') closes: the offset
     * of its matching end tag, counting nested elements of the same name; false when not found.
     *
     * @param string $html
     * @param string $marker
     * @return int|false
     */
    public static function elementEnd( $html, $marker )
    {
        $start = strpos( $html, $marker );
        if ( $start === false || !preg_match( '/^<([a-z][a-z0-9]*)/i', $marker, $m ) )
            return false;
        $tag = strtolower( $m[1] );
        if ( !preg_match_all( '#<(/?)' . $tag . '\b[^>]*>#i', $html, $all, PREG_OFFSET_CAPTURE | PREG_SET_ORDER, $start ) )
            return false;
        $depth = 0;
        foreach ( $all as $match )
        {
            $depth += $match[1][0] === '/' ? -1 : 1;
            if ( $depth === 0 )
                return $match[0][1];
        }
        return false;
    }

    /**
     * response/output: the "Design:" box at the bottom of the sidebar (template design:ezpedia/design_switch.tpl, the
     * menubox markup both designs style), on HTML pages of a switching siteaccess only. The sidebar is the element
     * SwitchableDesignSidebar[<current design>] opens. Pages without a sidebar get no box (the view parameter works
     * on every address).
     *
     * @param string $html
     * @return string
     */
    public static function output( $html )
    {
        if ( !is_string( $html ) || !self::isActive() )
            return $html;
        self::sendCacheHeaders();
        if ( stripos( $html, '</body>' ) === false || strpos( $html, 'ezpedia-design-switch' ) !== false )
            return $html;
        try
        {
            $data = self::switchData();
            if ( !$data || count( $data['designs'] ) < 2 )
                return $html;
            $ini = eZINI::instance();
            $sidebars = $ini->hasVariable( 'DesignSettings', 'SwitchableDesignSidebar' ) ? (array)$ini->variable( 'DesignSettings', 'SwitchableDesignSidebar' ) : array();
            $current = (string)$data['current'];
            if ( empty( $sidebars[$current] ) )
                return $html;
            $end = self::elementEnd( $html, (string)$sidebars[$current] );
            if ( $end === false )
                return $html;
            $path = (string)parse_url( (string)( $_SERVER['REQUEST_URI'] ?? '/' ), PHP_URL_PATH );
            $path = rtrim( preg_replace( '#/\(' . self::VIEW_PARAMETER . '\)/[^/]+#', '', $path ), '/' );
            $choices = array();
            foreach ( $data['designs'] as $design )
            {
                $slug = self::slug( $design['name'], $ini );
                $choices[] = array( 'name' => $design['name'], 'slug' => $slug, 'label' => $design['label'],
                                    'current' => $design['current'], 'default' => $design['default'],
                                    'href' => $path . '/(' . self::VIEW_PARAMETER . ')/' . rawurlencode( $slug ) );
            }
            $tpl = eZTemplate::factory();
            $tpl->setVariable( 'design_switch', array( 'current' => $current, 'choices' => $choices ) );
            $markup = $tpl->fetch( 'design:ezpedia/design_switch.tpl' );
            if ( !is_string( $markup ) || trim( $markup ) === '' )
                return $html;
            $html = substr( $html, 0, $end ) . $markup . substr( $html, $end );
            $headEnd = stripos( $html, '</head>' );
            if ( $headEnd !== false )
            {
                $link = '<link rel="stylesheet" type="text/css" href="' . htmlspecialchars( rtrim( eZSys::wwwDir(), '/' ) . self::STYLESHEET, ENT_QUOTES ) . '" />' . "\n";
                $html = substr( $html, 0, $headEnd ) . $link . substr( $html, $headEnd );
            }
        }
        catch ( Throwable $e )
        {
            eZDebug::writeError( $e->getMessage(), __METHOD__ );
        }
        return $html;
    }
}
