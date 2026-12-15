{* The "Design:" box of the preview siteaccess, at the bottom of the sidebar (ezpediaDesignSwitch::output()).
   The menubox markup of the sidebar boxes, so each design styles it as its own boxes.
   $design_switch.choices: name, slug, label, current, default, href (the address with /(design)/<slug>). *}
<div class="menubox ezpedia-design-switch">
    <div class="menubox-title" id="ezpedia-design-switch-title">Design:</div>
    <div class="menubox-content">
        <ul class="ezpedia-design-switch-list" aria-labelledby="ezpedia-design-switch-title">
        {foreach $design_switch.choices as $choice}
            <li>{if $choice.current}<span class="ezpedia-design-switch-current" aria-current="true">{$choice.label|wash}</span>{else}<a href="{$choice.href|wash}" rel="nofollow">{$choice.label|wash}</a>{/if}</li>
        {/foreach}
        </ul>
    </div>
</div>
