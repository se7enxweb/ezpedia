<?php
/**
 * eZpedia: every user and user group object has the site's default language ([RegionalSettings] DefaultLanguage
 * in wiki.ini, eng-US) as its main, always-available translation.
 *
 * A user registered on a language site (/de, /fr ...) is created in that site's first language, and an object
 * imported from share comes in the exporting site's language. The profile is then edited in a language whose
 * untranslatable fields (name, account, location) belong to another translation. This part runs after the share
 * import (CronjobPart-import_feed) and gives each such object the default language with the kernel's own calls:
 * a new version in the default language copied from the object's main language, published as the user (a user
 * group as the administrator), then made the main language and always available. Other translations stay; the
 * account (login, email, password hash, enabled) is not touched, which is checked per object.
 *
 * At most 50 objects a run. Prints one line per object (ids only) and a summary.
 */
$cli = isset( $cli ) ? $cli : eZCLI::instance();
$db = eZDB::instance();
$wikiIni = eZINI::instance( 'wiki.ini' );
$locale = $wikiIni->hasVariable( 'RegionalSettings', 'DefaultLanguage' ) ? $wikiIni->variable( 'RegionalSettings', 'DefaultLanguage' ) : 'eng-US';
$language = eZContentLanguage::fetchByLocale( $locale );
if ( !$language )
{
    $cli->warning( "ezpedia_user_main_language: $locale is not a content language, nothing done" );
    return;
}
$languageID = (int)$language->attribute( 'id' );
$escaped = $db->escapeString( $locale );

$rows = $db->arrayQuery( "SELECT o.id, c.identifier cls FROM ezcontentobject o JOIN ezcontentclass c ON c.id=o.contentclass_id AND c.version=0
    WHERE o.status=1 AND c.identifier IN ('user','user_group')
      AND ( o.initial_language_id<>$languageID OR (o.language_mask & 1)=0
            OR NOT EXISTS ( SELECT 1 FROM ezcontentobject_attribute a WHERE a.contentobject_id=o.id AND a.version=o.current_version AND a.language_code='$escaped' ) )
    ORDER BY o.id", array( 'limit' => 50 ) );
if ( !$rows )
{
    return;
}

$accountState = function ( $id ) use ( $db ) {
    return md5( json_encode( array(
        $db->arrayQuery( "SELECT login, email, password_hash, password_hash_type FROM ezuser WHERE contentobject_id=" . (int)$id ),
        $db->arrayQuery( "SELECT is_enabled FROM ezuser_setting WHERE user_id=" . (int)$id ) ) ) );
};
$previousUser = eZUser::currentUser();
$done = 0;
$failed = 0;
foreach ( $rows as $row )
{
    $id = (int)$row['id'];
    eZContentObject::clearCache();
    $object = eZContentObject::fetch( $id );
    if ( !$object instanceof eZContentObject )
        continue;
    $before = $accountState( $id );
    $actor = $row['cls'] === 'user' ? eZUser::fetch( $id ) : null;
    if ( !$actor instanceof eZUser )
        $actor = eZUser::fetch( (int)eZINI::instance()->variable( 'UserSettings', 'UserCreatorID' ) ) ?: eZUser::fetch( 14 );
    eZUser::setCurrentlyLoggedInUser( $actor, $actor->id() );

    $have = $object->currentVersion()->translationList( false, false );
    if ( !in_array( $locale, $have ) )
    {
        $main = $object->initialLanguageCode();
        if ( !$main || !in_array( $main, $have ) )
            $main = $have[0];
        $version = $object->createNewVersionIn( $locale, $main, false, false );
        if ( !$version instanceof eZContentObjectVersion )
        {
            $cli->warning( "ezpedia_user_main_language: object $id: no new version" );
            $failed++;
            continue;
        }
        $versionNumber = (int)$version->attribute( 'version' );
        // a serialized account draft in the copy would be applied on publish; the published account stays as it is
        $db->query( "UPDATE ezcontentobject_attribute SET data_text='' WHERE contentobject_id=$id AND version=$versionNumber AND data_type_string='ezuser'" );
        $result = eZOperationHandler::execute( 'content', 'publish', array( 'object_id' => $id, 'version' => $versionNumber ) );
        if ( !isset( $result['status'] ) || $result['status'] != eZModuleOperationInfo::STATUS_CONTINUE )
        {
            $cli->warning( "ezpedia_user_main_language: object $id: publish did not finish" );
            $failed++;
            continue;
        }
        eZContentObject::clearCache();
        $object = eZContentObject::fetch( $id );
    }
    if ( (int)$object->attribute( 'initial_language_id' ) !== $languageID )
        eZContentOperationCollection::updateInitialLanguage( $id, $languageID );
    eZContentObject::clearCache();
    $object = eZContentObject::fetch( $id );
    if ( !$object->isAlwaysAvailable() )
        eZContentOperationCollection::updateAlwaysAvailable( $id, true );

    eZContentObject::clearCache();
    $object = eZContentObject::fetch( $id );
    $ok = (int)$object->attribute( 'initial_language_id' ) === $languageID && $object->isAlwaysAvailable()
          && $accountState( $id ) === $before;
    if ( $row['cls'] === 'user' )
        eZUser::purgeUserCacheByUserId( $id );
    eZContentCacheManager::clearContentCacheIfNeeded( $id );
    if ( $ok )
    {
        $done++;
        $cli->output( "ezpedia_user_main_language: object $id now has $locale as its main language" );
    }
    else
    {
        $failed++;
        $cli->warning( "ezpedia_user_main_language: object $id: state after the change is not as expected" );
    }
}
if ( $previousUser instanceof eZUser )
    eZUser::setCurrentlyLoggedInUser( $previousUser, $previousUser->id() );
$cli->output( "ezpedia_user_main_language: $done changed, $failed failed" );
