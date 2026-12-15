{* ezpedia2027 forums (owner 2026-12-13): the posting buttons, prominent. Parameters: node (the forum or the topic),
   class ('forum_topic' for "New topic" on a forum, 'forum_reply' for "Reply" on a topic), can_create.
   The form is the one the forums always sent (content/action NewButton, ActionAddToNotification); without the right
   to post it offers the login. *}
<div class="ezp-me-slot" data-ezp-me="forum-actions" data-ezp-me-node="{$node.node_id}" data-ezp-me-class="{$class|wash}">
{if $can_create}
<form class="ezp-forum-actions" method="post" action={"content/action/"|ezurl}>
    <button class="ezp-btn ezp-btn-primary" type="submit" name="NewButton" value="1"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M12 5v14"/><path d="M5 12h14"/></svg><span>{cond( $class|eq( 'forum_topic' ), 'New topic'|i18n( 'design/base' ), 'Reply'|i18n( 'design/ezpedia2027' ) )}</span></button>
    <button class="ezp-btn ezp-btn-quiet" type="submit" name="ActionAddToNotification" value="1"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg><span>{'Keep me updated'|i18n( 'design/base' )}</span></button>
    <input type="hidden" name="ContentNodeID" value="{$node.node_id}" />
    <input type="hidden" name="ContentObjectID" value="{$node.contentobject_id}" />
    <input type="hidden" name="NodeID" value="{$node.node_id}" />
    <input type="hidden" name="ClassIdentifier" value="{$class|wash}" />
    <input type="hidden" name="ContentLanguageCode" value="eng-US" />
    <input type="hidden" name="ContentObjectLanguageCode" value="eng-US" />
</form>
{else}
<p class="ezp-forum-login"><a class="ezp-btn ezp-btn-primary" href={concat( '/user/login?RedirectURI=/', $node.url_alias )|ezurl}>{'Log in to post'|i18n( 'design/ezpedia2027' )}</a> <span>{'You need an eZpedia account to start topics and reply.'|i18n( 'design/ezpedia2027' )}</span></p>
{/if}</div>
