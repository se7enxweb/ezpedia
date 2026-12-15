{* ezpedia2027 forums: a forum's display name. Parameters: url (the forum's url alias), label (its name; the caller gives
   the parent's name for a forum called "Discussion"). The community forum under ez/discussions is called "eZpedia Exp
   Discussion Forums" (owner 2026-12-13), under its old and its new address. (Not "name": that is include's namespace.) *}{if array( 'ez/discussions/discussion', 'ez/discussions/ezpedia_exp_discussion_forums' )|contains( $url )}{'eZpedia Exp Discussion Forums'|i18n( 'design/ezpedia2027' )}{else}{$label|wash}{/if}
