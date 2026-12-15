{* ezpedia2027: a member's avatar (member directory and profile, 2026-12-13). Parameters: member (an ezpediaUserDirectory
   entry: image, image_width, image_height, initials, color), size ('md' or 'xl'). The member's own picture when there
   is one, otherwise their initials on one of eight token colors (ezpedia-users.css). Decorative: the name is next to it. *}
<span class="ezp-avatar ezp-avatar-{cond( is_set( $size ), $size, 'md' )} ezp-avatar-c{$member.color}" aria-hidden="true">{if $member.image}<img src={$member.image|ezroot} alt="" width="{$member.image_width}" height="{$member.image_height}" loading="lazy" decoding="async" />{else}{$member.initials|wash}{/if}</span>
