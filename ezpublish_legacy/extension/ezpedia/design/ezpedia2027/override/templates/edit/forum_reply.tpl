{* ezpedia2027: write or edit a forum reply (class forum_reply), owner 2026-12-13: the wiki design's form (every
   attribute through content/edit_attribute.tpl; Send for publishing, Discard; back to the topic either way), laid out as
   a modern card, mobile first (ezpedia2027-forum.css). *}
{def $discardRedirectNode=fetch( 'content', 'node', hash( 'node_id', $main_node_id ) )}
<div class="ezp-compose">
    <form enctype="multipart/form-data" method="post" action={concat( "/content/edit/", $object.id, "/", $edit_version, "/", $edit_language|not|choose( concat( $edit_language, "/" ), '' ) )|ezurl}>
    <header class="ezp-compose-head">
        <p class="ezp-compose-kicker">{'Reply to'|i18n( 'design/ezpedia2027' )} <a href={$discardRedirectNode.url_alias|ezurl}>{$discardRedirectNode.name|wash}</a></p>
        <h1>{cond( $object.status|eq( 0 ), 'Your reply'|i18n( 'design/ezpedia2027' ), "Edit %1 - %2"|i18n( "design/base",, array( $class.name|wash, $object.name|wash ) ) )}</h1>
    </header>
    {include uri="design:content/edit_validation.tpl"}
    <div hidden><input type="hidden" name="UseNodeAssigments" value="0" /></div>
    <input type="hidden" name="MainNodeID" value="{$main_node_id}" />
    <div class="ezp-compose-fields">{include uri="design:content/edit_attribute.tpl"}</div>
    <p class="ezp-compose-hint">{'Plain text. Use <code>…</code> for code, <literal>…</literal> for preformatted text, <strong> and <emphasize> for emphasis. Links are made clickable.'|i18n( 'design/ezpedia2027' )|wash}</p>
    <p class="ezp-compose-hint ezp-license-notice">{'By saving, you agree your contribution is licensed under the GFDL v1.3 or later and its copyright is assigned to the Exponential Foundation.'|i18n( 'design/ezpedia2027' )} <a href={'/about/license'|ezurl}>{'License'|i18n( 'design/ezpedia2027' )}</a></p>
    <div class="ezp-compose-buttons">
        <button class="ezp-btn ezp-btn-primary" type="submit" name="PublishButton" value="1">{'Send for publishing'|i18n( 'design/base' )}</button>
        <button class="ezp-btn ezp-btn-quiet" type="submit" name="DiscardButton" value="1">{'Discard'|i18n( 'design/base' )}</button>
        <input type="hidden" name="DiscardConfirm" value="0" />
        <input type="hidden" name="RedirectURIAfterPublish" value="{$discardRedirectNode.url}" />
        <input type="hidden" name="RedirectIfDiscarded" value="{$discardRedirectNode.url}" />
    </div>
    </form>
</div>
{undef $discardRedirectNode}
