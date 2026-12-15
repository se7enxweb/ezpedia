{* ezpedia2027 wordmark: the two offset squares of the original eZpedia logo, redrawn as SVG, with the tagline.
   Colors come from the stylesheet tokens (--ezp-logo-*), so one drawing serves light and dark. *}
<a class="ezp-logo" href={"/"|ezurl} rel="home">
    <svg class="ezp-logo-mark" aria-hidden="true" viewBox="0 0 40 40" width="36" height="36">
        <rect class="ezp-logo-back" x="2.5" y="2.5" width="23" height="23" rx="4" />
        <rect class="ezp-logo-front" x="13" y="13" width="24" height="24" rx="4.5" />
    </svg>
    <span class="ezp-logo-text">
        <span class="ezp-logo-name">eZpedia</span>
        <span class="ezp-logo-tagline">{'the community wiki of Exponential'|i18n( 'design/ezpedia2027' )}</span>
    </span>
</a>
