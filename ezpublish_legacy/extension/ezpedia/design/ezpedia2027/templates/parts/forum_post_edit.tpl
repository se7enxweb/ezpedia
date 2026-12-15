{* ezpedia2027 forums: the Edit button of one post (parts/forum_post.tpl), also sent by ezpediame::state for a post
   the signed-in visitor may edit when the page came from the shared cache. Parameter: object_id *}
<form class="ezp-post-edit" method="post" action={"content/action/"|ezurl}>
    <input type="hidden" name="ContentObjectID" value="{$object_id}" />
    <input type="hidden" name="ContentObjectLanguageCode" value="eng-US" />
    <button class="ezp-btn ezp-btn-small" type="submit" name="EditButton" value="1">{'Edit'|i18n( 'design/base' )}</button>
</form>
