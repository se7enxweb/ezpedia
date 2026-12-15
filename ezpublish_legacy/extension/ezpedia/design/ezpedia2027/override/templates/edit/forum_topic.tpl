{* ezpedia2027: start or edit a forum topic (class forum_topic), owner 2026-12-13: the same form and fields as the
   wiki design (subject, message, notify me, sticky for the sticky groups; Send for publishing, Discard, the same
   redirects), laid out as a modern card, mobile first (ezpedia2027-forum.css). *}
<div class="ezp-compose">
    <form enctype="multipart/form-data" method="post" action={concat( "/content/edit/", $object.id, "/", $edit_version, "/", $edit_language|not|choose( concat( $edit_language, "/" ), '' ) )|ezurl}>
    <header class="ezp-compose-head">
        <p class="ezp-compose-kicker">{'eZpedia Exp Discussion Forums'|i18n( 'design/ezpedia2027' )}</p>
        <h1>{cond( $object.status|eq( 0 ), 'New topic'|i18n( 'design/base' ), "Edit %1 - %2"|i18n( "design/base",, array( $class.name|wash, $object.name|wash ) ) )}</h1>
    </header>
    {include uri="design:content/edit_validation.tpl"}
    <div hidden><input type="hidden" name="UseNodeAssigments" value="0" /></div>
    <input type="hidden" name="MainNodeID" value="{$main_node_id}" />
    <div class="ezp-compose-field"><h2 class="ezp-compose-label">{'Subject'|i18n( 'design/base' )}</h2>{attribute_edit_gui attribute=$object.data_map.subject}</div>
    <div class="ezp-compose-field"><h2 class="ezp-compose-label">{'Message'|i18n( 'design/base' )}</h2>{attribute_edit_gui attribute=$object.data_map.message}
        <p class="ezp-compose-hint">{'Plain text. Use <code>…</code> for code, <literal>…</literal> for preformatted text, <strong> and <emphasize> for emphasis. Links are made clickable.'|i18n( 'design/ezpedia2027' )|wash}</p></div>
    <div class="ezp-compose-field ezp-compose-check"><h2 class="ezp-compose-label">{'Notify me about updates'|i18n( 'design/base' )}</h2>{attribute_edit_gui attribute=$object.data_map.notify_me}</div>
    {def $current_user=fetch( 'user', 'current_user' ) $sticky_groups=ezini( 'ForumSettings', 'StickyUserGroupArray', 'forum.ini' ) $sticky_shown=false()}
    {foreach $sticky_groups as $sticky}{if and( $sticky_shown|not, $current_user.groups|contains( $sticky ) )}{set $sticky_shown=true()}
    <div class="ezp-compose-field ezp-compose-check"><h2 class="ezp-compose-label">{'Sticky'|i18n( 'design/base' )}</h2>{attribute_edit_gui attribute=$object.data_map.sticky}</div>
    {/if}{/foreach}
    {undef $current_user $sticky_groups $sticky_shown}
    {def $discardRedirectNode=fetch( 'content', 'node', hash( 'node_id', $main_node_id ) )
         $publishRedirectNode=fetch( 'content', 'node', hash( 'node_id', $object.main_node_id ) )}
    <p class="ezp-compose-hint ezp-license-notice">{'By saving, you agree your contribution is licensed under the GFDL v1.3 or later and its copyright is assigned to the Exponential Foundation.'|i18n( 'design/ezpedia2027' )} <a href={'/about/license'|ezurl}>{'License'|i18n( 'design/ezpedia2027' )}</a></p>
    <div class="ezp-compose-buttons">
        <button class="ezp-btn ezp-btn-primary" type="submit" name="PublishButton" value="1">{'Send for publishing'|i18n( 'design/base' )}</button>
        <button class="ezp-btn ezp-btn-quiet" type="submit" name="DiscardButton" value="1">{'Discard'|i18n( 'design/base' )}</button>
        <input type="hidden" name="DiscardConfirm" value="0" />
        <input type="hidden" name="RedirectURIAfterPublish" value="{$publishRedirectNode.url}" />
        <input type="hidden" name="RedirectIfDiscarded" value="{$discardRedirectNode.url}" />
    </div>
    {undef $discardRedirectNode $publishRedirectNode}
    </form>
</div>
