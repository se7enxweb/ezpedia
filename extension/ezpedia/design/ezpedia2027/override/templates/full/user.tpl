{* ezpedia2027: a member's profile (override [full_user]; Classic keeps design/wiki's page). Owner order 2026-12-13.
   Data: fetch( 'ezpediausers', 'profile' ) (ezpediaUserDirectory): public fields only, the name, own picture, the
   signature as bio, member since, what they wrote (counts, namespaces, a timeline of their edits, the tags of the
   articles they edited). Never the login, email, location or gender. A member the directory does not list (disabled,
   anonymous) shows the name only. The timeline pages with the view parameter (offset). *}
{def $profile_offset=cond( is_set( $view_parameters.offset ), $view_parameters.offset|int, 0 )}
{cache-block keys=array( 'ezpedia-user-profile', $node.contentobject_id, $profile_offset, $site.http_equiv.Content-language )}
{def $p=fetch( 'ezpediausers', 'profile', hash( 'user_id', $node.contentobject_id, 'offset', $profile_offset, 'limit', 25 ) )
     $directory=fetch( 'content', 'node', hash( 'node_id', 5 ) )
     $month=''}
<article class="ezp-profile">
<nav class="ezp-profile-back" aria-label="{'Members'|i18n( 'design/ezpedia2027' )}"><a href={$directory.url_alias|ezurl}><span aria-hidden="true">&larr;</span> {'All members'|i18n( 'design/ezpedia2027' )}</a></nav>
{if $p}
<header class="ezp-profile-head">
    {include uri='design:parts/user_avatar.tpl' member=$p size='xl'}
    <div class="ezp-profile-id">
        <h1>{$p.name|wash}</h1>
        <p class="ezp-profile-since">{'Member since %date'|i18n( 'design/ezpedia2027', '', hash( '%date', $p.since|datetime( 'custom', '%F %Y' ) ) )}{if $p.last_edit} <span aria-hidden="true">&middot;</span> {'Last edit %date'|i18n( 'design/ezpedia2027', '', hash( '%date', $p.last_edit|datetime( 'custom', '%j %M %Y' ) ) )}{/if}</p>
        {if $p.bio}<p class="ezp-profile-bio">{$p.bio|wash}</p>{/if}
        <p class="ezp-profile-contact"><a class="ezp-btn ezp-btn-primary ezp-btn-small" href={concat( 'authorcontact/form/', $node.contentobject_id )|ezurl} rel="nofollow">{'Contact this person'|i18n( 'design/ezpedia2027' )}</a></p>
    </div>
    <dl class="ezp-user-stats ezp-profile-stats">
        <div><dt>{'Articles'|i18n( 'design/ezpedia2027' )}</dt><dd>{$p.articles}</dd></div>
        <div><dt>{'Edits'|i18n( 'design/ezpedia2027' )}</dt><dd>{$p.edits}</dd></div>
        <div><dt>{'Pages edited'|i18n( 'design/ezpedia2027' )}</dt><dd>{$p.edited_articles}</dd></div>
        <div><dt>{'Namespaces'|i18n( 'design/ezpedia2027' )}</dt><dd>{$p.namespaces_all|count}</dd></div>
    </dl>
</header>

{if $p.namespaces_all}
<section class="ezp-profile-section">
    <h2>{'Writes in'|i18n( 'design/ezpedia2027' )}</h2>
    <ul class="ezp-user-ns">
    {foreach $p.namespaces_all as $ns}
        <li><a class="ezp-chip ezp-nsi-{$ns.key|wash}" href={$ns.url|ezurl}>{include uri='design:parts/namespace_icon.tpl' key=$ns.key}<span class="ezp-chip-label">{$ns.name|wash}</span><span class="ezp-chip-count">{$ns.count}</span></a></li>
    {/foreach}
    </ul>
</section>
{/if}

{if $p.tags}
<section class="ezp-profile-section">
    <h2>{'Tags'|i18n( 'design/ezpedia/tags' )}</h2>
    <ul class="ezp-tag-list">
    {foreach $p.tags as $tag}
        <li><a class="ezp-tag-chip" rel="tag" href={concat( '/tags/tag/', $tag.slug )|ezurl} title="{$tag.count}">{$tag.keyword|wash}</a></li>
    {/foreach}
    </ul>
</section>
{/if}

<section class="ezp-profile-section">
    <h2>{'Contributions'|i18n( 'design/ezpedia2027' )}</h2>
    {if $p.timeline}
    <ol class="ezp-timeline">
    {foreach $p.timeline as $c}
        {if $c.month|ne( $month )}
        {set $month=$c.month}
        <li class="ezp-timeline-month"><h3>{$c.modified|datetime( 'custom', '%F %Y' )}</h3></li>
        {/if}
        <li class="ezp-timeline-item{if $c.created} ezp-timeline-created{/if}">
            <a class="ezp-timeline-link" href={$c.url|ezurl}>{$c.name|wash}</a>
            <p class="ezp-recent-meta">
                {if $c.ns_name}<a class="ezp-chip ezp-nsi-{$c.ns_key|wash}" href={$c.ns_url|ezurl}>{include uri='design:parts/namespace_icon.tpl' key=$c.ns_key}<span class="ezp-chip-label">{$c.ns_name|wash}</span></a>{/if}
                <span>{if $c.created}{'Created'|i18n( 'design/ezpedia2027' )}{else}{'Edited'|i18n( 'design/ezpedia2027' )} v{$c.version}{/if}</span>
                <time datetime="{$c.modified|datetime( 'custom', '%Y-%m-%dT%H:%i:%s' )}">{$c.modified|datetime( 'custom', '%j %M %Y' )}</time>
                <a href={concat( '/content/history/', $c.object_id )|ezurl}>{'History'|i18n( 'design/wiki/pagelayout' )}</a>
            </p>
            {if $c.note}<p class="ezp-recent-note" title="{$c.note|wash}">{$c.note|wash}</p>{/if}
        </li>
    {/foreach}
    </ol>
    {include name=navigator uri='design:navigator/google.tpl'
             page_uri=$node.url_alias
             item_count=$p.timeline_count
             view_parameters=hash( 'offset', $p.offset )
             item_limit=$p.limit}
    {else}
    <p class="ezp-user-quiet">{'No contributions yet.'|i18n( 'design/ezpedia2027' )}</p>
    {/if}
</section>
{else}
<header class="ezp-profile-head">
    <div class="ezp-profile-id">
        <h1>{$node.name|wash}</h1>
        <p class="ezp-profile-bio">{'This profile is not public.'|i18n( 'design/ezpedia2027' )}</p>
    </div>
</header>
{/if}
</article>
{undef $p $directory $month}
{/cache-block}
{undef $profile_offset}
