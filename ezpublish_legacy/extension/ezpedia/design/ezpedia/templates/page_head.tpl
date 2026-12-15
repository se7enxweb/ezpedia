{*?template charset=utf-8?*}
{default enable_help=true() enable_link=true()}{let name=Path
     path=$module_result.path
     reverse_path=array()}
{section show=is_set($module_result.title_path)}{set path=$module_result.title_path}{/section}
{* the content root (node 2, "Root") is left out of the title path (2026-12-13) *}
{section loop=$:path}{if and( is_set( $:item.node_id ), gt( $:path|count, 1 ) )}{if ne( $:item.node_id, 2 )}{set reverse_path=$:reverse_path|array_prepend($:item)}{/if}{else}{set reverse_path=$:reverse_path|array_prepend($:item)}{/if}{/section}
{set-block scope=root variable=site_title}{section loop=$Path:reverse_path}{$:item.text|wash}{delimiter} / {/delimiter}{/section} - {$site.title|wash}{/set-block}
{if $module_result.node_id|eq( 4408 )}{set-block scope=root variable=site_title}{$site.title|wash} - the community wiki of Exponential{/set-block}{/if}
{/let}

    <title>{$site_title}</title>

    {section show=and(is_set($#Header:extra_data),is_array($#Header:extra_data))}
      {section name=ExtraData loop=$#Header:extra_data}
      {$:item}
      {/section}
    {/section}

    {* check if we need a http-equiv refresh *}
    {section show=$site.redirect}<meta http-equiv="Refresh" content="{$site.redirect.timer}; URL={$site.redirect.location}" />{/section}

    {section name=HTTP loop=$site.http_equiv}<meta http-equiv="{$HTTP:key|wash}" content="{$HTTP:item|wash}" />{/section}

    {section name=meta loop=$site.meta}
<meta name="{$meta:key|wash}" content="{$meta:item|wash}" />
{/section}

    <meta property="og:site_name" content="{$site.title|wash}" />
    <meta property="og:title" content="{$site_title}" />
    <meta property="og:type" content="website" />
    {if is_set( $site.meta.description )}<meta property="og:description" content="{$site.meta.description|wash}" />{/if}

    <meta name="MSSmartTagsPreventParsing" content="TRUE" />
    <meta name="generator" content="Exponential" />

{section show=$enable_link}
    {include uri="design:link.tpl" enable_help=$enable_help enable_link=$enable_link}
{/section}

{/default}
