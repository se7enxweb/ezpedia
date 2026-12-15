{* The change notification mail of eZpedia (2026-12-13): override of notification/handler/ezsubtree/view/plain.tpl.
   An HTML mail, light and dark, with the facts of the change and a coloured diff per field (ezpedia_change()).
   Every link leads to a page that needs a login and the usual permissions; none carries a token. *}
{def $c=ezpedia_change( $object )
     $site=ezini( 'EzpediaChangeMail', 'SiteBaseURL', 'notification.ini' )
     $admin=ezini( 'EzpediaChangeMail', 'AdminBaseURL', 'notification.ini' )
     $host=ezini( 'SiteSettings', 'SiteURL' )
     $site_name=ezini( 'SiteSettings', 'SiteName' )
     $page_url=concat( $site, '/', $c.url_alias )
     $history_url=concat( $site, '/content/history/', $object.id )
     $diff_url=cond( $c.is_new, concat( $site, '/content/history/', $object.id ), true(), concat( $site, '/content/history/', $object.id, '/(compare)/', $c.from_version, '-', $c.to_version ) )
     $edit_url=concat( $site, '/content/edit/', $object.id )
     $settings_url=concat( $site, '/notification/settings' )
     $old_url=concat( $site, '/content/versionview/', $object.id, '/', $c.from_version, '/', $c.language )
     $who_url=concat( $admin, '/content/view/full/', $c.node_id )
     $roles_url=concat( $admin, '/role/list' )
     $verb=cond( $c.is_new, 'published', true(), 'updated' )}
{set-block scope=root variable=subject}[{$site_name}] {$object.name} {$verb} by {$c.modifier}{if $c.namespace} ({$c.namespace}){/if}{/set-block}
{set-block scope=root variable=from}{concat( $site_name, ' changes <', $sender, '>' )}{/set-block}
{set-block scope=root variable=content_type}text/html; charset=utf-8{/set-block}
{set-block scope=root variable=message_id}{concat( '<node.', $object.main_node_id, '.v', $c.to_version, '.eznotification@', $host, '>' )}{/set-block}
{set-block scope=root variable=reply_to}{concat( '<node.', $object.main_node_id, '.eznotification@', $host, '>' )}{/set-block}
{set-block scope=root variable=references}{concat( '<node.', $object.main_node_id, '.eznotification@', $host, '>' )}{/set-block}
{* the plain-text part of the mail: removed text in [-...-], added text in {+...+} *}
{set-block scope=root variable=body_text}{$object.name}
{$object.content_class.name} {$verb} by {$c.modifier} on {$c.modified|datetime( 'custom', '%Y-%m-%d %H:%i %T' )}

Page:      {$page_url}
Namespace: {if $c.namespace}{$c.namespace}, {/if}node {$c.node_id}, object {$object.id}
Version:   {if $c.is_new}{$c.to_version} (new page){else}{$c.from_version} -> {$c.to_version}{/if}

Language:  {$c.language}
Change:    +{$c.added_words} / -{$c.removed_words} words, {$c.changed_fields} field(s), {$c.size_old} -> {$c.size_new} characters

{if $c.changelog}Message:   {$c.changelog}

{/if}

{foreach $c.fields as $f}
== {$f.name} (+{$f.added} / -{$f.removed} words) ==

{foreach $f.segments as $s}{if eq( $s.status, 2 )}{ldelim}+{$s.text}+{rdelim}{elseif eq( $s.status, 1 )}[-{$s.text}-]{else}{$s.text}{/if} {/foreach}


{/foreach}

Full diff:  {$diff_url}
History (revert by Copy and edit): {$history_url}
Edit:       {$edit_url}
Who can do what: {$who_url} and {$roles_url}
Manage notifications or unsubscribe: {$settings_url}
All links need a login.
{/set-block}
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light dark">
<meta name="supported-color-schemes" content="light dark">
<title>{$object.name|wash}</title>
<style>
{literal}
body { margin:0; padding:0; background:#f3f4f6; }
.wrap { width:100%; background:#f3f4f6; }
.card { max-width:680px; margin:0 auto; background:#ffffff; border:1px solid #e5e7eb; border-radius:10px; }
.pad { padding:24px 28px; }
.brand { font:600 13px/1.4 -apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif; color:#4b5563; letter-spacing:.04em; text-transform:uppercase; }
h1 { font:700 22px/1.3 -apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif; color:#111827; margin:6px 0 4px; }
.lead, td, p { font:14px/1.55 -apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif; color:#1f2937; }
.muted { color:#4b5563; }
.meta td { padding:3px 0; vertical-align:top; }
.meta td.k { width:130px; color:#4b5563; }
.msg { background:#f9fafb; border-left:3px solid #2563eb; padding:10px 14px; margin:14px 0 0; white-space:pre-wrap; }
.field { margin:18px 0 6px; font-weight:600; color:#111827; }
.field span { font-weight:400; color:#4b5563; }
.diff { font:13px/1.6 SFMono-Regular,Menlo,Consolas,monospace; background:#f9fafb; border:1px solid #e5e7eb; border-radius:6px; padding:12px 14px; color:#1f2937; word-wrap:break-word; overflow-wrap:anywhere; }
.add { background:#dafbe1; color:#116329; text-decoration:none; }
.del { background:#ffebe9; color:#a40e26; text-decoration:line-through; }
.stats .add, .stats .del { padding:1px 6px; border-radius:4px; text-decoration:none; }
.btn { display:inline-block; margin:4px 6px 4px 0; padding:10px 16px; border-radius:6px; font:600 14px/1.2 -apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif; text-decoration:none; }
.btn-primary { background:#2563eb; color:#ffffff !important; }
.btn-ghost { background:#ffffff; color:#1d4ed8 !important; border:1px solid #bfdbfe; }
.btn-warn { background:#ffffff; color:#9a3412 !important; border:1px solid #fed7aa; }
a { color:#1d4ed8; }
.foot { border-top:1px solid #e5e7eb; font-size:12px; color:#4b5563; }
.foot a { color:#4b5563; }
@media (max-width:600px) { .pad { padding:18px 16px; } .meta td.k { width:96px; } .btn { display:block; text-align:center; margin:6px 0; } }
@media (prefers-color-scheme: dark) {
  body, .wrap { background:#0b0f17 !important; }
  .card { background:#111827 !important; border-color:#1f2937 !important; }
  h1, .field { color:#f3f4f6 !important; }
  .lead, td, p, .diff { color:#e5e7eb !important; }
  .muted, .meta td.k, .brand, .field span, .foot, .foot a { color:#9ca3af !important; }
  .msg, .diff { background:#0f172a !important; border-color:#1f2937 !important; }
  .add { background:#12361f !important; color:#7ee2a0 !important; }
  .del { background:#4a1418 !important; color:#ffb3b8 !important; }
  .btn-ghost, .btn-warn { background:#111827 !important; }
  .btn-ghost { color:#93c5fd !important; border-color:#1e3a8a !important; }
  .btn-warn { color:#fdba74 !important; border-color:#7c2d12 !important; }
  a { color:#93c5fd !important; }
  .foot { border-color:#1f2937 !important; }
}
{/literal}
</style>
</head>
<body>
<table role="presentation" class="wrap" width="100%" cellpadding="0" cellspacing="0" border="0"><tr><td align="center" style="padding:20px 10px;">
<table role="presentation" class="card" width="100%" cellpadding="0" cellspacing="0" border="0">
<tr><td class="pad">
  <div class="brand">{$site_name|wash}{if $c.namespace} &middot; {$c.namespace|wash}{/if}</div>
  <h1><a href="{$page_url|wash}" style="color:inherit;text-decoration:none;">{$object.name|wash}</a></h1>
  <p class="lead muted" style="margin:0;">{$object.content_class.name|wash} {$verb} by <strong>{$c.modifier|wash}</strong> on {$c.modified|datetime( 'custom', '%Y-%m-%d %H:%i %T' )}</p>

  <table role="presentation" class="meta" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top:16px;">
    <tr><td class="k">Changed by</td><td>{$c.modifier|wash}</td></tr>
    <tr><td class="k">When</td><td>{$c.modified|datetime( 'custom', '%l %d %F %Y, %H:%i %T' )}</td></tr>
    <tr><td class="k">Page</td><td><a href="{$page_url|wash}">{$page_url|wash}</a></td></tr>
    <tr><td class="k">Namespace / node</td><td>{if $c.namespace}{$c.namespace|wash} &middot; {/if}node {$c.node_id}, object {$object.id}</td></tr>
    <tr><td class="k">Version</td><td>{if $c.is_new}{$c.to_version} (new page){else}{$c.from_version} &rarr; {$c.to_version}{/if}</td></tr>
    <tr><td class="k">Language</td><td>{$c.language|wash}</td></tr>
    <tr class="stats"><td class="k">Size of change</td><td><span class="add">+{$c.added_words} words</span> <span class="del">&minus;{$c.removed_words} words</span> &middot; {$c.changed_fields} field{if ne( $c.changed_fields, 1 )}s{/if} &middot; {$c.size_old} &rarr; {$c.size_new} characters</td></tr>
  </table>
  {if $c.changelog}<div class="msg">{$c.changelog|wash}</div>{/if}

  <div style="margin-top:20px;">
    <a class="btn btn-primary" href="{$page_url|wash}">View page</a>
    <a class="btn btn-ghost" href="{$diff_url|wash}">{if $c.is_new}History{else}Full diff{/if}</a>
    {if $c.is_new|not}<a class="btn btn-warn" href="{$history_url|wash}">Revert to version {$c.from_version}&hellip;</a>{/if}
    <a class="btn btn-ghost" href="{$edit_url|wash}">Edit</a>
  </div>

  {if $c.fields|count}
  {foreach $c.fields as $f}
  <div class="field">{$f.name|wash} <span>(+{$f.added} / &minus;{$f.removed} words)</span></div>
  <div class="diff">{foreach $f.segments as $s}{if eq( $s.status, 2 )}<ins class="add">{$s.text|wash|nl2br}</ins>{elseif eq( $s.status, 1 )}<del class="del">{$s.text|wash|nl2br}</del>{else}<span>{$s.text|wash|nl2br}</span>{/if} {/foreach}{if $f.truncated}<br><em class="muted">&hellip; cut short.</em>{/if}</div>
  {/foreach}
  {if $c.truncated}<p><a href="{$diff_url|wash}">See the full diff</a> (versions {$c.from_version} and {$c.to_version}).</p>{/if}
  {elseif $c.is_new}
  <p class="muted">A new page.</p>
  {else}
  <p class="muted">No field text changed in this version (a republish, a move or a change of settings).</p>
  {/if}

  <p class="muted" style="margin-top:22px;">To restore an earlier text, open the history, choose the version and use <em>Copy and edit</em>, then publish. {if $c.is_new|not}The previous version: <a href="{$old_url|wash}">version {$c.from_version}</a>.{/if}</p>
</td></tr>
<tr><td class="pad foot">
  <strong>Who can do what:</strong> <a href="{$who_url|wash}">this page in the administration</a> (locations, owner, versions) &middot; <a href="{$roles_url|wash}">roles and policies</a><br>
  <a href="{$settings_url|wash}">Manage notifications</a> &middot; <a href="{$settings_url|wash}">Unsubscribe from this subtree</a><br>
  You receive this because you follow changes on {$host|wash}. All links need a login.
</td></tr>
</table>
</td></tr></table>
</body>
</html>
{undef}
