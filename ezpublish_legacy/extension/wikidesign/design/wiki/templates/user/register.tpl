{* eZpedia: design/standard/templates/user/register.tpl with the license and copyright notice (2026-12-14) *}
<form enctype="multipart/form-data"  action={"/user/register/"|ezurl} method="post" name="Register">

<div class="maincontentheader">
<h1>{"Register user"|i18n("design/standard/user")}</h1>
</div>

{if and( and( is_set( $checkErrNodeId ), $checkErrNodeId ), eq( $checkErrNodeId, true ) )}
    <div class="message-error">
        <h2><span class="time">[{currentdate()|l10n( shortdatetime )}]</span> {$errMsg}</h2>
    </div>
{/if}

{section show=$validation.processed}

    {section name=UnvalidatedAttributes loop=$validation.attributes show=$validation.attributes}
        <div class="warning">
        <h2>{"Input did not validate"|i18n("design/standard/user")}</h2>
        <ul>
        <li>{$UnvalidatedAttributes:item.name|wash}: {$UnvalidatedAttributes:item.description|wash}</li>
        </ul>
        </div>
    {section-else}
        <div class="feedback">
        <h2>{"Input was stored successfully"|i18n("design/standard/user")}</h2>
        </div>
    {/section}

{/section}

{section show=count($content_attributes)|gt(0)}
    {foreach $content_attributes as $attribute}{include uri='design:user/register_attribute.tpl' attribute=$attribute}{/foreach}

    {include uri='design:mailpreferences/parts/signup.tpl' categories=first_set( $mail_categories, array() )}

    <div class="block license-notice">
        <p>{'By registering, you agree that your contributions to eZpedia are licensed under the GFDL v1.3 or later and that their copyright is assigned to the Exponential Foundation.'|i18n( 'design/wiki/user' )} <a href={'/about/license'|ezurl}>{'License'|i18n( 'design/wiki/user' )}</a></p>
    </div>

    <div class="block">
        <p>{"Please note that your browser must use and support cookies to register a new user."|i18n("design/standard/user")}</p>
    </div>

    <div class="buttonblock">
    {if and( is_set( $checkErrNodeId ), $checkErrNodeId )|not()}
        <input class="button" type="submit" id="PublishButton" name="PublishButton" value="{'Register'|i18n('design/standard/user')}" onclick="window.setTimeout( disableButtons, 1 ); return true;" />
    {else}
        <input class="button" type="submit" id="PublishButton" name="PublishButton" disabled="disabled" value="{'Register'|i18n('design/standard/user')}" onclick="window.setTimeout( disableButtons, 1 ); return true;" />
    {/if}
        <input class="button" type="submit" id="CancelButton" name="CancelButton" value="{'Discard'|i18n('design/standard/user')}" onclick="window.setTimeout( disableButtons, 1 ); return true;" />
    </div>
{section-else}
    <div class="warning">
        <h2>{"Unable to register new user"|i18n("design/standard/user")}</h2>
    </div>
    <div class="buttonblock">
        <input class="button" type="submit" id="CancelButton" name="CancelButton" value="{'Back'|i18n('design/standard/user')}" onclick="window.setTimeout( disableButtons, 1 ); return true;" />
    </div>
{/section}
</form>
{* The social login buttons of sevenx_authentication_2fa, where that extension is active and enables a provider *}
{if ezmodule( 'user2fa/oauth' )}
    {include uri='design:user2fa/exp_style.tpl'}
    {include uri='design:user2fa/parts/social_buttons.tpl' context='register'}
{/if}

{literal}
<script type="text/javascript">
    function disableButtons()
    {
        document.getElementById( 'PublishButton' ).disabled = true;
        document.getElementById( 'CancelButton' ).disabled = true;
    }
</script>
{/literal}
