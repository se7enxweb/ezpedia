{* The size the page asks for (object_parameters.size), when the site has it; without one the picture is shown as "large" *}
{def $image_size=false()}
{if is_set( $size )}
    {set $image_size=$size}
{elseif is_set( $object_parameters.size )}
    {if or( $object_parameters.size|eq( 'original' ), ezini( 'AliasSettings', 'AliasList', 'image.ini' )|contains( $object_parameters.size ) )}
        {set $image_size=$object_parameters.size}
    {/if}
{/if}
{if $image_size|not}
    {set $image_size='large'}
{/if}
{if is_set( $align )}
{attribute_view_gui attribute=$object.data_map.image href=$object.main_node.url_alias|ezurl image_class=$image_size align=$align}
{else}
{attribute_view_gui attribute=$object.data_map.image href=$object.main_node.url_alias|ezurl image_class=$image_size}
{/if}
{undef $image_size}
