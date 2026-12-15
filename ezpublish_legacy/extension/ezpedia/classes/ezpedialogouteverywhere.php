<?php
/**
 * exp_sso member: the kernel's /user/logout signs out everywhere (2026-12-14, owner).
 *
 * This site is an exp_sso member of share.exponential.earth. The kernel's /user/logout ends only the session here, so
 * the visitor stayed signed in on share and AutoCheck signed them straight back in. Every Logout link of this site's
 * designs (and of the me.js answers) is the kernel's /user/logout, so this request/input listener sends that request
 * to exp_sso's /expsso/logout instead (member: sign out here, then share's sign-out everywhere: browser chain to every
 * member, hive user.logout, FollowLogout). Only on the public member hosts ([MemberSettings] Audiences[]), never on an
 * editor or admin host.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */
class ezpediaLogoutEverywhere
{
    /**
     * @param eZURI $uri
     */
    public static function requestInput( $uri = null )
    {
        if ( !$uri instanceof eZURI || !class_exists( 'expSsoConfig' ) || !expSsoConfig::enabled( 'MemberSettings' ) )
            return null;
        if ( !preg_match( '#(^|/)user/logout(/|$)#', trim( $uri->originalURIString( false ), '/' ) ) )
            return null;
        $host = strtolower( preg_replace( '/:\d+$/', '', (string)eZSys::hostname() ) );
        if ( !in_array( $host, array_map( 'strtolower', expSsoConfig::getArray( 'MemberSettings', 'Audiences' ) ), true ) )
            return null;
        // the current siteaccess's prefix (path-matched siteaccesses), so this session is the one that ends
        $url = '/expsso/logout';
        eZURI::transformURI( $url, false, 'relative' );
        expSsoHttp::go( $url );
        return null;
    }
}
