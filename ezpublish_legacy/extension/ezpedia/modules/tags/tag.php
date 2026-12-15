<?php
/**
 * tags/tag/<slug> (/tags/tag/caching): the articles of one tag, the newest change first, 25 a page.
 * An unknown tag is a 404; the old form /tags/tag/<keyword> (spaces, capitals) is redirected to the slug.
 * @license GNU General Public License v2.0 (or any later version)
 */
$Module = $Params['Module'];
$slug = isset( $Params['Slug'] ) ? (string)$Params['Slug'] : '';
if ( $slug === '' )
    return $Module->redirectTo( '/tags' );
$tag = ezpediaTagList::tagBySlug( $slug );
if ( !$tag )
{
    $canonical = ezpediaTagList::slug( rawurldecode( $slug ) );
    if ( $canonical !== $slug && ezpediaTagList::tagBySlug( $canonical ) )
    {
        $Module->redirectTo( '/tags/tag/' . $canonical );
        return;
    }
    return $Module->handleError( eZError::KERNEL_NOT_AVAILABLE, 'kernel' );
}
$offset = isset( $Params['UserParameters']['offset'] ) ? max( 0, (int)$Params['UserParameters']['offset'] ) : 0;
$tpl = eZTemplate::factory();
$tpl->setVariable( 'tag', $tag );
$tpl->setVariable( 'offset', $offset );
$tpl->setVariable( 'limit', 25 );
$tpl->setVariable( 'view_parameters', array( 'offset' => $offset ) );
$Result = array();
$Result['content'] = $tpl->fetch( 'design:tags/tag.tpl' );
$Result['path'] = array( array( 'text' => ezpI18n::tr( 'design/ezpedia/tags', 'Tags' ), 'url' => '/tags' ),
                         array( 'text' => $tag['keyword'], 'url' => false ) );
$Result['title'] = ezpI18n::tr( 'design/ezpedia/tags', 'Articles tagged %tag', null, array( '%tag' => $tag['keyword'] ) );
