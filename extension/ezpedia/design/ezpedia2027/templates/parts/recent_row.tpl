{* ezpedia2027: one row of the "Recent activity" card. Parameters: item, kind (articles, git or discussions), show_kind
   (optional: a kind chip first, Article, Development or Discussion; the "All activity" tab).
   articles and discussions: an ezpediaRecentList item; git: an entry of the commit feed (title, link, updated, content).
   A row: the title; a muted meta line led by the chip (namespace icon and color from parts/namespace_icon.tpl; Topic or
   Reply for discussions, none for commits), then version, short date with the full time in its title, author, History
   or the reply; for articles the
   change note on one line, cut with an ellipsis (the whole note in its title). *}
{def $row_url='' $row_href='' $row_title='' $row_key='default' $row_chip='' $row_chip_url='' $row_issue=''}
{switch match=$kind}
{case match='git'}
    {set $row_href=$item.link $row_title=$item.title $row_key='exp'
         $row_issue=getIssueFromGitCommitMessage( $item )}
{/case}
{case match='discussions'}
    {set $row_url=cond( $item.class_identifier|eq( 'forum_reply' ), $item.ancestors.0.url, $item.url )
         $row_title=cond( $item.class_identifier|eq( 'forum_reply' ), $item.ancestors.0.name, $item.name )
         $row_key='discussion'
         $row_chip=cond( $item.class_identifier|eq( 'forum_reply' ), 'Reply'|i18n( 'design/ezpedia2027' ), 'Topic'|i18n( 'design/ezpedia2027' ) )}
    {set $row_href=concat( $row_url, '#msg', $item.node_id )|ezurl( 'no' )}
{/case}
{case}
    {set $row_href=$item.url|ezurl( 'no' ) $row_title=$item.name
         $row_key=$item.ancestors.0.url|explode( '/' )|reverse.0|downcase
         $row_chip=$item.ancestors.0.name $row_chip_url=$item.ancestors.0.url}
{/case}
{/switch}
{if $row_title|ne( '' )}
<li class="ezp-recent-row">
    <a class="ezp-recent-link" href="{$row_href|wash}">{$row_title|wash}</a>
    <p class="ezp-recent-meta">
        {if and( is_set( $show_kind ), $show_kind )}<span class="ezp-kind ezp-kind-{$kind|wash}">{switch match=$kind}{case match='git'}{'Development'|i18n( 'design/ezpedia2027' )}{/case}{case match='discussions'}{'Discussion'|i18n( 'design/ezpedia2027' )}{/case}{case}{'Article'|i18n( 'design/ezpedia2027' )}{/case}{/switch}</span>{/if}
        {if $row_chip}{if $row_chip_url}<a class="ezp-chip ezp-nsi-{$row_key|wash}" href={$row_chip_url|ezurl}>{else}<span class="ezp-chip ezp-nsi-{$row_key|wash}">{/if}{include uri='design:parts/namespace_icon.tpl' key=$row_key}<span class="ezp-chip-label">{$row_chip|wash}</span>{if $row_chip_url}</a>{else}</span>{/if}{/if}
    {if $kind|eq( 'git' )}
        <time datetime="{$item.updated|wash}" title="{$item.updated|wash}">{$item.updated|extract_left( 10 )|wash}</time>
        {if $row_issue|ne( '' )}<span>Related issue: EZP-{$row_issue|wash}</span>{/if}
    {else}
        {if $kind|eq( 'articles' )}<span class="ezp-recent-version" title="{'Version'|i18n( 'design/ezpedia2027' )} {$item.version}">@{$item.version}</span>{/if}
        <time datetime="{$item.version_modified|datetime( 'custom', '%Y-%m-%dT%H:%i:%s' )}" title="{$item.version_modified|datetime( 'custom', '%Y/%m/%d @ %H:%i:%s' )}">{$item.version_modified|datetime( 'custom', '%j %M %Y' )}</time>
        {if $item.creator_name}<a href={$item.creator_url|ezurl}>{$item.creator_name|wash}</a>{/if}
        {if $kind|eq( 'articles' )}<a href={concat( '/content/history/', $item.object_id )|ezurl}>{'History'|i18n( 'design/wiki/pagelayout' )}</a>{elseif $item.class_identifier|eq( 'forum_reply' )}<a href="{$row_href|wash}">{$item.name|wash}</a>{/if}
    {/if}
    </p>
    {if and( $kind|eq( 'articles' ), $item.changelog )}<p class="ezp-recent-note" title="{$item.changelog|wash}">{$item.changelog|wash}</p>{/if}
</li>
{/if}
{undef $row_url $row_href $row_title $row_key $row_chip $row_chip_url $row_issue}
