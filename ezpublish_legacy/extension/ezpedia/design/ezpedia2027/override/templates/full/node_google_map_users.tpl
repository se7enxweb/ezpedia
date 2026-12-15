{* ezpedia2027: the member directory at /users (node 5; override [node_users_5] of the en siteaccess). Replaces the
   map of design/wiki in the 2027 design only; Classic keeps it. Owner order 2026-12-13.
   Data: fetch( 'ezpediausers', 'directory' ) (ezpediaUserDirectory): enabled, visible members only, public fields only
   (name, own picture, member since, what they wrote). Never an email, login or location.
   View parameters, never GET: (sort)/active|newest|name, (q)/<name part>, (letter)/a..z or 0 for "#", (offset)/<n>.
   The search form is sent by ezpedia2027-users.js as a view parameter URL; without script the letters still filter. *}
{def $users_limit=24
     $users_sort=cond( and( is_set( $view_parameters.sort ), array( 'active', 'newest', 'name' )|contains( $view_parameters.sort ) ), $view_parameters.sort, 'active' )
     $users_q_raw=cond( is_set( $view_parameters.q ), $view_parameters.q, '' )
     $users_letter_raw=cond( is_set( $view_parameters.letter ), $view_parameters.letter, '' )
     $users_offset=cond( is_set( $view_parameters.offset ), $view_parameters.offset|int, 0 )}
{cache-block keys=array( 'ezpedia-users-directory', $users_sort, $users_q_raw, $users_letter_raw, $users_offset, $site.http_equiv.Content-language )}
{def $dir=fetch( 'ezpediausers', 'directory', hash( 'sort', $users_sort, 'q', $users_q_raw, 'letter', $users_letter_raw,
                                                   'offset', $users_offset, 'limit', $users_limit ) )
     $base=$node.url_alias
     $letter_param=cond( $dir.letter|eq( '#' ), '0', $dir.letter )
     $q_param=$dir.q|rawurlencode
     $sort_part=cond( $dir.sort|eq( 'active' ), '', concat( '/(sort)/', $dir.sort ) )
     $q_part=cond( $dir.q|eq( '' ), '', concat( '/(q)/', $q_param ) )
     $letter_part=cond( $dir.letter|eq( '' ), '', concat( '/(letter)/', $letter_param ) )
     $sorts=hash( 'active', 'Most active'|i18n( 'design/ezpedia2027' ),
                  'newest', 'Newest'|i18n( 'design/ezpedia2027' ),
                  'name', 'A–Z'|i18n( 'design/ezpedia2027' ) )
     $first=sum( $dir.offset, 1 )
     $last=min( sum( $dir.offset, $dir.limit ), $dir.count )}
<div class="ezp-users">
<header class="ezp-users-hero">
    <div class="ezp-users-hero-text">
        <h1>{'Members'|i18n( 'design/ezpedia2027' )}</h1>
        <p class="ezp-users-intro">{'eZpedia is written by the Exponential community: developers, integrators and editors who share what they learned. %total people have joined; %contributors of them have written or edited articles.'|i18n( 'design/ezpedia2027', '', hash( '%total', $dir.total, '%contributors', $dir.contributors ) )}</p>
    </div>
    <a class="ezp-users-cta" href={'/user/register'|ezurl}><svg aria-hidden="true" viewBox="0 0 24 24" width="18" height="18"><path d="M4 20h4L19 9l-4-4L4 16v4Z" /><path d="m13.5 6.5 4 4" /></svg>{'Create an account and start writing'|i18n( 'design/ezpedia2027' )}</a>
</header>

<div class="ezp-users-tools">
    <form class="ezp-users-search" role="search" method="post" action={$base|ezurl} data-ezp-users-form="{concat( $base, $sort_part )|ezurl( 'no' )}">
        <label class="ezp-users-search-label" for="ezp-users-q">{'Find a member'|i18n( 'design/ezpedia2027' )}</label>
        <span class="ezp-users-search-row">
            <input type="search" id="ezp-users-q" name="q" value="{$dir.q|wash}" maxlength="60" autocomplete="off" placeholder="{'Name'|i18n( 'design/ezpedia2027' )}" />
            <button type="submit">{'Search'|i18n( 'design/ezpedia2027' )}</button>
        </span>
    </form>
    <nav class="ezp-users-sort" aria-label="{'Sort members'|i18n( 'design/ezpedia2027' )}">
        <span class="ezp-users-sort-label">{'Sort'|i18n( 'design/ezpedia2027' )}</span>
        {foreach $sorts as $key => $label}
        <a href={concat( $base, cond( $key|eq( 'active' ), '', concat( '/(sort)/', $key ) ), $q_part, $letter_part )|ezurl}{if $key|eq( $dir.sort )} aria-current="page"{/if}>{$label|wash}</a>
        {/foreach}
    </nav>
</div>

<nav class="ezp-users-letters" aria-label="{'Members by first letter'|i18n( 'design/ezpedia2027' )}">
    <a href={concat( $base, $sort_part )|ezurl}{if and( $dir.letter|eq( '' ), $dir.q|eq( '' ) )} aria-current="page"{/if}>{'All'|i18n( 'design/ezpedia2027' )}</a>
    {foreach $dir.letters as $l => $n}
    <a href={concat( $base, $sort_part, '/(letter)/', cond( $l|eq( '#' ), '0', $l ) )|ezurl}{if $l|eq( $dir.letter )} aria-current="page"{/if} title="{$n}">{$l|upcase|wash}</a>
    {/foreach}
</nav>

<p class="ezp-users-count" aria-live="polite">
{if $dir.count|gt( 0 )}
    {'Showing %first–%last of %count members'|i18n( 'design/ezpedia2027', '', hash( '%first', $first, '%last', $last, '%count', $dir.count ) )}
{else}
    {'No member matches.'|i18n( 'design/ezpedia2027' )}
{/if}
{if or( $dir.q|ne( '' ), $dir.letter|ne( '' ) )} <a href={concat( $base, $sort_part )|ezurl}>{'Show all members'|i18n( 'design/ezpedia2027' )}</a>{/if}
</p>

{if $dir.items}
<ol class="ezp-users-grid">
{foreach $dir.items as $m}
    <li class="ezp-user-card">
        <a class="ezp-user-card-head" href={$m.url|ezurl}>
            {include uri='design:parts/user_avatar.tpl' member=$m size='md'}
            <span class="ezp-user-card-id">
                <span class="ezp-user-card-name">{$m.name|wash}</span>
                <span class="ezp-user-card-since">{'Member since %date'|i18n( 'design/ezpedia2027', '', hash( '%date', $m.since|datetime( 'custom', '%M %Y' ) ) )}</span>
            </span>
        </a>
        <dl class="ezp-user-stats">
            <div><dt>{'Articles'|i18n( 'design/ezpedia2027' )}</dt><dd>{$m.articles}</dd></div>
            <div><dt>{'Edits'|i18n( 'design/ezpedia2027' )}</dt><dd>{$m.edits}</dd></div>
        </dl>
        {if $m.namespaces}
        <ul class="ezp-user-ns" aria-label="{'Writes in'|i18n( 'design/ezpedia2027' )}">
            {foreach $m.namespaces as $ns}
            <li><a class="ezp-chip ezp-nsi-{$ns.key|wash}" href={$ns.url|ezurl}>{include uri='design:parts/namespace_icon.tpl' key=$ns.key}<span class="ezp-chip-label">{$ns.name|wash}</span></a></li>
            {/foreach}
        </ul>
        {/if}
        {if $m.latest}
        <div class="ezp-user-latest">
            <p class="ezp-user-latest-title">{'Latest contributions'|i18n( 'design/ezpedia2027' )}</p>
            <ul>
            {foreach $m.latest as $c}
                <li><a href={$c.url|ezurl}>{$c.name|wash}</a> <time datetime="{$c.modified|datetime( 'custom', '%Y-%m-%d' )}">{$c.modified|datetime( 'custom', '%j %M %Y' )}</time></li>
            {/foreach}
            </ul>
        </div>
        {else}
        <p class="ezp-user-quiet">{'No contributions yet.'|i18n( 'design/ezpedia2027' )}</p>
        {/if}
    </li>
{/foreach}
</ol>
{include name=navigator uri='design:navigator/google.tpl'
         page_uri=$base
         item_count=$dir.count
         view_parameters=hash( 'offset', $dir.offset, 'sort', cond( $dir.sort|eq( 'active' ), '', $dir.sort ), 'q', $q_param, 'letter', $letter_param )
         item_limit=$dir.limit}
{/if}

<aside class="ezp-users-join">
    <h2>{'Share what you know'|i18n( 'design/ezpedia2027' )}</h2>
    <p>{'Every article on eZpedia was written by someone like you. Sign up, pick a namespace and start with a page you wish had existed when you began.'|i18n( 'design/ezpedia2027' )}</p>
    <a class="ezp-users-cta" href={'/user/register'|ezurl}>{'Create an account and start writing'|i18n( 'design/ezpedia2027' )}</a>
</aside>
</div>
{undef $dir $base $letter_param $q_param $sort_part $q_part $letter_part $sorts $first $last}
{/cache-block}
{undef $users_limit $users_sort $users_q_raw $users_letter_raw $users_offset}
