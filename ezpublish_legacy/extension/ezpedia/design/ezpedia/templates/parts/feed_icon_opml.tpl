{* The OPML icon (2026-12-13), one inline SVG for both designs (design/ezpedia, which the 2027 design falls back to):
   a colored tile with an outline drawn on it (a bullet with two bullets under it), the glyph the feed links of the
   main page use (.opml-link in ezpedia2027.css). Decorative (aria-hidden): the link around it names itself.
   Colors: the classes ezp-opml-icon-tile / ezp-opml-icon-glyph take them from the design's stylesheet (2027:
   --ezp-opml and --ezp-on-link, light and dark; Classic: ezpedia-pagetools-classic.css); the fill and stroke
   attributes are only the fallback for a page without the stylesheet (a feed reader, print).
   Parameters: class (more classes on the svg, optional), size (pixels, default 16).
   Use: {include uri='design:parts/feed_icon_opml.tpl'} or {include uri='design:parts/feed_icon_opml.tpl' class='x' size=20} *}
<svg class="ezp-opml-icon{if is_set( $class )} {$class|wash}{/if}" viewBox="0 0 24 24" width="{first_set( $size, 16 )|wash}" height="{first_set( $size, 16 )|wash}" aria-hidden="true" focusable="false"><rect class="ezp-opml-icon-tile" width="24" height="24" rx="4.5" fill="#0f766e"/><g class="ezp-opml-icon-glyph" transform="translate(3.6 3.6) scale(.7)" fill="none" stroke="#ffffff" stroke-width="2.6" stroke-linecap="round"><path d="M9.5 6H20M13.5 12H20M13.5 18H20M5 8v10h2"/><g stroke="none" fill="#ffffff"><circle cx="5" cy="6" r="1.8"/><circle cx="9" cy="12" r="1.8"/><circle cx="9" cy="18" r="1.8"/></g></g></svg>
