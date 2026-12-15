<?php
/**
 * ezpedia/books: the eZpedia Book in the admin (/wiki_admin/ezpedia/books): every language's PDF with its state,
 * pages, size, build time, and a rebuild button per language and for all. Policy ezpedia/book_admin (administrators).
 * A rebuild is only a request (ezsite_data): the builder in the background takes it at its next run.
 * @license GNU General Public License v2.0 (or any later version)
 */

$Module = $Params['Module'];
$http = eZHTTPTool::instance();
$message = '';

if ( $http->hasPostVariable( 'RebuildButton' ) || $http->hasPostVariable( 'RebuildAllButton' ) )
{
    $user = eZUser::currentUser();
    $locale = $http->hasPostVariable( 'RebuildAllButton' ) ? 'all' : (string)$http->postVariable( 'RebuildButton' );
    if ( ezpediaBook::requestRebuild( $locale, (int)$user->attribute( 'contentobject_id' ) ) )
    {
        eZLog::write( sprintf( 'rebuild of %s requested by user %d', $locale, $user->attribute( 'contentobject_id' ) ), 'ezpedia-book.log' );
        $message = $locale === 'all'
            ? ezpediaBook::tr( 'A rebuild of every language was requested.' )
            : ezpediaBook::tr( 'A rebuild of %locale was requested.', array( '%locale' => $locale ) );
    }
    // POST, redirect, GET: a reload does not ask again
    $http->setSessionVariable( 'EzpediaBookMessage', $message );
    return $Module->redirectTo( '/ezpedia/books' );
}
if ( $http->hasSessionVariable( 'EzpediaBookMessage' ) )
{
    $message = (string)$http->sessionVariable( 'EzpediaBookMessage' );
    $http->removeSessionVariable( 'EzpediaBookMessage' );
}

$tpl = eZTemplate::factory();
$tpl->setVariable( 'books', ezpediaBook::overview() );
$tpl->setVariable( 'title', ezpediaBook::tr( 'The eZpedia Book' ) );
$tpl->setVariable( 'edition', ezpediaBook::edition() );
$tpl->setVariable( 'version', ezpediaBook::version() );
$tpl->setVariable( 'directory', ezpediaBook::directory() );
$tpl->setVariable( 'node', php_uname( 'n' ) );
$tpl->setVariable( 'message', $message );

$Result = array();
$Result['content'] = $tpl->fetch( 'design:ezpedia/books.tpl' );
$Result['path'] = array( array( 'url' => false, 'text' => ezpediaBook::tr( 'The eZpedia Book' ) ) );
$Result['left_menu'] = 'design:parts/setup/menu.tpl';
return $Result;
