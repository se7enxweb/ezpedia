{* Sidebar search (ezpedia2027, 2026-12-13): the same suggestions as the header search, sized for the sidebar.
   The script attaches to every [data-ezp-suggest-url] input; data-ezp-suggest-max keeps the narrow list short. *}
<div class="menubox ezp-side-search">
    <div class="menubox-title">{'Search'|i18n('design/wiki/pagelayout')}</div>
    <div class="menubox-content">
        <form class="ezp-search ezp-search-side" role="search" action={'/content/search'|ezurl} method="get">
            <label class="ezp-sr" for="ezp-side-search-input">{'Search eZpedia'|i18n( 'design/ezpedia2027' )}</label>
            <input id="ezp-side-search-input" class="searchinput" type="search" name="SearchText" value="" placeholder="{'Search eZpedia'|i18n( 'design/ezpedia2027' )}" autocomplete="off" enterkeyhint="search" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="ezp-side-suggest" data-ezp-suggest-url={'/ezjscore/call/ezpediasearch::suggest::'|ezurl} data-ezp-suggest-list="ezp-side-suggest" data-ezp-suggest-max="6" />
            <ul id="ezp-side-suggest" class="ezp-suggest ezp-suggest-side" role="listbox" aria-label="{'Suggestions'|i18n( 'design/ezpedia2027' )}" hidden></ul>
            <input class="button" type="submit" value="{'Search'|i18n('design/wiki/pagelayout')}" />
        </form>
    </div>
</div>
